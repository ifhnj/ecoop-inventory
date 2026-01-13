<?php
require_once 'config/database.php';

try {
    echo "<h2>🗑️ Deleting 'Minuman' Category & Items...</h2>";

    // 1. Get Category ID
    $stmt = $pdo->prepare("SELECT id FROM categories WHERE name LIKE '%Minuman%'");
    $stmt->execute();
    $cat = $stmt->fetch();

    if ($cat) {
        // 2. Delete Items first
        $delProds = $pdo->prepare("DELETE FROM products WHERE category_id = ?");
        $delProds->execute([$cat['id']]);
        echo "✅ Deleted {$delProds->rowCount()} item(s) (including Air Mineral Desa).<br>";

        // 3. Delete Category
        $delCat = $pdo->prepare("DELETE FROM categories WHERE id = ?");
        $delCat->execute([$cat['id']]);
        echo "✅ Deleted Category 'Minuman'.<br>";
    } else {
        echo "Category 'Minuman' not found.<br>";
    }

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
