<?php
// add_subject_books.php
require_once 'config/database.php';

echo "<h2>📚 Adding Subject Exercise Books...</h2>";

try {
    $pdo->beginTransaction();

    // 1. Get Category ID
    $cat_name = 'Buku Aktiviti (Activity Books)';
    $stmt = $pdo->prepare("SELECT id FROM categories WHERE name = ?");
    $stmt->execute([$cat_name]);
    $cat = $stmt->fetch();
    
    if (!$cat) {
        // Fallback create if missing
        $pdo->prepare("INSERT INTO categories (name) VALUES (?)")->execute([$cat_name]);
        $cat_id = $pdo->lastInsertId();
    } else {
        $cat_id = $cat['id'];
    }

    // LIST OF BOOKS
    // [Subject Name, Variations, Price]
    
    $common_subs = [
        ['Bahasa Melayu', ['Ting. 1', 'Ting. 2', 'Ting. 3', 'Ting. 4', 'Ting. 5'], 12.50],
        ['English', ['Form 1', 'Form 2', 'Form 3', 'Form 4', 'Form 5'], 12.50],
        ['Matematik', ['Ting. 1', 'Ting. 2', 'Ting. 3', 'Ting. 4', 'Ting. 5'], 15.50], // Thicker
        ['Sains', ['Ting. 1', 'Ting. 2', 'Ting. 3', 'Ting. 4', 'Ting. 5'], 15.50],
        ['Sejarah', ['Ting. 1', 'Ting. 2', 'Ting. 3', 'Ting. 4', 'Ting. 5'], 13.50],
        ['Geografi', ['Ting. 1', 'Ting. 2', 'Ting. 3'], 12.00],
        ['Pendidikan Islam', ['Ting. 1', 'Ting. 2', 'Ting. 3', 'Ting. 4', 'Ting. 5'], 11.50],
        ['Pendidikan Moral', ['Ting. 1', 'Ting. 2', 'Ting. 3', 'Ting. 4', 'Ting. 5'], 11.50],
        ['RBT (Reka Bentuk)', ['Ting. 1', 'Ting. 2', 'Ting. 3'], 13.00],
        ['ASK (Asas Sains Komputer)', ['Ting. 1', 'Ting. 2', 'Ting. 3'], 13.00],
    ];

    $upper_electives = [
        ['Biologi', ['Ting. 4', 'Ting. 5'], 18.50],
        ['Fizik', ['Ting. 4', 'Ting. 5'], 18.50],
        ['Kimia', ['Ting. 4', 'Ting. 5'], 18.50],
        ['Matematik Tambahan', ['Ting. 4', 'Ting. 5'], 19.00],
        ['Prinsip Akaun', ['Ting. 4', 'Ting. 5'], 16.50],
        ['Perniagaan', ['Ting. 4', 'Ting. 5'], 15.50],
        ['Ekonomi', ['Ting. 4', 'Ting. 5'], 15.50],
        ['Tasawwur Islam', ['Ting. 4', 'Ting. 5'], 14.50],
        ['Pendidikan Seni (PSV)', ['Ting. 4', 'Ting. 5'], 14.50],
    ];

    $books_to_add = [];

    // Process Common
    foreach ($common_subs as $sub) {
        $name = $sub[0];
        $vars = $sub[1];
        $price = $sub[2];
        foreach ($vars as $v) {
            $books_to_add[] = ["Buku Latihan $name $v", $price];
        }
    }

    // Process Electives
    foreach ($upper_electives as $sub) {
        $name = $sub[0];
        $vars = $sub[1];
        $price = $sub[2];
        foreach ($vars as $v) {
            $books_to_add[] = ["Buku Latihan $name $v", $price];
        }
    }

    $count = 0;
    foreach ($books_to_add as $book) {
        $name = $book[0];
        $price_sale = $book[1];
        $price_cost = round($price_sale * 0.75, 2);
        
        // Generate SKU: BK-SUBJ-LVL
        // Strip spaces, simplistic
        $sku_base = preg_replace('/[^A-Z0-9]/', '', strtoupper($name));
        $sku = substr($sku_base, 0, 10) . '-' . rand(100,999);
        
        // Check Exist
        $check = $pdo->prepare("SELECT id FROM products WHERE name = ?");
        $check->execute([$name]);
        
        if (!$check->fetch()) {
            $stmt = $pdo->prepare("INSERT INTO products (name, sku, category_id, price_cost, price_sale, stock_quantity, supplier_id) VALUES (?, ?, ?, ?, ?, ?, 1)");
            $stmt->execute([$name, $sku, $cat_id, $price_cost, $price_sale, rand(30, 80)]);
            $count++;
        }
    }

    $pdo->commit();
    echo "<h3>✅ Added $count Subject Books!</h3>";
    echo "<p>Subjects: BM, BI, Math, Science, Sejarah, Geog, PAI, Moral, RBT, ASK, Bio, Fizik, Kimia, AddMath, Akaun, Econs...</p>";
    echo "<br><a href='transactions/stock_out.php'>Back to POS</a>";

} catch (Exception $e) {
    $pdo->rollBack();
    echo "Error: " . $e->getMessage();
}
?>
