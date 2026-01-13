<?php
session_start();
include '../includes/db.php';

try {
    // Assume you get these from $_POST
    $sale_date = $_POST['sale_date'];
    $item_ids = $_POST['item_id'];      // array
    $unit_prices = $_POST['unit_price']; // array
    $quantities = $_POST['quantity'];   // array

    if (empty($sale_date) || empty($item_ids)) {
        throw new Exception("Sale date and items are required.");
    }

    // Begin transaction
    $conn->beginTransaction();

    // Insert into sales master table (adjust table/column names accordingly)
    $stmtSale = $conn->prepare("INSERT INTO tblsales (sale_date) VALUES (?)");
    $stmtSale->execute([$sale_date]);
    $sale_id = $conn->lastInsertId();

    // Insert each item into sale items table
    $stmtItem = $conn->prepare("INSERT INTO tblsale_items (sale_id, item_id, unit_price, quantity) VALUES (?, ?, ?, ?)");
    for ($i = 0; $i < count($item_ids); $i++) {
        $item_id = $item_ids[$i];
        $unit_price = $unit_prices[$i];
        $quantity = $quantities[$i];

        // Basic validation
        if (!$item_id || !$unit_price || !$quantity) {
            throw new Exception("Invalid item data at row " . ($i + 1));
        }

        $stmtItem->execute([$sale_id, $item_id, $unit_price, $quantity]);
    }

    // Commit transaction
    $conn->commit();

    // Set session success and last sale id for receipt
    $_SESSION['success'] = "Sale recorded successfully!";
    $_SESSION['last_sale_id'] = $sale_id;

    // Redirect back to transaction.php
    header("Location: transaction.php");
    exit;

} catch (Exception $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    $_SESSION['error'] = "Error saving sale: " . $e->getMessage();
    header("Location: transaction.php");
    exit;
}
