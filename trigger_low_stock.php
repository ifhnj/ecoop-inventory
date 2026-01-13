<?php
// trigger_low_stock.php
require_once 'config/database.php';
?>
<!DOCTYPE html>
<html>
<head><title>Simulating Low Stock...</title><style>body{font-family:sans-serif;text-align:center;padding:50px;}</style></head>
<body>
    <h2>📉 Simulating Low Stock Items</h2>
<?php
try {
    $items_to_lower = [
        'Air Mineral Desa' => 3,     // Threshold usually 10
        'Pen Biru' => 5,
        'Kertas A4' => 2,
        'Buku Latihan Garis Satu' => 8
    ];

    echo "<ul style='list-style:none;padding:0;'>";

    $stmt = $pdo->prepare("UPDATE products SET stock_quantity = ? WHERE name LIKE ?");
    
    foreach ($items_to_lower as $name => $qty) {
        $stmt->execute([$qty, "%$name%"]);
        if ($stmt->rowCount() > 0) {
            echo "<li>🔻 <strong>$name</strong> now has <strong>$qty</strong> units (Low Stock).</li>";
        } else {
             // Fallback if exact name not found
             echo "<li>⚠️ Could not find exact match for '$name'.</li>";
        }
    }
    echo "</ul>";

    echo "<h3 style='color:green'>Done. Check Inventory now.</h3>";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
    <br><a href="inventory/index.php?low_stock=1" style="background:#e74c3c;padding:10px;color:white;text-decoration:none;border-radius:5px;">To View Low Stock</a>
</body>
</html>
