<?php
require_once __DIR__ . '/config/database.php';
$stmt = $pdo->query("SHOW COLUMNS FROM transactions LIKE 'type'");
print_r($stmt->fetch(PDO::FETCH_ASSOC));
?>
