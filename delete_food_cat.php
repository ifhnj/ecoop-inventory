<?php
require_once 'config/database.php';

try {
    echo "<h2>🗑️ Deleting 'Minuman & Makanan' Category...</h2>";

    $stmt = $pdo->prepare("DELETE FROM categories WHERE name LIKE '%Makanan%' OR name LIKE '%Food%'");
    $stmt->execute();
    
    if ($stmt->rowCount() > 0) {
        echo "✅ Deleted {$stmt->rowCount()} category(s).<br>";
    } else {
        echo "Category already deleted or not found.<br>";
    }
    
    // Check for Desa Mineral Water
    $stmt = $pdo->prepare("SELECT * FROM products WHERE name LIKE '%Desa%'");
    $stmt->execute();
    $desa = $stmt->fetch();
    
    if ($desa) {
        echo "ℹ️ Note: '{$desa['name']}' exists in Category ID: {$desa['category_id']}.";
    } else {
        echo "⚠️ Note: 'Desa Mineral Water' is missing from the system.";
    }

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
