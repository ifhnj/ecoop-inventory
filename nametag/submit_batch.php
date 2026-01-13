<?php
// nametag/submit_batch.php
require_once __DIR__ . '/../includes/header.php';
requireRole(['admin', 'staff']);

// Check count
$count = $pdo->query("SELECT COUNT(*) FROM nametag_orders WHERE status = 'pending'")->fetchColumn();

if ($count < 10) {
    echo "<script>alert('Error: Minimum 10 orders required.'); window.location='index.php';</script>";
    exit;
}

// Prepare notification message
$orders = $pdo->query("SELECT * FROM nametag_orders WHERE status = 'pending' ORDER BY form_level, student_name")->fetchAll(PDO::FETCH_ASSOC);

$message = "TEMPAHAN NAMETAG BARU (Total: $count)\n\n";
foreach ($orders as $o) {
    $message .= "- {$o['student_name']} ({$o['student_class']})\n";
}
$message .= "\nSila proses tempahan ini segera. Terima kasih.";

// Encode for URL
$encoded_msg = urlencode($message);

// Find Nametag Supplier User ID (Any supplier with 'Tanda Nama')
$sup_user_id = $pdo->query("SELECT id FROM users WHERE full_name LIKE '%Tanda Nama%' LIMIT 1")->fetchColumn();
$sup_param = $sup_user_id ? "&supplier_id=$sup_user_id" : "";

echo "<script>window.location='../admin/notify_supplier.php?msg=$encoded_msg$sup_param&context=nametag';</script>";
?>
