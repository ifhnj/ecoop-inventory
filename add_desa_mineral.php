<?php
// add_desa_mineral.php
require_once 'config/database.php';

echo "<h2>💧 Restoring Air Mineral Desa...</h2>";

try {
    $pdo->beginTransaction();

    // 1. Create/Get Category 'Minuman'
    $cat_name = 'Minuman (Drinks)';
    $stmt = $pdo->prepare("SELECT id FROM categories WHERE name = ?");
    $stmt->execute([$cat_name]);
    $cat = $stmt->fetch();
    
    if (!$cat) {
        $pdo->prepare("INSERT INTO categories (name) VALUES (?)")->execute([$cat_name]);
        $cat_id = $pdo->lastInsertId();
    } else {
        $cat_id = $cat['id'];
    }

    // 2. Create/Get Supplier 'Desa'
    $supp_name = 'Desa Mineral Water Sdn Bhd';
    $stmt = $pdo->prepare("SELECT id FROM suppliers WHERE name LIKE ?");
    $stmt->execute(['%Desa%']);
    $supp = $stmt->fetch();
    
    if (!$supp) {
        $pdo->prepare("INSERT INTO suppliers (name, contact_person, phone, address) VALUES (?, 'Sales Rep', '012-3456789', 'Kluang, Johor')")->execute([$supp_name]);
        $supp_id = $pdo->lastInsertId();
    } else {
        $supp_id = $supp['id'];
    }

    // 3. Add Product: Air Mineral Desa
    $name = 'Air Mineral Desa (500ml)';
    $sku = 'DRK-DESA-500';
    $cost = 0.60;
    $sale = 1.00; // Requested Price
    $stock = 240; // 10 cartons

    // Check if exists using SKU
    $check = $pdo->prepare("SELECT id FROM products WHERE sku = ?");
    $check->execute([$sku]);
    
    if ($check->fetch()) {
        // Update Price
        $pdo->prepare("UPDATE products SET price_sale = ?, category_id = ? WHERE sku = ?")->execute([$sale, $cat_id, $sku]);
        echo "Updated existing price to RM $sale.<br>";
    } else {
        // Insert
        $stmt = $pdo->prepare("INSERT INTO products (name, sku, category_id, price_cost, price_sale, stock_quantity, supplier_id, type) VALUES (?, ?, ?, ?, ?, ?, ?, 'single')");
        $stmt->execute([$name, $sku, $cat_id, $cost, $sale, $stock, $supp_id]);
        echo "Inserted new item.<br>";
    }

    $pdo->commit();
    echo "<h3>✅ Air Mineral Desa restored at RM 1.00!</h3>";

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo "Error: " . $e->getMessage();
}
?>
