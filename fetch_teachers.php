<?php
require_once 'config/database.php';
$stmt = $pdo->query("SELECT name, room_name FROM teachers");
$teachers = $stmt->fetchAll(PDO::FETCH_ASSOC);
echo "<pre>";
print_r($teachers);
echo "</pre>";
?>
