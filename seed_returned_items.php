<?php
// seed_returned_items.php
require_once 'config/database.php';

echo "<h2>↩️ Seeding Return Data (Return to Supplier)...</h2>";

try {
    $pdo->beginTransaction();

    // 1. Get Staff & Suppliers
    $staffID = $pdo->query("SELECT id FROM users WHERE role='staff' LIMIT 1")->fetchColumn();
    $suppliers = $pdo->query("SELECT id FROM suppliers")->fetchAll(PDO::FETCH_COLUMN);
    $products = $pdo->query("SELECT id, price_cost, supplier_id, stock_quantity FROM products WHERE stock_quantity > 10")->fetchAll();

    if (!$staffID || empty($suppliers) || empty($products)) {
        die("❌ Missing dependencies (Staff/Suppliers/Products).");
    }

    $count = 0;
    
    // Create 5-8 Return Records
    for ($i = 0; $i < 8; $i++) {
        $suppID = $suppliers[array_rand($suppliers)];
        $ref = 'RET-' . date('Ymd') . '-' . rand(1000, 9999);
        $date = date('Y-m-d H:i:s', strtotime("-" . rand(1, 30) . " days"));
        
        // Reasons
        $reasons = [
            'Received damaged goods',
            'Wrong item shipped by supplier',
            'Excess quantity ordered',
            'Defective batch',
            'Expired goods'
        ];
        $note = $reasons[array_rand($reasons)];

        // Random Process Status
        $statuses = ['pending', 'processing', 'shipped', 'completed'];
        $status = $statuses[array_rand($statuses)];
        $delivery = 'pending';
        
        if ($status == 'processing') $delivery = 'processing';
        if ($status == 'shipped') $delivery = 'shipped';
        if ($status == 'completed') $delivery = 'delivered';

        // Create Transaction Header (Type: return_out)
        $stmt = $pdo->prepare("INSERT INTO transactions (type, reference_no, user_id, supplier_id, status, delivery_status, notes, total_amount, created_at) VALUES ('return_out', ?, ?, ?, ?, ?, ?, 0, ?)");
        $stmt->execute([$ref, $staffID, $suppID, $status, $delivery, $note, $date]);
        $txID = $pdo->lastInsertId();

        // Add Items
        $numItems = rand(1, 3);
        $totalAmt = 0;

        // Filter valid products for this supplier
        $validProds = array_filter($products, function($p) use ($suppID) {
            return $p['supplier_id'] == $suppID;
        });
        if (empty($validProds)) $validProds = $products; // Fallback

        for ($j = 0; $j < $numItems; $j++) {
            $prod = $validProds[array_rand($validProds)];
            $qty = rand(1, 5); // Small return qty
            $cost = $prod['price_cost'];
            $sub = $qty * $cost;

            $pdo->prepare("INSERT INTO transaction_items (transaction_id, product_id, quantity, unit_price, subtotal) VALUES (?, ?, ?, ?, ?)")
                ->execute([$txID, $prod['id'], $qty, $cost, $sub]);
            
            // Deduct Stock used for return (simulating the return happened)
            $pdo->prepare("UPDATE products SET stock_quantity = GREATEST(0, stock_quantity - ?) WHERE id = ?")
                ->execute([$qty, $prod['id']]);

            $totalAmt += $sub;
        }

        $pdo->prepare("UPDATE transactions SET total_amount = ? WHERE id = ?")->execute([$totalAmt, $txID]);
        $count++;
    }

    $pdo->commit();
    echo "<h3>✅ Created $count Return Records (Type: 'return_out')</h3>";
    echo "Check 'Stock Movement' or 'Return History' (if any) to see them.";

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo "Error: " . $e->getMessage();
}
?>
