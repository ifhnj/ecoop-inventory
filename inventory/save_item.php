<?php
// save_item.php
include '../includes/db.php';
session_start();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $item_id = $_POST['item_id'] ?? null;
    $item_name = $_POST['item_name'];
    $category = $_POST['category'];
    $unit_price = $_POST['unit_price'];
    $quantity = $_POST['quantity'];
    $stock_threshold = $_POST['stock_threshold'];

    if ($item_id) {
        // Update existing item
        $stmt = $conn->prepare("UPDATE tblinventory SET ITEM_NAME=?, CATEGORY=?, UNIT_PRICE=?, QUANTITY=?, STOCK_THRESHOLD=? WHERE ITEM_ID=?");
        $stmt->execute([$item_name, $category, $unit_price, $quantity, $stock_threshold, $item_id]);
    } else {
        // Insert new item
        $stmt = $conn->prepare("INSERT INTO tblinventory (ITEM_NAME, CATEGORY, UNIT_PRICE, QUANTITY, STOCK_THRESHOLD) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$item_name, $category, $unit_price, $quantity, $stock_threshold]);
    }

    header('Location: inventory.php');
    exit;
} else {
    echo "Invalid request.";
}
