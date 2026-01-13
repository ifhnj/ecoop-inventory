<?php
include '../db_connect.php';
session_start();

// Fetch items
$itemQuery = "SELECT ITEM_ID, ITEM_NAME FROM tblInventory";
$itemResult = $conn->query($itemQuery);

// Fetch suppliers
$supplierQuery = "SELECT SUPPLIER_ID, COMPANY_NAME FROM tblSupplier";
$supplierResult = $conn->query($supplierQuery);

// Fetch sent notification history
$notifHistory = $conn->query("
  SELECT n.NOTIFICATION_ID, n.ITEM_NAME, s.COMPANY_NAME, n.DATE_SENT, n.STATUS
  FROM tblNotification n
  JOIN tblSupplier s ON n.SUPPLIER_ID = s.SUPPLIER_ID
  ORDER BY n.DATE_SENT DESC
");
?>

<!DOCTYPE html>
<html>
<head>
  <title>Notify Supplier</title>
  <link rel="stylesheet" href="../styles.css">
  <style>
    body { font-family: Arial, sans-serif; background-color: #f0f2f5; padding: 30px; }
    form, table { background: #fff; padding: 20px; border-radius: 10px; box-shadow: 0 0 10px rgba(0,0,0,0.1); }
    select, textarea, button { width: 100%; padding: 10px; margin-top: 10px; }
    button { background-color: #4CAF50; color: white; border: none; cursor: pointer; }
    table { margin-top: 40px; width: 100%; border-collapse: collapse; }
    th, td { padding: 10px; border-bottom: 1px solid #ccc; text-align: center; }
    th { background-color: #4CAF50; color: white; }
    h2, h3 { text-align: center; }
  </style>
</head>
<body>

<h2>📨 Notify Supplier</h2>

<form action="process_notify.php" method="POST">
  <label for="item">Select Item:</label>
  <select name="item_id" required>
    <option value="">-- Choose Item --</option>
    <?php while ($item = $itemResult->fetch_assoc()): ?>
      <option value="<?= $item['ITEM_ID'] ?>"><?= $item['ITEM_NAME'] ?></option>
    <?php endwhile; ?>
  </select>

  <label for="supplier">Select Supplier:</label>
  <select name="supplier_id" required>
    <option value="">-- Choose Supplier --</option>
    <?php while ($sup = $supplierResult->fetch_assoc()): ?>
      <option value="<?= $sup['SUPPLIER_ID'] ?>"><?= $sup['COMPANY_NAME'] ?></option>
    <?php endwhile; ?>
  </select>

  <label for="message">Message:</label>
  <textarea name="message" rows="5" placeholder="Enter your message..." required></textarea>

  <button type="submit">Send Notification</button>
</form>

<!-- 📝 Notification History Table -->
<h3>📋 Sent Notification History</h3>
<table>
  <tr>
    <th>ID</th>
    <th>Item</th>
    <th>Supplier</th>
    <th>Date Sent</th>
    <th>Status</th>
  </tr>
  <?php if ($notifHistory->num_rows > 0): ?>
    <?php while ($row = $notifHistory->fetch_assoc()): ?>
      <tr>
        <td><?= $row['NOTIFICATION_ID'] ?></td>
        <td><?= $row['ITEM_NAME'] ?></td>
        <td><?= $row['COMPANY_NAME'] ?></td>
        <td><?= date('d M Y, h:i A', strtotime($row['DATE_SENT'])) ?></td>
        <td>
          <?php if ($row['STATUS'] == 'unread'): ?>
            <span style="color:red;">Unread</span>
          <?php else: ?>
            <span style="color:green;">Viewed</span>
          <?php endif; ?>
        </td>
      </tr>
    <?php endwhile; ?>
  <?php else: ?>
    <tr><td colspan="5">No notifications sent yet.</td></tr>
  <?php endif; ?>
</table>

</body>
</html>
