<?php
// cleanup_category_web.php
require_once 'config/database.php';
?>
<!DOCTYPE html>
<html>
<head>
    <title>Cleaning Categories...</title>
    <style>body{font-family:sans-serif;text-align:center;padding:50px;}</style>
</head>
<body>
    <h2>🧹 Category Cleanup</h2>
<?php
try {
    // 1. Find the specific category likely created earlier
    $target = "Minuman / Drinks"; // What I created
    
    // Update it to "Minuman"
    $sql = "UPDATE categories SET name = 'Minuman' WHERE name LIKE '%Minuman%' OR name LIKE '%Makanan%'";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    
    if ($stmt->rowCount() > 0) {
        echo "<h3 style='color:green'>✅ Success! Renamed category to 'Minuman' only.</h3>";
        echo "<p>Removed 'Makanan' label as requested.</p>";
    } else {
        echo "<h3 style='color:orange'>ℹ️ No category found with 'Minuman/Makanan' to rename.</h3>";
        // Maybe check if 'Minuman' already exists?
    }

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
    <br><a href="inventory/index.php">Back to Inventory</a>
</body>
</html>
