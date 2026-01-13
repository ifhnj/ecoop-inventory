<?php
include '../includes/db.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
  $id = $_POST['item_id'];

  $stmt = $conn->prepare("DELETE FROM tblinventory WHERE ITEM_ID = ?");
  $stmt->execute([$id]);

  echo json_encode(["message" => "Item deleted successfully!"]);
}
?>
