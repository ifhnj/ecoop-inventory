<?php
require_once 'config/database.php';
$rows = $pdo->query("SELECT id, type, status, delivery_status FROM transactions ORDER BY id DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
file_put_contents('debug_output.txt', print_r($rows, true));
?>
