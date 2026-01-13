<?php
include '../db_connect.php';
session_start();

// Fetch low stock items
$sql = "SELECT * FROM tblInventory WHERE QUANTITY <= STOCK_THRESHOLD";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html>
<head>
  <title>Low Stock Alerts</title>
  <link rel="stylesheet" href="../styles.css">
  <style>
    .low-stock { background-color: #ffe6e6; color: #b30000; font-weight: bold; }
    .alert-label { background: #b30000; color: white; padding: 3px 8px; border-radius: 5px; font-size: 12px; }
    .notify-btn { padding: 5px 10px; background-color: #f4b400; border: none; color: black; cursor: pointer; border-radius: 5px; }
  </style>
</head>
<body>

<h2>📦 Low Stock Alert Monitor</h2>

<?php if ($result->num_rows > 0): ?>
  <table>
    <thead>
      <tr>
        <th>Item ID</th>
        <th>Item Name</th>
        <th>Quantity</th>
        <th>Threshold</th>
        <th>Status</th>
        <th>Action</th>
      </tr>
    </thead>
    <tbody>
    <?php while ($row = $result->fetch_assoc()): ?>
      <tr class="low-stock">
        <td><?= $row['ITEM_ID'] ?></td>
        <td><?= $row['ITEM_NAME'] ?></td>
        <td><?= $row['QUANTITY'] ?></td>
        <td><?= $row['STOCK_THRESHOLD'] ?></td>
        <td><span class="alert-label">Low Stock</span></td>
        <td>
          <form action="notify_supplier.php" method="POST">
            <input type="hidden" name="item_id" value="<?= $row['ITEM_ID'] ?>">
            <button class="notify-btn" type="submit">Notify Supplier</button>
          </form>
        </td>
      </tr>
    <?php endwhile; ?>
    </tbody>
  </table>
<?php else: ?>
  <p style="color: green;">✅ No low stock items at the moment.</p>
<?php endif; ?>

</body>
</html>
