<?php
// fix_pafa.php
require_once 'config/database.php';

echo "<h2>📖 Fixing PAFA Books...</h2>";

try {
    $pdo->beginTransaction();

    // 1. Get Category ID for "Buku Aktiviti"
    // Note: Name might be "Buku Aktiviti (Activity Books)" now
    $stmt = $pdo->prepare("SELECT id FROM categories WHERE name LIKE 'Buku Aktiviti%'");
    $stmt->execute();
    $cat_id = $stmt->fetchColumn();

    if (!$cat_id) {
        throw new Exception("Category 'Buku Aktiviti' not found. Run fix_books_final.php first.");
    }

    // 2. Delete old Generic PAFA AND any existing SKU collisions
    $del = $pdo->prepare("DELETE FROM products WHERE name LIKE 'Buku PAFA%' OR sku LIKE 'BK-PAFA-%'");
    $del->execute();
    echo "Deleted old generic 'Buku PAFA' and cleared conflicting SKUs.<br>";

    // 3. Insert PAFA by Form (Ting. 1 - 5)
    // Price: User said RM 5.20 initially. Let's keep that.
    
    $forms = ['Ting. 1', 'Ting. 2', 'Ting. 3', 'Ting. 4', 'Ting. 5'];
    
    foreach ($forms as $f) {
        $name = "Buku Aktiviti PAFA $f";
        $sku = "BK-PAFA-" . str_replace(['Ting. ', ' '], '', $f);
        $price = 5.20;
        $cost = 3.50;
        
        $insert = $pdo->prepare("INSERT INTO products (name, sku, category_id, price_cost, price_sale, stock_quantity, supplier_id) VALUES (?, ?, ?, ?, ?, 50, 1)");
        $insert->execute([$name, $sku, $cat_id, $cost, $price]);
        echo "Added: $name<br>";
    }

    $pdo->commit();
    echo "<h3>✅ PAFA Fixed!</h3>";
    echo "Now listed under 'Buku Aktiviti' by Form.<br>";
    echo "<br><a href='transactions/stock_out.php'>Check POS</a>";

} catch (Exception $e) {
    $pdo->rollBack();
    echo "Error: " . $e->getMessage();
}
?>
