<?php
// add_basic_stationery.php
require_once 'config/database.php';

echo "<h2>✏️ Restoring Basic Stationery...</h2>";

try {
    $pdo->beginTransaction();

    // 1. Get/Create Categories
    $cat_name = 'Alat Tulis (Stationery)';
    $stmt = $pdo->prepare("SELECT id FROM categories WHERE name = ?");
    $stmt->execute([$cat_name]);
    $cat = $stmt->fetch();
    
    if (!$cat) {
        $pdo->prepare("INSERT INTO categories (name) VALUES (?)")->execute([$cat_name]);
        $cat_id = $pdo->lastInsertId();
    } else {
        $cat_id = $cat['id'];
    }

    // LIST OF BASIC ITEMS
    // [Name, SKU, Cost, Sale, Stock, SupplierName pattern]
    // Note: Supplier ID will be fetched dynamically or defaulted to NULL
    
    // Suppliers: Pustaka, Kluang, ChinHwa
    $prods = [
        ['Pilot G2 Gel Pen (Blue)', 'PEN-G2-BLU', 3.20, 4.50, 120, 'Kluang'],
        ['Pilot G2 Gel Pen (Black)', 'PEN-G2-BLK', 3.20, 4.50, 80, 'Kluang'],
        ['Buncho Oil Pastels (12 Cols)', 'ART-BUN-12', 6.50, 8.90, 40, 'Pustaka'],
        ['Faber Castell 2B Pencil (Box)', 'PEN-2B-FB', 8.00, 12.00, 30, 'Chin'],
        ['Liquid Paper Papermate', 'CORR-LIQ', 4.50, 6.00, 50, 'Kluang'],
        ['Kertas A4 70gsm (IK Yellow)', 'P-A4-70', 11.50, 14.00, 5, 'Chin'],
        ['Mechanical Pencil Rotring', 'PENCIL-M-ROT', 12.50, 18.00, 15, 'Kluang'],
        ['Pembaris Panjang 30cm', 'RULE-30CM', 0.80, 1.20, 50, 'Pustaka'],
        ['Pemadam Stabilo (Hitam)', 'ERASER-BLK', 0.50, 1.00, 100, 'Pustaka']
    ];

    $count = 0;
    foreach ($prods as $p) {
        $name = $p[0];
        $sku = $p[1];
        $cost = $p[2];
        $sale = $p[3];
        $qty = $p[4];
        $suppName = $p[5];

        // Fetch Supplier ID
        $sSearch = "%$suppName%";
        $suppIdStmt = $pdo->prepare("SELECT id FROM suppliers WHERE name LIKE ? LIMIT 1");
        $suppIdStmt->execute([$sSearch]);
        $supplier_id = $suppIdStmt->fetchColumn() ?: null;

        // Check Duplicates
        $check = $pdo->prepare("SELECT id FROM products WHERE sku = ?");
        $check->execute([$sku]);
        
        if (!$check->fetch()) {
            $stmt = $pdo->prepare("INSERT INTO products (name, sku, category_id, price_cost, price_sale, stock_quantity, supplier_id, type) VALUES (?, ?, ?, ?, ?, ?, ?, 'single')");
            $stmt->execute([$name, $sku, $cat_id, $cost, $sale, $qty, $supplier_id]);
            $count++;
        }
    }

    $pdo->commit();
    echo "<h3>✅ Added $count missing stationery items.</h3>";

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo "Error: " . $e->getMessage();
}
?>
