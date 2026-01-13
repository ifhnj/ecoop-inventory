<?php
require_once 'config/database.php';

// Set timezone to Malaysia just in case
date_default_timezone_set('Asia/Kuala_Lumpur');
$today = date('Y-m-d');

echo "<h1>Debug Info</h1>";
echo "PHP Date: " . date('Y-m-d H:i:s') . "<br>";
echo "Target Date (\$today): " . $today . "<br>";

echo "<h2>Contents of 'daily_sales_log'</h2>";
$stmt = $pdo->query("SELECT * FROM daily_sales_log");
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (empty($rows)) {
    echo "Table is EMPTY.<br>";
} else {
    echo "<table border='1'><tr><th>ID</th><th>Date</th><th>Created At</th></tr>";
    foreach ($rows as $r) {
        echo "<tr>";
        echo "<td>" . $r['id'] . "</td>";
        echo "<td>" . $r['date'] . "</td>";
        echo "<td>" . $r['created_at'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
}

echo "<h2>Force Delete All for Debug</h2>";
echo "<a href='?action=nuke'>Click to Delete ALL Records</a>";

if (isset($_GET['action']) && $_GET['action'] == 'nuke') {
    $pdo->exec("TRUNCATE TABLE daily_sales_log");
    echo "<br><b>TABLE TRUNCATED.</b> Refresh to verify.";
}
?>
