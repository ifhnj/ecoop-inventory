<?php
// photostat/mark_paid.php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin();

if (isset($_GET['id'])) {
    $id = $_GET['id'];
    $stmt = $pdo->prepare("UPDATE photostat_debts SET is_paid = 1, paid_at = NOW() WHERE id = ?");
    $stmt->execute([$id]);
}

$return = $_GET['return'] ?? 'index';
$room = $_GET['room'] ?? '';

if ($return == 'room') {
    redirect("view_room.php?room=" . urlencode($room));
} else {
    redirect("index.php");
}
?>
