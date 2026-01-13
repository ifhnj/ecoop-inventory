<?php
// fix_book_names.php
require_once 'config/database.php';

echo "<h2>📚 Correcting Book Terminology...</h2>";

try {
    $pdo->beginTransaction();

    // 1. Rename Category: "Buku Latihan" -> "Buku Aktiviti (Activity Books)"
    // BUT checking if "Buku Latihan (Exercise Books)" was used for "Buku Tulis" too?
    // User said "buku garis satu, buku nota panjang... tu semua buku tulis".
    // "buku latihan ni macam buku aktiviti".
    
    // So let's RENAME the current "Buku Latihan (Exercise Books)" category to "Buku Aktiviti (Activity Books)"
    // because that's where we dumped all the subject books.
    
    $stmt = $pdo->prepare("UPDATE categories SET name = 'Buku Aktiviti (Activity Books)' WHERE name LIKE 'Buku Latihan (Exercise Books)'");
    $stmt->execute();
    
    // 2. Rename ITEMS: "Buku Latihan [Subject]" -> "Buku Aktiviti [Subject]"
    $stmt = $pdo->prepare("UPDATE products SET name = REPLACE(name, 'Buku Latihan', 'Buku Aktiviti') WHERE name LIKE 'Buku Latihan %'");
    $stmt->execute();
    $count = $stmt->rowCount();

    // 3. Ensure a separate category exists for "Buku Tulis (Exercise Books)" 
    // for the blank books (Note book, garis satu etc)
    $cat_tulis = 'Buku Tulis (Exercise Books)';
    $check = $pdo->prepare("SELECT id FROM categories WHERE name = ?");
    $check->execute([$cat_tulis]);
    if (!$check->fetch()) {
        $pdo->prepare("INSERT INTO categories (name) VALUES (?)")->execute([$cat_tulis]);
        $cat_tulis_id = $pdo->lastInsertId();
    } else {
        $cat_tulis_id = $check->fetchColumn(); 
        // Logic error above but fetchColumn works if executed again or fetch returns array
        // actually fetch returns array, so $check->fetch()['id'] is safer if called once.
        // Simplified:
        $s = $pdo->prepare("SELECT id FROM categories WHERE name = ?");
        $s->execute([$cat_tulis]);
        $cat_tulis_id = $s->fetchColumn();
    }

    // 4. Move "Blank Books" to "Buku Tulis" Category
    // Items: Buku Tulis Panjang, Buku Penulisan, Buku Kotak, Buku Garis Satu, Buku Nota Panjang
    
    $blank_books = [
        '%Buku Tulis%', 
        '%Buku Penulisan%', 
        '%Buku Kotak%', 
        '%Buku Garis Satu%', 
        '%Buku Nota%',
        '%Testpad%'
    ];
    
    $moved = 0;
    foreach ($blank_books as $bb) {
        $stmt = $pdo->prepare("UPDATE products SET category_id = ? WHERE name LIKE ?");
        $stmt->execute([$cat_tulis_id, $bb]);
        $moved += $stmt->rowCount();
    }

    $pdo->commit();
    echo "<h3>✅ Terminology Fixed!</h3>";
    echo "1. Renamed $count items to 'Buku Aktiviti'.<br>";
    echo "2. Renamed Category to 'Buku Aktiviti'.<br>";
    echo "3. Created/Verified 'Buku Tulis' category.<br>";
    echo "4. Moved $moved blank books (e.g. Garis Satu, Kotak) to 'Buku Tulis'.<br>";
    
    echo "<br><a href='transactions/stock_out.php'>Check POS</a>";

} catch (Exception $e) {
    $pdo->rollBack();
    echo "Error: " . $e->getMessage();
}
?>
