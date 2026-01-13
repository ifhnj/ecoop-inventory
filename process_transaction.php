<?php
session_start();
include '../includes/db.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $item_id = intval($_POST['item_id']);
    $quantity_sold = intval($_POST['quantity']);
    $user_id = $_SESSION['user_id'] ?? 0;

    // Get current quantity and price
    $stmt = $conn->prepare("SELECT quantity, unit_price FROM tblinventory WHERE item_id = ?");
    $stmt->execute([$item_id]);
    $item = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$item || $item['quantity'] < $quantity_sold) {
        $_SESSION['error'] = "Not enough stock available.";
        header("Location: record_transaction.php");
        exit;
    }

    // Reduce quantity
    $new_qty = $item['quantity'] - $quantity_sold;
    $stmt = $conn->prepare("UPDATE tblinventory SET quantity = ? WHERE item_id = ?");
    $stmt->execute([$new_qty, $item_id]);

    // Insert sale and get ID
    $stmt = $conn->prepare("INSERT INTO tblsale (item_id, quantity_sold, sale_date, recorded_by) VALUES (?, ?, NOW(), ?)");
    $stmt->execute([$item_id, $quantity_sold, $user_id]);
    $sale_id = $conn->lastInsertId();

    // ✅ Step: Fetch transaction details
    $query = $conn->prepare("
        SELECT s.quantity_sold, s.sale_date, i.item_name, i.unit_price, u.full_name, u.username
        FROM tblsale s
        JOIN tblinventory i ON s.item_id = i.item_id
        JOIN tbluser u ON s.recorded_by = u.user_id
        WHERE s.sale_id = ?
    ");
    $query->execute([$sale_id]);
    $data = $query->fetch(PDO::FETCH_ASSOC);

    $total = $data['unit_price'] * $data['quantity_sold'];

    // ✅ Step: Send Email Receipt (Basic)
    $to = "yourcoop@gmail.com"; // 🔁 Change this to your actual email
    $subject = "E-COOP Sale Receipt #$sale_id";
    $message = "
Sale Receipt - E-COOP Inventory System

Transaction ID: $sale_id
Date: " . date("d M Y, h:i A", strtotime($data['sale_date'])) . "
Recorded By: " . $data['full_name'] . " (" . $data['username'] . ")

Item: " . $data['item_name'] . "
Unit Price: RM " . number_format($data['unit_price'], 2) . "
Quantity: " . $data['quantity_sold'] . "
Total: RM " . number_format($total, 2) . "

Thank you for using the E-COOP System.
";
    $headers = "From: ecoop-system@school.com";

    // ✅ Send email
    mail($to, $subject, $message, $headers);

    // ✅ Redirect to receipt page
    header("Location: receipt.php?sale_id=" . $sale_id);
    exit;
} else {
    header("Location: record_transaction.php");
    exit;
}
