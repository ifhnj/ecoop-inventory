<?php
require_once __DIR__ . '/config/database.php';

try {
    $stmt = $pdo->query("DESCRIBE transactions");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h1>Transactions Schema</h1>";
    echo "<table border='1'><tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
    foreach ($columns as $col) {
        echo "<tr>";
        foreach ($col as $val) echo "<td>$val</td>";
        echo "</tr>";
    }
    echo "</table>";

    // Also check Suppliers count just in case
    $sCount = $pdo->query("SELECT count(*) FROM suppliers")->fetchColumn();
    echo "<h3>Suppliers Count: $sCount</h3>";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
