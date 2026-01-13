<?php
// trigger_low_stock_v2.php
require_once 'config/database.php';
?>
<!DOCTYPE html>
<html>
<head><title>Simulating Low Stock...</title><style>body{font-family:sans-serif;text-align:center;padding:50px;}</style></head>
<body>
    <h2>📉 Force Low Stock (Random)</h2>
<?php
try {
    // 1. Get 5 random products that have stock > 5
    $stmt = $pdo->query("SELECT id, name, stock_quantity FROM products WHERE stock_quantity > 5 ORDER BY RAND() LIMIT 5");
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (count($products) > 0) {
        $update = $pdo->prepare("UPDATE products SET stock_quantity = ? WHERE id = ?");
        
        echo "<ul style='list-style:none;padding:0;'>";
        foreach ($products as $p) {
            // Set to random low number (1-4)
            $new_qty = rand(1, 4);
            $update->execute([$new_qty, $p['id']]);
            echo "<li>🔻 <strong>{$p['name']}</strong>: {$p['stock_quantity']} &to; <strong>{$new_qty}</strong></li>";
        }
        echo "</ul>";
        echo "<h3 style='color:green'>Done! These items are now Low Stock.</h3>";
    } else {
        echo "<h3>All items are already low stock? (No items > 5 found)</h3>";
        // Attempt to just set anything
        $pdo->exec("UPDATE products SET stock_quantity = 3 LIMIT 5");
        echo "Force updated 5 items to quantity 3.";
    }

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
    <br><a href="inventory/index.php?low_stock=1" style="background:#e74c3c;padding:10px;color:white;text-decoration:none;border-radius:5px;">View Low Stock Inventory</a>
</body>
</html>
