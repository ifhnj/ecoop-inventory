<?php
require_once 'config/database.php';
echo "<h2>Latest 5 TRANSACTIONS (Type 'in')</h2>";
$stmt = $pdo->query("SELECT id, reference_no, total_amount, delivery_status, updated_at FROM transactions WHERE type='in' ORDER BY id DESC LIMIT 5");
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "<table border='1'><tr><th>ID</th><th>Ref</th><th>Total Amount</th><th>Status</th></tr>";
foreach ($rows as $r) {
    echo "<tr>";
    echo "<td>{$r['id']}</td>";
    echo "<td>{$r['reference_no']}</td>";
    echo "<td><strong>{$r['total_amount']}</strong></td>";
    echo "<td>{$r['delivery_status']}</td>";
    echo "</tr>";
}
echo "</table>";
?>
