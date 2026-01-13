<?php
include 'includes/db.php';
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['notification_id'])) {
    $id = intval($_POST['notification_id']);
    $sql = "UPDATE tbl_notification SET status = 'viewed' WHERE notification_id = $id";
    $conn->query($sql);
}

header("Location: view_notifications.php");
exit();
