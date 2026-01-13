<?php
include '../includes/db.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
  $id = $_POST['item_id'];
  $name = $_POST['item_name'];
  $category = $_POST['category'];
  $quantity = $_POST['quantity'];
  $unit_price = $_POST['unit_price'];
  $stock_threshold = $_POST['stock_threshold'];
  $supplier_id = $_POST['supplier_id'];

  $stmt = $conn->prepare("UPDATE tblinventory SET ITEM_NAME = ?, CATEGORY = ?, QUANTITY = ?, UNIT_PRICE = ?, STOCK_THRESHOLD = ?, SUPPLIER_ID = ? WHERE ITEM_ID = ?");
  $stmt->execute([$name, $category, $quantity, $unit_price, $stock_threshold, $supplier_id, $id]);

  echo json_encode(["message" => "Item updated successfully!"]);
}
?>
