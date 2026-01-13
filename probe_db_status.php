<?php
require_once __DIR__ . '/config/database.php';

echo "<h1>Database Probe: ecoop_db</h1>";
echo "Host: " . $host . "<br>";
echo "Current Time: " . date('Y-m-d H:i:s') . "<br><hr>";

// Check Users
$users = $pdo->query("SELECT count(*) FROM users")->fetchColumn();
echo "Users Count: $users<br>";

// Check Transactions Today
$today = date('Y-m-d');
$stmt = $pdo->prepare("SELECT count(*) as cnt, sum(total_amount) as total FROM transactions WHERE DATE(created_at) = ?");
$stmt->execute([$today]);
$row = $stmt->fetch();

echo "<h3>Today's Transactions ($today)</h3>";
echo "Count: " . $row['cnt'] . "<br>";
echo "Total Amount: RM " . number_format($row['total'], 2) . "<br>";

// Check Daily Sales Log
$log = $pdo->query("SELECT * FROM daily_sales_log WHERE date = '$today'")->fetch();
if ($log) {
    echo "<h3>Daily Sales Log (LOCKED)</h3>";
    echo "ID: " . $log['id'] . "<br>";
    echo "Total Sales: " . $log['total_sales'] . "<br>";
} else {
    echo "<h3>Daily Sales Log</h3>";
    echo "NOT FOUND (Shop is Open)<br>";
}

echo "<hr><a href='daily_closing/index.php'>Go to Dashboard</a>";
?>
