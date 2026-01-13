<?php
include '../includes/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $company = $_POST['company_name'];
  $contact = $_POST['contact_name'];
  $phone = $_POST['phone_number'];
  $email = $_POST['email'];

  $stmt = $conn->prepare("INSERT INTO tblsupplier (company_name, contact_name, phone_number, email)
                          VALUES (?, ?, ?, ?)");
  $stmt->execute([$company, $contact, $phone, $email]);

  header("Location: supplier.php");
  exit;
}
