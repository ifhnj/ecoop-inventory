<?php
// add_journals.php
require_once 'config/database.php';

echo "<h2>📓 Adding Limited Edition Journals...</h2>";

try {
    $pdo->beginTransaction();

    // 1. Get Category (Put in Alat Tulis or create specific?)
    // Let's put in 'Alat Tulis (Stationery)'
    $stmt = $pdo->prepare("SELECT id FROM categories WHERE name LIKE '%Alat Tulis%' LIMIT 1");
    $stmt->execute();
    $cat = $stmt->fetch();
    
    if (!$cat) {
        $pdo->prepare("INSERT INTO categories (name) VALUES ('Alat Tulis (Stationery)')")->execute();
        $cat_id = $pdo->lastInsertId();
    } else {
        $cat_id = $cat['id'];
    }

    // 2. Define Items
    $items = [
        ['Journal Exclusive (Hitam)', 'JRNL-BLK', 10.00],
        ['Journal Exclusive (Coklat)', 'JRNL-BRN', 10.00]
    ];

    $count = 0;
    foreach ($items as $item) {
        $name = $item[0];
        $sku = $item[1];
        $price = $item[2];
        $cost = $price * 0.60; // Better margin for premium items
        $stock = rand(5, 12); // Limited Stock

        // Check duplicate
        $check = $pdo->prepare("SELECT id FROM products WHERE sku = ?");
        $check->execute([$sku]);

        if (!$check->fetch()) {
            $stmt = $pdo->prepare("INSERT INTO products (name, sku, category_id, price_cost, price_sale, stock_quantity, supplier_id, type) VALUES (?, ?, ?, ?, ?, ?, 1, 'single')");
            $stmt->execute([$name, $sku, $cat_id, $cost, $price, $stock]);
            $count++;
        }
    }

    $pdo->commit();
    echo "<h3>✅ Added $count Journals (Limited Stock).</h3>";
    echo "<ul><li>Journal Hitam (RM 10)</li><li>Journal Coklat (RM 10)</li></ul>";

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo "Error: " . $e->getMessage();
}
?>
