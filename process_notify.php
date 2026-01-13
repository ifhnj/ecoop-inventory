<?php
include '../db_connect.php';
session_start();

$item_id = $_POST['item_id'];
$supplier_id = $_POST['supplier_id'];
$message = $conn->real_escape_string($_POST['message']);
$date_sent = date("Y-m-d H:i:s");

// Get item name
$itemQuery = $conn->query("SELECT ITEM_NAME FROM tblInventory WHERE ITEM_ID = $item_id");
$item = $itemQuery->fetch_assoc();

// Insert notification
$insert = "INSERT INTO tblNotification (ITEM_NAME, SUPPLIER_ID, MESSAGE, DATE_SENT, STATUS)
           VALUES ('{$item['ITEM_NAME']}', $supplier_id, '$message', '$date_sent', 'unread')";
$conn->query($insert);

echo "<script>alert('Notification sent successfully!'); window.location.href='notify_form.php';</script>";
?>
