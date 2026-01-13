<?php
require_once 'config/database.php';
echo "<h2>Transactions Table Schema</h2>";
$stmt = $pdo->query("DESCRIBE transactions");
$cols = $stmt->fetchAll(PDO::FETCH_ASSOC);
echo "<table border='1'><tr><th>Field</th><th>Type</th><th>Null</th><th>Default</th></tr>";
foreach ($cols as $c) {
    echo "<tr><td>{$c['Field']}</td><td>{$c['Type']}</td><td>{$c['Null']}</td><td>{$c['Default']}</td></tr>";
}
echo "</table>";
?>
