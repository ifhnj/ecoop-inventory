<?php
// force_reset_simple.php
require 'config/database.php';

$username = 'pustakar_sup';
$pass = '123456';
$hash = password_hash($pass, PASSWORD_DEFAULT);

$stmt = $pdo->prepare("UPDATE users SET password = ? WHERE username = ?");
$stmt->execute([$hash, $username]);

echo "Reset $username to password: $pass";
?>
