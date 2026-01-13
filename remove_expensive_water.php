<?php
require_once 'config/database.php';

try {
    echo "<h2>🧹 Removing Incorrect Price Water (RM 1.50)...</h2>";

    // Select to confirm first
    $stmt = $pdo->prepare("SELECT id, name, price_sale FROM products WHERE (name LIKE '%Air Mineral%' OR name LIKE '%Desa%') AND price_sale = 1.50");
    $stmt->execute();
    $items = $stmt->fetchAll();

    if (count($items) > 0) {
        foreach ($items as $item) {
            echo "Found duplicate/old item: <strong>{$item['name']}</strong> (RM {$item['price_sale']}) - Deleting...<br>";
        }

        $del = $pdo->prepare("DELETE FROM products WHERE (name LIKE '%Air Mineral%' OR name LIKE '%Desa%') AND price_sale = 1.50");
        $del->execute();
        echo "<h3>✅ Removed " . $del->rowCount() . " Items.</h3>";
    } else {
        echo "No items found with price RM 1.50.<br>";
    }

    // Verify current stock
    echo "<hr><h3>💧 Current Water Status:</h3>";
    $curr = $pdo->query("SELECT name, price_sale FROM products WHERE name LIKE '%Air Mineral%' OR name LIKE '%Desa%'");
    while ($row = $curr->fetch()) {
        echo "{$row['name']} : RM {$row['price_sale']}<br>";
    }

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
