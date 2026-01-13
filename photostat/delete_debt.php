<?php
// photostat/delete_debt.php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

requireAdmin();

if (isset($_GET['id'])) {
    $stmt = $pdo->prepare("DELETE FROM photostat_debts WHERE id = ?");
    $stmt->execute([$_GET['id']]);
}

$room = $_GET['room'] ?? '';
redirect("view_room.php?room=" . urlencode($room));
?>
