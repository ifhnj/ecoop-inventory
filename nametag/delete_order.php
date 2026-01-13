<?php
// nametag/delete_order.php
require_once __DIR__ . '/../includes/header.php';
requireRole(['admin', 'staff']);

if (isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    
    // Check if exists
    $stmt = $pdo->prepare("SELECT id FROM nametag_orders WHERE id = ?");
    $stmt->execute([$id]);
    
    if ($stmt->fetch()) {
        $pdo->prepare("DELETE FROM nametag_orders WHERE id = ?")->execute([$id]);
        echo "<script>alert('Order deleted successfully.'); window.location='index.php';</script>";
    } else {
        echo "<script>alert('Order not found.'); window.location='index.php';</script>";
    }
} else {
    redirect('index.php');
}
?>
