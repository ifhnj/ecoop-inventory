<?php
// merge_categories_web.php
require_once 'config/database.php';
?>
<!DOCTYPE html>
<html>
<head><title>Merging Categories...</title><style>body{font-family:sans-serif;text-align:center;padding:50px;}</style></head>
<body>
    <h2>🔄 Merging Duplicate Categories</h2>
<?php
try {
    $pdo->beginTransaction();

    // 1. Get the Valid 'Minuman' ID
    $stmt = $pdo->prepare("SELECT id FROM categories WHERE name = 'Minuman'");
    $stmt->execute();
    $dest_id = $stmt->fetchColumn();

    if (!$dest_id) {
        $pdo->exec("INSERT INTO categories (name, description) VALUES ('Minuman', 'Drinks')");
        $dest_id = $pdo->lastInsertId();
    }

    // 2. Find duplicates (Minuman / Drinks OR Makanan)
    $stmt = $pdo->prepare("SELECT id, name FROM categories WHERE (name LIKE '%Minuman%' OR name LIKE '%Makanan%') AND id != ?");
    $stmt->execute([$dest_id]);
    $duplicates = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $moved_count = 0;
    
    foreach ($duplicates as $cat) {
        $move = $pdo->prepare("UPDATE products SET category_id = ? WHERE category_id = ?");
        $move->execute([$dest_id, $cat['id']]);
        $moved_count += $move->rowCount();
        
        $pdo->prepare("DELETE FROM categories WHERE id = ?")->execute([$cat['id']]);
        echo "<div>✅ Merged '{$cat['name']}' into 'Minuman'.</div>";
    }

    $pdo->commit();
    echo "<h3 style='color:green'>Done! All drinks are now under 'Minuman'.</h3>";

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo "<h3 style='color:red'>Error: " . $e->getMessage() . "</h3>";
}
?>
    <br><a href="inventory/index.php" style="background:#2ecc71;padding:10px;color:white;text-decoration:none;border-radius:5px;">Check Inventory</a>
</body>
</html>
