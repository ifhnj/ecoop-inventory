<?php
include '../includes/db.php';

// Select items with stock > 0
$stmt = $conn->prepare("SELECT ITEM_ID, ITEM_NAME, UNIT_PRICE, QUANTITY FROM tblinventory WHERE QUANTITY > 0 ORDER BY ITEM_NAME ASC");
$stmt->execute();
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

header('Content-Type: application/json');
echo json_encode($items);
