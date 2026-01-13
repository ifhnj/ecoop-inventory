<?php
include '../db_connect.php';
session_start();

$item_id = $_POST['item_id'];

// Get item and supplier info
$item_sql = "SELECT i.ITEM_NAME, s.SUPPLIER_ID FROM tblInventory i 
  JOIN tblSupplier s ON s.SUPPLIER_ID = i.SUPPLIER_ID 
  WHERE i.ITEM_ID = $item_id";
$item_result = $conn->query($item_sql);
$item = $item_result->fetch_assoc();

// Create a notification
$message = "Please restock the item: " . $item['ITEM_NAME'];
$date = date("Y-m-d H:i:s");

$conn->query("INSERT INTO tblNotification (ITEM_NAME, SUPPLIER_ID, MESSAGE, DATE_SENT, STATUS) 
  VALUES ('{$item['ITEM_NAME']}', {$item['SUPPLIER_ID']}, '$message', '$date', 'unread')");

header("Location: low_stock_alert.php");
?>
