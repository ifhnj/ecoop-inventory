<?php
// refine_activity_books.php
require_once 'config/database.php';

echo "<h2>📚 Refining Activity Books & PAFA...</h2>";

try {
    $pdo->beginTransaction();

    // 1. Get Category ID 'Buku Aktiviti (Activity Books)'
    $cat_name = 'Buku Aktiviti (Activity Books)';
    $stmt = $pdo->prepare("SELECT id FROM categories WHERE name = ?");
    $stmt->execute([$cat_name]);
    $cat_id = $stmt->fetchColumn();

    if (!$cat_id) {
        // Just in case
        $pdo->prepare("INSERT INTO categories (name) VALUES (?)")->execute([$cat_name]);
        $cat_id = $pdo->lastInsertId();
    }

    // 2. Add EXAM PREP BOOKS (Past Year, Teknik Menjawab)
    $exam_books = [
        ['Kertas Soalan Sebenar SPM (Past Year) - Matematik', 'BK-SPM-PY-MATH', 15.90],
        ['Kertas Soalan Sebenar SPM (Past Year) - Sains', 'BK-SPM-PY-SCI', 15.90],
        ['Kertas Soalan Sebenar SPM (Past Year) - Sejarah', 'BK-SPM-PY-SEJ', 14.90],
        ['Kertas Soalan Sebenar SPM (Past Year) - Bahasa Melayu', 'BK-SPM-PY-BM', 14.90],
        ['Kertas Soalan Sebenar SPM (Past Year) - Bahasa Inggeris', 'BK-SPM-PY-BI', 14.90],
        
        ['Teknik Menjawab Cemerlang Sejarah', 'BK-TEK-SEJ', 12.50],
        ['Teknik Menjawab Cemerlang Bahasa Melayu', 'BK-TEK-BM', 12.50],
        ['Teknik Menjawab A+ Matematik SPM', 'BK-TEK-MATH', 13.90]
    ];

    foreach ($exam_books as $eb) {
        $name = $eb[0];
        $sku = $eb[1];
        $price = $eb[2];
        
        // Remove old duplicates if any
        $pdo->prepare("DELETE FROM products WHERE sku = ?")->execute([$sku]);
        
        $pdo->prepare("INSERT INTO products (name, sku, category_id, price_cost, price_sale, stock_quantity, supplier_id) VALUES (?, ?, ?, ?, ?, 50, 1)")
            ->execute([$name, $sku, $cat_id, $price * 0.7, $price]);
            
        echo "Added: $name<br>";
    }

    // 3. REVERT PAFA to Generic (No Form)
    // First, delete the specific ones we made
    $del = $pdo->prepare("DELETE FROM products WHERE name LIKE 'Buku Aktiviti PAFA Ting.%' OR sku LIKE 'BK-PAFA-%'");
    $del->execute();
    echo "Removed specific form-based PAFA books.<br>";

    // Now insert Generic PAFA
    $pafa_name = "Buku PAFA (Semua Tingkatan)";
    $pafa_sku = "BK-PAFA-GEN";
    $pafa_price = 3.20;
    
    $pdo->prepare("INSERT INTO products (name, sku, category_id, price_cost, price_sale, stock_quantity, supplier_id) VALUES (?, ?, ?, ?, ?, 200, 1)")
        ->execute([$pafa_name, $pafa_sku, $cat_id, 2.00, $pafa_price]);
        
    echo "Added Generic '$pafa_name' @ RM$pafa_price<br>";

    $pdo->commit();
    echo "<h3>✅ Activity Books Refined!</h3>";
    echo "Added Past Year Questions, Method Books, and reverted PAFA to single item.";
    echo "<br><a href='transactions/stock_out.php'>Check POS</a>";

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo "Error: " . $e->getMessage();
}
?>
