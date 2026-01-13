<?php
require_once 'config/database.php';

try {
    echo "<h2>📚 Moving 'Buku PAFA' to 'Buku Aktiviti'...</h2>";
    
    // 1. Get Target Category ID (Buku Aktiviti)
    $stmt = $pdo->prepare("SELECT id, name FROM categories WHERE name LIKE '%Buku Aktiviti%' LIMIT 1");
    $stmt->execute();
    $targetCat = $stmt->fetch();
    
    if (!$targetCat) {
        die("❌ Error: Category 'Buku Aktiviti' not found.");
    }
    echo "Target Category: " . $targetCat['name'] . " (ID: " . $targetCat['id'] . ")<br>";

    // 2. Move Product
    $prodName = '%PAFA%';
    $update = $pdo->prepare("UPDATE products SET category_id = ? WHERE name LIKE ?");
    $update->execute([$targetCat['id'], $prodName]);
    
    if ($update->rowCount() > 0) {
        echo "✅ Successfully moved {$update->rowCount()} item(s) (Buku PAFA).<br>";
    } else {
        echo "⚠️ No items found matching 'PAFA' to move.<br>";
    }

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
