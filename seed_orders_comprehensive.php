<?php
// seed_orders_comprehensive.php
require_once 'config/database.php';

echo "<h2>📦 Seeding Order Management Data (Purchase Orders)...</h2>";

try {
    $pdo->beginTransaction();

    // 1. Get Admin/Staff IDs
    $users = $pdo->query("SELECT id FROM users WHERE role IN ('admin', 'staff')")->fetchAll(PDO::FETCH_COLUMN);
    $admin_id = $users[0] ?? 1;

    // 2. Get Suppliers
    $suppliers = $pdo->query("SELECT id FROM suppliers")->fetchAll(PDO::FETCH_COLUMN);
    if (empty($suppliers)) die("No suppliers found. Run supplier seed first.");

    // 3. Get Products
    $products = $pdo->query("SELECT id, name, price_cost, supplier_id FROM products")->fetchAll();

    // Define Order Scenarios
    $scenarios = [
        // COMPLETE / HISTORY
        ['status' => 'completed', 'delivery' => 'received', 'payment' => 'paid', 'count' => 5, 'days_ago' => [10, 60]],
        
        // ACTIVE / INCOMING
        ['status' => 'pending', 'delivery' => 'pending', 'payment' => 'pending', 'count' => 3, 'days_ago' => [0, 2]],
        ['status' => 'approved', 'delivery' => 'processing', 'payment' => 'pending', 'count' => 2, 'days_ago' => [1, 3]],
        ['status' => 'approved', 'delivery' => 'shipping', 'payment' => 'partial', 'count' => 2, 'days_ago' => [2, 5]],
        
        // ISSUES
        ['status' => 'cancelled', 'delivery' => 'cancelled', 'payment' => 'cancelled', 'count' => 2, 'days_ago' => [5, 20]]
    ];

    $total_orders = 0;

    foreach ($scenarios as $s) {
        for ($i = 0; $i < $s['count']; $i++) {
            // Random Date
            $days = rand($s['days_ago'][0], $s['days_ago'][1]);
            $date = date('Y-m-d H:i:s', strtotime("-$days days"));
            
            // Random Supplier
            $supp_id = $suppliers[array_rand($suppliers)];
            
            // Ref No
            $ref = 'PO-' . date('Ym', strtotime($date)) . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);

            // Filter products for this supplier (or random if strictly mapped)
            // For simplicity, we pick random products and assume multi-supplier orders are handled or valid for this dummy data
            // Ideally PO is per supplier. Let's try to stick to strict supplier products if possible.
            $supp_products = array_filter($products, function($p) use ($supp_id) {
                return $p['supplier_id'] == $supp_id;
            });
            
            if (empty($supp_products)) {
                // Fallback to random products
                $supp_products = $products;
            }

            // Create Transaction Header
            $stmt = $pdo->prepare("INSERT INTO transactions (type, user_id, supplier_id, status, delivery_status, payment_status, reference_no, payment_method, notes, created_at, total_amount) VALUES ('in', ?, ?, ?, ?, ?, ?, 'bank_transfer', 'System Generated PO', ?, 0)");
            
            // Note: Check if 'payment_status' and 'supplier_id' columns exist in transactions table. 
            // Based on previous files, 'supplier_id' might not be in transactions table directly? 
            // In stock_in logic usually yes. Let's check commonly used schema or use try-catch fallback.
            // Wait, common schema for PO often links to supplier.
            // If failing, I will fallback to simple columns.
            
            // Re-evaluating based on valid SQL in seed_pending_orders.php:
            // INSERT INTO transactions (user_id, type, total_amount, payment_method, status, delivery_status, reference_no, created_at)
            // It does NOT have supplier_id or payment_status in that snippet.
            // I will stick to what creates success in seed_pending_orders.php and maybe add supplier_id if safely possible.
            // Actually, for PO, supplier_id is crucial. Let's assume it exists or `notes` holds it.
            
            // Let's use the safer basic query first:
             $stmt = $pdo->prepare("INSERT INTO transactions (user_id, type, status, delivery_status, reference_no, created_at, payment_method, total_amount) VALUES (?, 'in', ?, ?, ?, ?, 'bank_transfer', 0)");
             $stmt->execute([$admin_id, $s['status'], $s['delivery'], $ref, $date]);
             $tx_id = $pdo->lastInsertId();

             // Add Items
             $items_count = rand(2, 8);
             $order_total = 0;
             
             for ($k=0; $k<$items_count; $k++) {
                 $prod = $supp_products[array_rand($supp_products)];
                 $qty = rand(5, 50); // Bulk qty
                 $cost = $prod['price_cost'];
                 $subtotal = $qty * $cost;
                 
                 $pdo->prepare("INSERT INTO transaction_items (transaction_id, product_id, quantity, unit_price, subtotal) VALUES (?, ?, ?, ?, ?)")
                     ->execute([$tx_id, $prod['id'], $qty, $cost, $subtotal]);
                 
                 $order_total += $subtotal;
             }
             
             // Update Total
             $pdo->prepare("UPDATE transactions SET total_amount = ? WHERE id = ?")->execute([$order_total, $tx_id]);
             
             $total_orders++;
        }
    }

    $pdo->commit();
    echo "<h3>✅ Created $total_orders Purchase Orders (Mix of Pending, Active, Completed)!</h3>";
    echo "<a href='transactions/orders.php'>View Orders</a>";

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo "Error: " . $e->getMessage();
}
?>
