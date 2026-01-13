<?php
// fix_seed_returns_final.php
require_once 'config/database.php';

echo "<h2>🛠️ Robust Return Data Seeder</h2>";

try {
    // 1. Ensure Staff Exists
    $staffID = $pdo->query("SELECT id FROM users WHERE role='staff' LIMIT 1")->fetchColumn();
    if (!$staffID) {
        echo "⚠️ No staff found. Creating one...<br>";
        $pdo->exec("INSERT INTO users (username, password, role, full_name, created_at) VALUES ('temp_staff', '123', 'staff', 'Temp Staff', NOW())");
        $staffID = $pdo->lastInsertId();
    }
    echo "✅ Staff ID: $staffID<br>";

    // 2. Ensure Supplier Exists
    $suppID = $pdo->query("SELECT id FROM suppliers LIMIT 1")->fetchColumn();
    if (!$suppID) {
        echo "⚠️ No supplier found. Creating one...<br>";
        $pdo->exec("INSERT INTO suppliers (code, name, contact_person) VALUES ('SUP001', 'Test Supplier', 'Ali')");
        $suppID = $pdo->lastInsertId();
    }
    echo "✅ Supplier ID: $suppID<br>";

    // 3. Ensure Product Exists
    $prodID = $pdo->query("SELECT id FROM products LIMIT 1")->fetchColumn();
    if (!$prodID) {
        echo "⚠️ No product found. Creating one...<br>";
        $pdo->exec("INSERT INTO products (sku, name, price_cost, price_sell, stock_quantity, supplier_id) VALUES ('ABC-123', 'Test Item', 10, 15, 100, $suppID)");
        $prodID = $pdo->lastInsertId();
    }
    $prodCost = 10.00; // Simplified
    echo "✅ Product ID: $prodID<br>";

    // 4. Force Insert Returns
    $scenarios = [
        ['status' => 'pending', 'delivery' => 'pending', 'note' => 'Pending Approval'],
        ['status' => 'processing', 'delivery' => 'processing', 'note' => 'Processing at Supplier'],
        ['status' => 'processing', 'delivery' => 'shipped', 'note' => 'Shipped Back'],
        ['status' => 'completed', 'delivery' => 'delivered', 'note' => 'Refund Completed']
    ];

    foreach ($scenarios as $s) {
        $ref = 'RET-FIX-' . rand(1000, 9999);
        
        $sql = "INSERT INTO transactions (type, reference_no, user_id, supplier_id, status, delivery_status, notes, total_amount, created_at) 
                VALUES ('return_out', ?, ?, ?, ?, ?, ?, ?, NOW())";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$ref, $staffID, $suppID, $s['status'], $s['delivery'], $s['note'], 50.00]);
        $txID = $pdo->lastInsertId();

        // Insert Item
        $pdo->prepare("INSERT INTO transaction_items (transaction_id, product_id, quantity, unit_price, subtotal) VALUES (?, ?, ?, ?, ?)")
            ->execute([$txID, $prodID, 5, $prodCost, 50.00]);

        echo "✅ Created Return: <strong>$ref</strong> (ID: $txID)<br>";
    }

    echo "<h3>Done! Data SHOULD be there now. Refresh logic.</h3>";

} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage();
}
?>
