<?php
require_once 'config/database.php';

try {
    echo "<h2>💧 Fixing/Restoring 'Minuman' Category...</h2>";
    $pdo->beginTransaction();

    // 1. Manage Category
    // Find loose match
    $stmt = $pdo->prepare("SELECT id FROM categories WHERE name LIKE '%Minuman%' OR name LIKE '%Drink%' LIMIT 1");
    $stmt->execute();
    $cat = $stmt->fetch();
    
    $finalName = 'Minuman (Drinks)';

    if ($cat) {
        // Update Name
        $update = $pdo->prepare("UPDATE categories SET name = ? WHERE id = ?");
        $update->execute([$finalName, $cat['id']]);
        $cat_id = $cat['id'];
        echo "✅ Renamed existing category to '$finalName'.<br>";
    } else {
        // Create
        $create = $pdo->prepare("INSERT INTO categories (name) VALUES (?)");
        $create->execute([$finalName]);
        $cat_id = $pdo->lastInsertId();
        echo "✅ Created new category '$finalName'.<br>";
    }

    // 2. Manage Product
    $prodName = 'Air Mineral Desa (500ml)';
    $sku = 'DRK-DESA-500';
    $price = 1.00;
    
    // Find Supplier (Desa)
    $suppStmt = $pdo->prepare("SELECT id FROM suppliers WHERE name LIKE '%Desa%' LIMIT 1");
    $suppStmt->execute();
    $suppId = $suppStmt->fetchColumn() ?: 1; // Fallback to 1 if missing

    $check = $pdo->prepare("SELECT id FROM products WHERE sku = ?");
    $check->execute([$sku]);
    
    if ($check->fetch()) {
        $updateP = $pdo->prepare("UPDATE products SET price_sale = ?, category_id = ?, name = ? WHERE sku = ?");
        $updateP->execute([$price, $cat_id, $prodName, $sku]);
        echo "✅ Updated '$prodName' to RM $price.<br>";
    } else {
        $insert = $pdo->prepare("INSERT INTO products (name, sku, category_id, price_cost, price_sale, stock_quantity, supplier_id, type) VALUES (?, ?, ?, ?, ?, ?, ?, 'single')");
        $insert->execute([$prodName, $sku, $cat_id, 0.60, $price, 240, $suppId]);
        echo "✅ Added '$prodName' at RM $price.<br>";
    }

    $pdo->commit();

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo "Error: " . $e->getMessage();
}
?>
