<?php
include '../includes/db.php';

$id = $_GET['id'] ?? 0;

$stmt = $conn->prepare("DELETE FROM tblsupplier WHERE supplier_id = ?");
$stmt->execute([$id]);

header("Location: supplier.php");
exit;
