<?php
// bulk_seed_orders.php
require_once 'config/database.php';

echo "<h2>📦 Bulk Seeding Order Management Data (25+ Orders)...</h2>";

try {
    $pdo->beginTransaction();

    // 1. Get Staff ('staff_koperasi')
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = 'staff_koperasi'");
    $stmt->execute();
    $staffID = $stmt->fetchColumn();
    if (!$staffID) {
        $staffID = $pdo->query("SELECT id FROM users WHERE role='staff' LIMIT 1")->fetchColumn();
    }
    if (!$staffID) die("❌ Staff user not found.");

    // 2. Get Suppliers
    $suppliers = $pdo->query("SELECT id FROM suppliers")->fetchAll(PDO::FETCH_COLUMN);
    if (empty($suppliers)) die("❌ No suppliers found.");

    // 3. Get Products
    $products = $pdo->query("SELECT id, price_cost, supplier_id FROM products")->fetchAll();
    if (empty($products)) die("❌ No products found.");

    // 4. Generate Orders
    // Use indexed array to avoid key overwrites
    $statuses = [
        ['status' => 'pending', 'delivery' => 'pending', 'label' => 'Pending'],
        ['status' => 'processing', 'delivery' => 'processing', 'label' => 'Accepted'],
        ['status' => 'processing', 'delivery' => 'shipped', 'label' => 'Shipped'], 
        ['status' => 'processing', 'delivery' => 'out_for_delivery', 'label' => 'Out for Del'],
        ['status' => 'completed', 'delivery' => 'delivered', 'label' => 'Completed'],
        ['status' => 'cancelled', 'delivery' => 'cancelled', 'label' => 'Cancelled']
    ];

    $count = 0;

    for ($i = 0; $i < 25; $i++) {
        // Random Supplier
        $suppID = $suppliers[array_rand($suppliers)];
        
        // Random Status
        $statusCfg = $statuses[array_rand($statuses)];
        $mainStatus = $statusCfg['status'];
        $delStatus = $statusCfg['delivery'];

        // Random Date
        $daysAgo = rand(0, 90);
        $date = date('Y-m-d H:i:s', strtotime("-$daysAgo days"));
        $ref = 'PO-' . date('Ym', strtotime($date)) . '-' . str_pad(rand(1000, 9999), 4, '0', STR_PAD_LEFT);

        // Create Header
        $payment = ['Cash', 'Bank Transfer', 'Cheque', 'Credit'][rand(0, 3)];
        
        // Handle received_by for completed
        $received_by = ($mainStatus == 'completed') ? 'Staff Koperasi' : NULL;

        $stmt = $pdo->prepare("INSERT INTO transactions (type, reference_no, user_id, supplier_id, status, delivery_status, payment_method, total_amount, created_at, received_by) VALUES ('in', ?, ?, ?, ?, ?, ?, 0, ?, ?)");
        $stmt->execute([$ref, $staffID, $suppID, $mainStatus, $delStatus, $payment, $date, $received_by]);
        $txID = $pdo->lastInsertId();

        // Add Items (1-8 items)
        $numItems = rand(1, 8);
        $totalAmt = 0;
        
        // Filter products by supplier if possible, else random
        $provProducts = array_filter($products, function($p) use ($suppID) {
            return $p['supplier_id'] == $suppID;
        });
        if (empty($provProducts)) $provProducts = $products;

        for ($j = 0; $j < $numItems; $j++) {
            $prod = $provProducts[array_rand($provProducts)];
            $qty = rand(5, 50);
            $cost = $prod['price_cost'];
            $sub = $qty * $cost;
            
            $pdo->prepare("INSERT INTO transaction_items (transaction_id, product_id, quantity, unit_price, subtotal) VALUES (?, ?, ?, ?, ?)")
                ->execute([$txID, $prod['id'], $qty, $cost, $sub]);
            
            $totalAmt += $sub;
        }

        // Update Total
        $pdo->prepare("UPDATE transactions SET total_amount = ? WHERE id = ?")->execute([$totalAmt, $txID]);
        $count++;
    }

    $pdo->commit();
    echo "<h3>✅ Successfully generated $count new Purchase Orders!</h3>";
    echo "Check 'Order Management' to see the list.";

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo "Error: " . $e->getMessage();
}
?>
