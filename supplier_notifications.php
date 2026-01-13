<?php
session_start();
include '../includes/db.php';

// Check if supplier is logged in
if (!isset($_SESSION['supplier_id'])) {
  header('Location: ../login.php');
  exit();
}

$supplierID = $_SESSION['supplier_id'];

// 🔄 Mark unread notifications as viewed (optional)
// Uncomment below line if you want auto-marking on page visit
// $conn->query("UPDATE tblNotification SET STATUS = 'viewed' WHERE SUPPLIER_ID = '$supplierID' AND STATUS = 'unread'");

// ✅ Handle filter selection
$filter = $_GET['filter'] ?? 'all';
$whereClause = "WHERE N.SUPPLIER_ID = ?";
if ($filter === 'unread') {
  $whereClause .= " AND N.STATUS = 'unread'";
} elseif ($filter === 'viewed') {
  $whereClause .= " AND N.STATUS = 'viewed'";
}

// 🔎 Get notifications based on filter
$stmt = $conn->prepare("SELECT N.MESSAGE, N.SENT_DATE, N.STATUS, I.ITEM_NAME 
                        FROM tblNotification N 
                        JOIN tblInventory I ON N.ITEM_ID = I.ITEM_ID 
                        $whereClause
                        ORDER BY N.SENT_DATE DESC");
$stmt->execute([$supplierID]);
$notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html>
<head>
  <title>Supplier Notifications</title>
  <link rel="stylesheet" href="../assets/css/style.css">
  <style>
    .filter-btn {
      padding: 6px 12px;
      margin-right: 5px;
      border: 1px solid #ccc;
      background-color: #f4f4f4;
      cursor: pointer;
    }
    .filter-btn.active {
      background-color: #d1fae5;
      font-weight: bold;
    }
  </style>
</head>
<body>
  <div class="container mx-auto p-6">
    <h2 class="text-2xl font-bold mb-4">📢 Stock Notifications</h2>

    <!-- 🔽 Filter Buttons -->
    <div class="mb-4">
      <a href="?filter=all" class="filter-btn <?= $filter == 'all' ? 'active' : '' ?>">All</a>
      <a href="?filter=unread" class="filter-btn <?= $filter == 'unread' ? 'active' : '' ?>">Unread</a>
      <a href="?filter=viewed" class="filter-btn <?= $filter == 'viewed' ? 'active' : '' ?>">Viewed</a>
    </div>

    <?php if (count($notifications) > 0): ?>
      <table class="table-auto w-full border border-gray-300">
        <thead>
          <tr class="bg-gray-100">
            <th class="px-4 py-2 border">Item</th>
            <th class="px-4 py-2 border">Message</th>
            <th class="px-4 py-2 border">Date</th>
            <th class="px-4 py-2 border">Status</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($notifications as $note): ?>
            <tr>
              <td class="border px-4 py-2"><?= htmlspecialchars($note['ITEM_NAME']) ?></td>
              <td class="border px-4 py-2"><?= htmlspecialchars($note['MESSAGE']) ?></td>
              <td class="border px-4 py-2"><?= date('d M Y, h:i A', strtotime($note['SENT_DATE'])) ?></td>
              <td class="border px-4 py-2">
                <?= $note['STATUS'] == 'viewed' ? '✔ Viewed' : '📩 Unread' ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php else: ?>
      <p class="text-gray-600">No notifications found for the selected filter.</p>
    <?php endif; ?>
  </div>
</body>
</html>
