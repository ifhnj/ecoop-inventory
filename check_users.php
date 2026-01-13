<?php
require_once __DIR__ . '/config/database.php';
$users = $pdo->query("SELECT id, username, role FROM users")->fetchAll(PDO::FETCH_ASSOC);
print_r($users);
?>
