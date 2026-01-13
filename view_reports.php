<?php
session_start();
include('config.php');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit();
}

// Fetch sales report
$sales_query = "SELECT s.sale_id, i.item_name, s.quantity_sold, s.sale_date, u.full_name 
                FROM tblsale s
                JOIN tblinventory i ON s.item_id = i.item_id
                JOIN tbluser u ON s.recorded_by = u.user_id
                ORDER BY s.sale_date DESC";
$sales_result = mysqli_query($conn, $sales_query);

// Fetch inventory report
$inventory_query = "SELECT * FROM tblinventory ORDER BY item_name ASC";
$inventory_result = mysqli_query($conn, $inventory_query);
?>

<!DOCTYPE html>
<html>
<head>
    <title>View Reports - E-COOP</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
<?php include 'navbar.php'; ?>
<div class="container">
    <h2>📄 View Reports</h2>

    <div class="report-section">
        <h3>🧾 Sales Report</h3>
        <table>
            <thead>
                <tr>
                    <th>Sale ID</th>
                    <th>Item Name</th>
                    <th>Quantity Sold</th>
                    <th>Date</th>
                    <th>Recorded By</th>
                </tr>
            </thead>
            <tbody>
                <?php while($row = mysqli_fetch_assoc($sales_result)): ?>
                <tr>
                    <td><?= $row['sale_id'] ?></td>
                    <td><?= $row['item_name'] ?></td>
                    <td><?= $row['quantity_sold'] ?></td>
                    <td><?= $row['sale_date'] ?></td>
                    <td><?= $row['full_name'] ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>

    <div class="report-section">
        <h3>📦 Inventory Status</h3>
        <table>
            <thead>
                <tr>
                    <th>Item ID</th>
                    <th>Item Name</th>
                    <th>Category</th>
                    <th>Unit Price</th>
                    <th>Quantity</th>
                    <th>Threshold</th>
                </tr>
            </thead>
            <tbody>
                <?php while($row = mysqli_fetch_assoc($inventory_result)): ?>
                <tr>
                    <td><?= $row['item_id'] ?></td>
                    <td><?= $row['item_name'] ?></td>
                    <td><?= $row['category'] ?></td>
                    <td>RM<?= number_format($row['unit_price'], 2) ?></td>
                    <td><?= $row['quantity'] ?></td>
                    <td><?= $row['stock_threshold'] ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>
</body>
</html>
