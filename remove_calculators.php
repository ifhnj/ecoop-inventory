<?php
require_once 'config/database.php';

try {
    echo "<h2>🧮 Removing Calculators...</h2>";

    $stmt = $pdo->prepare("DELETE FROM products WHERE name LIKE 'Calculator%' OR sku LIKE 'CALC-%'");
    $stmt->execute();
    
    if ($stmt->rowCount() > 0) {
        echo "✅ Deleted {$stmt->rowCount()} calculator item(s).<br>";
    } else {
        echo "No calculators found to delete.<br>";
    }

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
