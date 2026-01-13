<?php
// fix_books_final.php
require_once 'config/database.php';

echo "<h2>📚 Finalizing Book Categories...</h2>";

try {
    $pdo->beginTransaction();

    // 1. Ensure Categories Exist & Get IDs
    $cats = ['Buku Tulis (Blank/Exercise)', 'Buku Aktiviti (Subject/Activity)'];
    $cat_ids = [];

    foreach ($cats as $cname) {
        $stmt = $pdo->prepare("SELECT id FROM categories WHERE name = ?");
        $stmt->execute([$cname]);
        $res = $stmt->fetch();
        if (!$res) {
            $pdo->prepare("INSERT INTO categories (name) VALUES (?)")->execute([$cname]);
            $cat_ids[$cname] = $pdo->lastInsertId();
        } else {
            $cat_ids[$cname] = $res['id'];
        }
    }

    $id_tulis = $cat_ids['Buku Tulis (Blank/Exercise)'];
    $id_aktiviti = $cat_ids['Buku Aktiviti (Subject/Activity)'];

    // 2. MOVE "Buku Tulis" Items
    // List from user: Garis Satu, Nota Panjang, Logo Sekolah, Penulisan BM/BI, Kotak, Testpad, PAJSK
    
    $tulis_keywords = [
        '%Garis Satu%',
        '%Nota Panjang%',
        '%Logo Sekolah%',
        '%Penulisan%', // Covers BM and BI
        '%Buku Kotak%',
        '%Testpad%',
        '%PAJSK%',
        '%Buku Log%' // Usually blank too
    ];

    echo "<h3>Moving to 'Buku Tulis':</h3><ul>";
    foreach ($tulis_keywords as $k) {
        $stmt = $pdo->prepare("UPDATE products SET category_id = ? WHERE name LIKE ?");
        $stmt->execute([$id_tulis, $k]);
        if ($stmt->rowCount() > 0) echo "<li>Updated items matching '$k'</li>";
    }
    echo "</ul>";

    // 3. MOVE Subject Books to "Buku Aktiviti"
    // Basically anything starting with "Buku Aktiviti" or "Buku Latihan" that IS NOT in the invalid list
    // Actually, we can just update anything with "Buku Aktiviti" in name
    
    $stmt = $pdo->prepare("UPDATE products SET category_id = ? WHERE name LIKE 'Buku Aktiviti%' OR name LIKE 'Buku Latihan%'");
    $stmt->execute([$id_aktiviti]);
    // BUT we might have accidentally moved "Buku Latihan Garis Satu" if it existed. 
    // Re-run step 2 to pull them back to Tulis if they match keywords?
    // Yes, safer to run step 2 AFTER step 3? No, let's keep it specific.
    
    // Let's force update the Tulis ones again just in case step 3 overwrote them
    foreach ($tulis_keywords as $k) {
        $pdo->prepare("UPDATE products SET category_id = ? WHERE name LIKE ?")->execute([$id_tulis, $k]);
    }

    // 4. DELETE "Invalid" items (User: "buku aktiviti garis satu tu tak wujud")
    // Use precise logic: If name contains "Buku Aktiviti" AND "Garis Satu" -> Delete or Rename
    // Likely I didn't create "Buku Aktiviti Garis Satu", but "Buku Latihan Garis Satu" from seed.
    // If it's "Buku Latihan Garis Satu", it refers to "Buku Tulis Garis Satu". So rename it instead of delete.
    
    $pdo->exec("UPDATE products SET name = REPLACE(name, 'Buku Latihan', 'Buku Tulis') WHERE name LIKE '%Garis Satu%' OR name LIKE '%Buku Kotak%'");
    $pdo->exec("UPDATE products SET name = REPLACE(name, 'Buku Aktiviti', 'Buku Tulis') WHERE name LIKE '%Garis Satu%' OR name LIKE '%Buku Kotak%'");

    echo "<h3>Renamed/Cleaned up names.</h3>";

    // 5. ADD Exam Tips / Extra Activity Books
    $extras = [
        ['Tips Menjawab Kertas 3 Sejarah (SPM)', 'BK-TIPS-SEJ', 8.50],
        ['Modul A+ Matematik (Ting. 5)', 'BK-MOD-MATH-5', 12.90],
        ['Kertas Model SPM (Biologi)', 'BK-MOD-BIO', 15.00],
        ['Kertas Model SPM (Fizik)', 'BK-MOD-PHY', 15.00],
        ['Kertas Model SPM (Kimia)', 'BK-MOD-CHEM', 15.00],
        ['Modul Pintar Bahasa Melayu (PT3)', 'BK-MOD-BM-3', 10.50]
    ];

    foreach ($extras as $ex) {
        $check = $pdo->prepare("SELECT id FROM products WHERE sku = ?");
        $check->execute([$ex[1]]);
        if (!$check->fetch()) {
            $pdo->prepare("INSERT INTO products (name, sku, category_id, price_cost, price_sale, stock_quantity, supplier_id) VALUES (?, ?, ?, ?, ?, 50, 1)")
                ->execute([$ex[0], $ex[1], $id_aktiviti, $ex[2]*0.7, $ex[2]]);
            echo "Added: {$ex[0]}<br>";
        }
    }

    $pdo->commit();
    echo "<h3>✅ Books Categorized correctly!</h3>";
    echo "<p>Buku Tulis = Blank/PAJSK<br>Buku Aktiviti = Subjects + Tips</p>";
    echo "<br><a href='transactions/stock_out.php'>Check POS</a>";

} catch (Exception $e) {
    $pdo->rollBack();
    echo "Error: " . $e->getMessage();
}
?>
