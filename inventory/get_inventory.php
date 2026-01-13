<?php
// get_inventory.php
include '../includes/db.php';

$stmt = $conn->prepare("SELECT i.*, s.COMPANY_NAME FROM tblinventory i LEFT JOIN tblsupplier s ON i.SUPPLIER_ID = s.SUPPLIER_ID ORDER BY i.ITEM_NAME ASC");
$stmt->execute();
$data = $stmt->fetchAll(PDO::FETCH_ASSOC);
echo json_encode($data);
?>