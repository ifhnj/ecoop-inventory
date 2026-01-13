<?php
require 'config/database.php';

echo "<h1>Updating Stationery Suppliers...</h1>";

try {
    $pdo->beginTransaction();

    // 1. Get Category ID for 'Alat Tulis'
    $cat = $pdo->query("SELECT id FROM categories WHERE name LIKE '%Alat Tulis%' LIMIT 1")->fetch();
    if (!$cat) die("Category 'Alat Tulis' not found.");
    $cat_id = $cat['id'];
    echo "Category 'Alat Tulis' ID: $cat_id<br>";

    // 2. Ensure Suppliers Exist
    $suppliers_to_use = [
        'Syarikat Alat Tulis Cemerlang' => ['user' => 'cemerlang_sup', 'pass' => 'Supplier123!'],
        'Pemborong Alat Tulis Jaya' => ['user' => 'jaya_sup', 'pass' => 'Supplier123!']
    ];
    
    $supplier_ids = [];

    foreach ($suppliers_to_use as $name => $creds) {
        // Check if supplier exists
        $stmt = $pdo->prepare("SELECT id FROM suppliers WHERE name = ?");
        $stmt->execute([$name]);
        $s = $stmt->fetch();

        if ($s) {
            $supplier_ids[] = $s['id'];
            echo "Supplier '$name' exists (ID: {$s['id']})<br>";
        } else {
            // Create User first
            $stmtUser = $pdo->prepare("INSERT INTO users (username, password, role, full_name, status, created_at) VALUES (?, ?, 'supplier', ?, 'active', NOW())");
            $hash = password_hash($creds['pass'], PASSWORD_DEFAULT);
            $stmtUser->execute([$creds['user'], $hash, $name]);
            $uid = $pdo->lastInsertId();

            // Create Supplier
            $stmtSup = $pdo->prepare("INSERT INTO suppliers (name, contact_person, phone, address, user_id, created_at) VALUES (?, 'Manager', '012-3456789', 'Johor', ?, NOW())");
            $stmtSup->execute([$name, $uid]);
            $sid = $pdo->lastInsertId();
            
            $supplier_ids[] = $sid;
            echo "Created Supplier '$name' (ID: $sid)<br>";
        }
    }

    // 3. Update Products
    // Get all products in this category
    $stmt = $pdo->prepare("SELECT id, name FROM products WHERE category_id = ?");
    $stmt->execute([$cat_id]);
    $products = $stmt->fetchAll();

    $count = 0;
    foreach ($products as $p) {
        // Randomly pick one of the two suppliers
        $random_sup_id = $supplier_ids[array_rand($supplier_ids)];
        
        $update = $pdo->prepare("UPDATE products SET supplier_id = ? WHERE id = ?");
        $update->execute([$random_sup_id, $p['id']]);
        $count++;
    }

    $pdo->commit();
    echo "<h3>Success! Updated $count products in 'Alat Tulis'.</h3>";
    echo "Assigned to IDs: " . implode(', ', $supplier_ids);

} catch (Exception $e) {
    $pdo->rollBack();
    echo "Error: " . $e->getMessage();
}
?>
