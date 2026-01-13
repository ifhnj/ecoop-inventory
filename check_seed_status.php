<?php
require_once 'config/database.php';
try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM notifications");
    $count = $stmt->fetchColumn();
    
    $stmt2 = $pdo->query("SELECT COUNT(*) FROM transactions WHERE type='in' AND delivery_status='pending'");
    $count2 = $stmt2->fetchColumn();

    $res = "NOTIFS: $count | PENDING_TRANS: $count2";
    file_put_contents('seed_status.txt', $res);
    echo $res;
} catch (Exception $e) {
    file_put_contents('seed_status.txt', "ERROR: " . $e->getMessage());
}
?>
