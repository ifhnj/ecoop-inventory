<?php
// rename_minuman_final.php
require_once 'config/database.php';
?>
<!DOCTYPE html>
<html>
<head><title>Renaming...</title><style>body{font-family:sans-serif;text-align:center;padding:50px;}</style></head>
<body>
    <h2>🏷️ Renaming Category</h2>
<?php
try {
    $target_name = "Minuman (Drinks)"; // Standardized casing

    // Check if target already exists to prevent duplicate error
    $check = $pdo->prepare("SELECT id FROM categories WHERE name = ?");
    $check->execute([$target_name]);
    $existing_id = $check->fetchColumn();

    if ($existing_id) {
        // If "Minuman (Drinks)" already exists, we merge "Minuman" into it
        echo "<div>Target '{$target_name}' already exists. Merging...</div>";
        $pdo->prepare("UPDATE products SET category_id = ? WHERE category_id = (SELECT id FROM categories WHERE name = 'Minuman')")->execute([$existing_id]);
        $pdo->exec("DELETE FROM categories WHERE name = 'Minuman'");
    } else {
        // Just rename "Minuman" to "Minuman (Drinks)"
        $sql = "UPDATE categories SET name = ? WHERE name = 'Minuman' OR name LIKE '%Minuman%' LIMIT 1";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$target_name]);
    }

    echo "<h3 style='color:green'>✅ Changed to: {$target_name}</h3>";

} catch (Exception $e) {
    echo "<h3 style='color:red'>Error: " . $e->getMessage() . "</h3>";
}
?>
    <br><a href="inventory/index.php" style="background:#2ecc71;padding:10px;color:white;text-decoration:none;border-radius:5px;">View Inventory</a>
</body>
</html>
