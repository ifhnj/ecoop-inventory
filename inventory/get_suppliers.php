<?php
include '../includes/db.php';

$stmt = $conn->prepare("SELECT supplier_id, company_name FROM tblsupplier ORDER BY company_name ASC");
$stmt->execute();
$suppliers = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode($suppliers);
?>
