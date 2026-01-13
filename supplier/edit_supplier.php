<?php
include '../includes/db.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
  $id = $_POST['supplier_id'] ?? '';
  $name = $_POST['company_name'] ?? '';
  $phone = $_POST['phone'] ?? '';
  $address = $_POST['address'] ?? '';
  $email = $_POST['email'] ?? '';
  $contact = $_POST['contact_name'] ?? '';
  $product = $_POST['product_type'] ?? '';

  if (!$id || !$name || !$phone || !$address || !$email || !$contact || !$product) {
    echo json_encode(['success' => false, 'message' => 'All fields are required']);
    exit;
  }

  try {
    $stmt = $conn->prepare("UPDATE tblsupplier 
      SET company_name=?, phone=?, address=?, email=?, contact_name=?, product_type=? 
      WHERE supplier_id=?");

    $success = $stmt->execute([$name, $phone, $address, $email, $contact, $product, $id]);

    if ($success) {
      echo json_encode(['success' => true, 'message' => 'Supplier updated successfully']);
    } else {
      echo json_encode(['success' => false, 'message' => 'Failed to update supplier']);
    }
  } catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
  }
} else {
  echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
