<?php
$start = microtime(true);
require_once 'config/database.php';
$conn_time = microtime(true) - $start;

$q_start = microtime(true);
$pdo->query("SELECT 1");
$q_time = microtime(true) - $q_start;

echo "Connection Time: " . number_format($conn_time, 4) . "s<br>";
echo "Query Time: " . number_format($q_time, 4) . "s<br>";
echo "Total: " . number_format($conn_time + $q_time, 4) . "s";
?>
