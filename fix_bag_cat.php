<?php
require_once 'config/database.php';
try {
    echo "<h2>👜 Moving Bags to Souvenirs...</h2>";
    
    // Get Souvenirs ID
    $stmt = $pdo->prepare("SELECT id FROM categories WHERE name LIKE '%Cenderahati%' LIMIT 1");
    $stmt->execute();
    $cat_souv = $stmt->fetchColumn();
    
    if ($cat_souv) {
        $sql = "UPDATE products SET category_id = ? WHERE name LIKE 'Beg Logo SSAJ%'";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$cat_souv]);
        echo "✅ Updated {$stmt->rowCount()} items to Category ID: $cat_souv.<br>";
    } else {
        echo "❌ Category 'Cenderahati' not found.<br>";
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
