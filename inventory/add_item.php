<?php
include '../includes/db.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
  $name = $_POST['item_name'] ?? '';
  $category = $_POST['category'] ?? '';
  $quantity = $_POST['quantity'] ?? 0;
  $unit_price = $_POST['unit_price'] ?? 0;
  $stock_threshold = $_POST['stock_threshold'] ?? 0;
  $supplier_id = $_POST['supplier_id'] ?? null;

  $stmt = $conn->prepare("INSERT INTO tblinventory (ITEM_NAME, CATEGORY, QUANTITY, UNIT_PRICE, STOCK_THRESHOLD, SUPPLIER_ID) VALUES (?, ?, ?, ?, ?, ?)");
  $stmt->execute([$name, $category, $quantity, $unit_price, $stock_threshold, $supplier_id]);

  echo json_encode(["message" => "Item added successfully!"]);
}
?>
