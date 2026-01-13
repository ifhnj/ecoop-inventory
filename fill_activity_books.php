<?php
// fill_activity_books.php
require_once 'config/database.php';

echo "<h2>📚 Filling Missing Activity Books...</h2>";

try {
    $pdo->beginTransaction();

    // 1. Get Category ID
    $cat_name = 'Buku Aktiviti (Activity Books)';
    $stmt = $pdo->prepare("SELECT id FROM categories WHERE name = ?");
    $stmt->execute([$cat_name]);
    $cat_id = $stmt->fetchColumn();

    if (!$cat_id) {
        die("Category '$cat_name' NOT FOUND. Please run cleanup first.");
    }

    // 2. Define Full Matrix
    $forms_lower = ['Ting. 1', 'Ting. 2', 'Ting. 3'];
    $forms_upper = ['Ting. 4', 'Ting. 5'];

    $subs_lower = [
        'Bahasa Melayu', 'Bahasa Inggeris', 'Matematik', 'Sains', 'Sejarah', 
        'Geografi', 'Reka Bentuk (RBT)', 'Asas Sains Komputer (ASK)', 
        'Pendidikan Islam', 'Pendidikan Moral', 'Pendidikan Seni Visual (PSV)', 'PJPK'
    ];

    $subs_upper = [
        'Bahasa Melayu', 'Bahasa Inggeris', 'Matematik', 'Sains', 'Sejarah', 
        'Pendidikan Islam', 'Pendidikan Moral', 'PJPK',
        'Biologi', 'Fizik', 'Kimia', 'Matematik Tambahan', 
        'Prinsip Akaun', 'Perniagaan', 'Ekonomi', 'Tasawwur Islam', 'Pendidikan Seni Visual (PSV)'
    ];

    $books_to_add = [];

    // Generate List
    foreach ($forms_lower as $f) {
        foreach ($subs_lower as $s) {
            $books_to_add[] = ["Buku Aktiviti $s $f", 5.50]; // Avg Price
        }
    }
    foreach ($forms_upper as $f) {
        foreach ($subs_upper as $s) {
            $books_to_add[] = ["Buku Aktiviti $s $f", 6.50]; // Avg Price Higher
        }
    }

    $count = 0;
    foreach ($books_to_add as $book) {
        $name = $book[0];
        $price = $book[1];
        
        // Check if exists (Loose match to avoid duplicate if spacing differs)
        $check = $pdo->prepare("SELECT id FROM products WHERE name = ?");
        $check->execute([$name]);
        
        if (!$check->fetch()) {
            // Generate SKU
            $sku_base = strtoupper(substr(preg_replace('/[^A-Z]/', '', $name), 0, 8)); // e.g. BUKUAKTI
            // Make unique SKU
            $sku = "BK-ACT-" . rand(1000,9999); 
            
            $pdo->prepare("INSERT INTO products (name, sku, category_id, price_cost, price_sale, stock_quantity, supplier_id) VALUES (?, ?, ?, ?, ?, 50, 1)")
                ->execute([$name, $sku, $cat_id, $price * 0.7, $price]);
            $count++;
            echo "Added: $name<br>";
        }
    }

    $pdo->commit();
    
    if ($count == 0) {
        echo "<h3>✅ All books already exist! Nothing added.</h3>";
    } else {
        echo "<h3>✅ Added $count missing activity books!</h3>";
    }
    echo "<br><a href='transactions/stock_out.php'>Check POS</a>";

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo "Error: " . $e->getMessage();
}
?>
