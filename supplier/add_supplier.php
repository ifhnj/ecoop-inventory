<?php
include '../includes/db.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
  $company_name = trim($_POST['company_name'] ?? '');
  $phone = trim($_POST['phone'] ?? '');
  $address = trim($_POST['address'] ?? '');
  $email = trim($_POST['email'] ?? '');
  $contact_name = trim($_POST['contact_name'] ?? '');
  $product_type = trim($_POST['product_type'] ?? '');

  if (!$company_name || !$phone || !$address || !$email || !$contact_name || !$product_type) {
    echo json_encode(['success' => false, 'message' => 'All fields are required']);
    exit;
  }

  try {
    $stmt = $conn->prepare("INSERT INTO tblsupplier (company_name, phone, address, email, contact_name, product_type) VALUES (?, ?, ?, ?, ?, ?)");
    $success = $stmt->execute([$company_name, $phone, $address, $email, $contact_name, $product_type]);

    if ($success) {
      echo json_encode(['success' => true, 'message' => 'Supplier added successfully']);
    } else {
      echo json_encode(['success' => false, 'message' => 'Failed to add supplier']);
    }
  } catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
  }
} else {
  echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
