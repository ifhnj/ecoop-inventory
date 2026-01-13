<?php
include '../includes/db.php';

$itemId = $_GET['item_id'] ?? '';
if ($itemId) {
    $stmt = $conn->prepare("SELECT unit_price FROM tblinventory WHERE item_id = ?");
    $stmt->execute([$itemId]);
    $data = $stmt->fetch(PDO::FETCH_ASSOC);
    echo json_encode($data);
}
?>
