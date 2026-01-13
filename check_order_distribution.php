<?php
require_once __DIR__ . '/config/database.php';

echo "<h1>Order Distribution by Supplier</h1>";

$sql = "SELECT t.supplier_id, s.name, COUNT(*) as count 
        FROM transactions t 
        LEFT JOIN suppliers s ON t.supplier_id = s.id 
        WHERE t.type IN ('in', 'return_out')
        GROUP BY t.supplier_id";

$stmt = $pdo->query($sql);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "<table border='1'><tr><th>Supplier ID</th><th>Name</th><th>Order Count</th></tr>";
foreach ($rows as $r) {
    echo "<tr>";
    echo "<td>" . ($r['supplier_id'] ?: 'NULL') . "</td>";
    echo "<td>" . ($r['name'] ?: 'Unknown') . "</td>";
    echo "<td>" . $r['count'] . "</td>";
    echo "</tr>";
}
echo "</table>";

// Check if we can reassign some to ID 1
$pending = $pdo->query("SELECT COUNT(*) FROM transactions WHERE status = 'pending' AND type='in'")->fetchColumn();
echo "<br><strong>Total Pending Orders Available:</strong> $pending";

if ($pending > 0) {
    echo "<form method='POST'>
            <input type='submit' name='assign' value='Assign 3 Pending Orders to Pustaka Rakyat (ID 1)'>
          </form>";
}

if (isset($_POST['assign'])) {
    $pdo->exec("UPDATE transactions SET supplier_id = 1 WHERE type='in' AND status='pending' LIMIT 3");
    echo "<br><strong style='color:green'>Assigned 3 orders to ID 1! Refresh to check.</strong>";
}
?>
