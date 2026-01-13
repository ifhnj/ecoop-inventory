<?php
// force_seed_returns_variety.php
require_once 'config/database.php';

echo "<h2>↩️ Force Seeding Varied Return Data...</h2>";

try {
    $pdo->beginTransaction();

    // 1. Get Dependencies
    $staffID = $pdo->query("SELECT id FROM users WHERE role='staff' LIMIT 1")->fetchColumn();
    $suppID = $pdo->query("SELECT id FROM suppliers LIMIT 1")->fetchColumn(); // Just grab first supplier
    $products = $pdo->query("SELECT id, price_cost, stock_quantity FROM products WHERE supplier_id = $suppID LIMIT 5")->fetchAll();

    if (!$staffID || !$suppID || empty($products)) {
        die("❌ Missing dependencies (Staff/Suppliers/Products).");
    }

    // 2. Define Scenarios
    $scenarios = [
        ['status' => 'pending', 'delivery' => 'pending', 'note' => 'Wrong Item (Waiting Approval)'],
        ['status' => 'processing', 'delivery' => 'processing', 'note' => 'Defective (Supplier Checking)'],
        ['status' => 'processing', 'delivery' => 'shipped', 'note' => 'Returning via Courier (Tracking: 12345)'],
        ['status' => 'completed', 'delivery' => 'delivered', 'note' => 'Refunded/Exchanged']
    ];

    foreach ($scenarios as $s) {
        $ref = 'RET-VAR-' . strtoupper($s['status']) . '-' . rand(100, 999);
        $date = date('Y-m-d H:i:s');

        // Header
        $stmt = $pdo->prepare("INSERT INTO transactions (type, reference_no, user_id, supplier_id, status, delivery_status, notes, total_amount, created_at) VALUES ('return_out', ?, ?, ?, ?, ?, ?, 0, ?)");
        $stmt->execute([$ref, $staffID, $suppID, $s['status'], $s['delivery'], $s['note'], $date]);
        $txID = $pdo->lastInsertId();

        // One Item
        $prod = $products[array_rand($products)];
        $qty = 1;
        $cost = $prod['price_cost'];
        $sub = $cost * $qty;

        $pdo->prepare("INSERT INTO transaction_items (transaction_id, product_id, quantity, unit_price, subtotal) VALUES (?, ?, ?, ?, ?)")
            ->execute([$txID, $prod['id'], $qty, $cost, $sub]);

        // Update Total
        $pdo->prepare("UPDATE transactions SET total_amount = ? WHERE id = ?")->execute([$sub, $txID]);
        
        echo "✅ Created Return: $ref ({$s['status']})<br>";
    }

    $pdo->commit();
    echo "<h3>Done! Check 'Returns to Supplier' table now.</h3>";

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo "Error: " . $e->getMessage();
}
?>
