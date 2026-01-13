<?php
require_once 'config/database.php';
echo "<style>table, th, td { border: 1px solid black; border-collapse: collapse; padding: 5px; }</style>";
echo "<h2>🕵️ Visual Database Integrity Check</h2>";

try {
    $rows = $pdo->query("SELECT id, type, status, delivery_status, reference_no, created_at FROM transactions WHERE type='return_out' ORDER BY id DESC LIMIT 10")->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($rows) > 0) {
        echo "<table>";
        echo "<tr><th>ID</th><th>Ref</th><th>Status (Main)</th><th>Del Status</th><th>Notes</th></tr>";
        foreach ($rows as $r) {
            echo "<tr>";
            echo "<td>{$r['id']}</td>";
            echo "<td>{$r['reference_no']}</td>";
            echo "<td><b>{$r['status']}</b></td>";
            echo "<td>{$r['delivery_status']}</td>";
            echo "<td>(If Status is 'processing', label should be pickup)</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<h3>❌ No Returns Found in Database!</h3>";
    }

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
