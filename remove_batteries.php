<?php
require_once 'config/database.php';

try {
    echo "<h2>🔋 Removing Batteries...</h2>";

    $stmt = $pdo->prepare("DELETE FROM products WHERE name LIKE 'Bateri%' OR sku LIKE 'BAT-%'");
    $stmt->execute();
    
    if ($stmt->rowCount() > 0) {
        echo "✅ Deleted {$stmt->rowCount()} battery item(s).<br>";
    } else {
        echo "No batteries found to delete.<br>";
    }

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
