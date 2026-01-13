<?php
include '../includes/db.php';

$stmt = $conn->prepare("DELETE FROM tblsupplier WHERE supplier_id=?");
$stmt->execute([$_POST['supplier_id']]);

echo json_encode(['status' => 'deleted']);
?>