<?php
require_once 'config/database.php';

$count = $pdo->query("SELECT COUNT(*) FROM teachers")->fetchColumn();
echo "Total Teachers: " . $count . "\n";

$rooms = $pdo->query("SELECT DISTINCT room_name FROM teachers")->fetchAll(PDO::FETCH_COLUMN);
echo "Rooms used: " . implode(", ", $rooms) . "\n";
?>
