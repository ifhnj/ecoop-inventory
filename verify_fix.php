<?php
require_once 'config/database.php';
$count = $pdo->query("SELECT COUNT(*) FROM transactions WHERE total_amount = 0 AND type='in'")->fetchColumn();
echo "Remaining Zero Amounts: $count";
?>
