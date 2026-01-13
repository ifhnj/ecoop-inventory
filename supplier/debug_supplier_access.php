<?php
require_once __DIR__ . '/../includes/header.php';

// Force show errors
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

echo "<h1>Debug Supplier Access</h1>";

// 1. Check Session
if (!isset($_SESSION['user_id'])) {
    die("❌ Not logged in.");
}
echo "User ID: " . $_SESSION['user_id'] . "<br>";
echo "Username: " . $_SESSION['username'] . "<br>";
echo "Role: " . $_SESSION['role'] . "<br>";

// 2. Check Linked Supplier
$stmt = $pdo->prepare("SELECT * FROM suppliers WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$supplier = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$supplier) {
    echo "<h3>❌ No Supplier Linked to this Account!</h3>";
    echo "This user cannot view orders because they are not recognized as a supplier in the `suppliers` table.<br>";
} else {
    echo "<h3>✅ Linked Supplier Profile</h3>";
    echo "Supplier ID: <strong>" . $supplier['id'] . "</strong><br>";
    echo "Name: " . $supplier['name'] . "<br>";

    // 3. List Available Orders
    echo "<h3>Orders Assigned to Supplier ID " . $supplier['id'] . "</h3>";
    $orders = $pdo->prepare("SELECT id, reference_no, total_amount, status, created_at FROM transactions WHERE supplier_id = ? ORDER BY id DESC LIMIT 10");
    $orders->execute([$supplier['id']]);
    $list = $orders->fetchAll(PDO::FETCH_ASSOC);

    if (empty($list)) {
        echo "No orders found for this supplier.";
    } else {
        echo "<table border='1' cellspacing='0' cellpadding='5'>";
        echo "<tr><th>ID</th><th>Ref</th><th>Total</th><th>Status</th><th>Action</th></tr>";
        foreach ($list as $o) {
            echo "<tr>";
            echo "<td>{$o['id']}</td>";
            echo "<td>{$o['reference_no']}</td>";
            echo "<td>{$o['total_amount']}</td>";
            echo "<td>{$o['status']}</td>";
            echo "<td><a href='view_order.php?ref={$o['reference_no']}'>Try Link</a></td>";
            echo "</tr>";
        }
        echo "</table>";
    }
}
?>
