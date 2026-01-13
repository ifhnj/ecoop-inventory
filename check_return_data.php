<?php
require_once 'config/database.php';
$r = $pdo->query("SELECT id, type, status, delivery_status, reference_no FROM transactions WHERE type='return_out' ORDER BY id DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
print_r($r);
?>
