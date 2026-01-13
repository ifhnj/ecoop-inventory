<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include '../includes/auth_supplier.php';
include '../includes/db.php';

// Get supplier ID
$supplierID = $_SESSION['user_id'];

// Update status to 'viewed' when supplier opens dashboard
$conn->query("UPDATE tblnotification SET STATUS = 'viewed' WHERE SUPPLIER_ID = '$supplierID' AND STATUS = 'unread'");

// Fetch notifications
$stmt = $conn->prepare("SELECT * FROM tblnotification WHERE SUPPLIER_ID = ? ORDER BY NOTIF_DATE DESC");
$stmt->execute([$supplierID]);
$notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Supplier Dashboard - E-COOP</title>
  <link rel="stylesheet" href="../assets/css/dashboard.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link href="https://fonts.googleapis.com/css2?family=Segoe+UI&display=swap" rel="stylesheet">
</head>
<body>

<!-- Toggle Button -->
<div class="toggle-btn" onclick="toggleSidebar()">
  <i class="fas fa-bars"></i>
</div>

<!-- Sidebar -->
<div class="sidebar" id="sidebar">
  <h2>E-COOP</h2>
  <ul>
    <li class="active"><a href="supplier_dashboard.php"><i class="fas fa-chart-line"></i> Dashboard</a></li>
    <li><a href="../supplier/view_notifications.php" class="active"><i class="fas fa-bell"></i> Notifications</a></li>
  </ul>
  </ul>
</div>

<!-- Main Content -->
<div class="main">
  <div class="header">
    <h1>Welcome, <?= htmlspecialchars($_SESSION['full_name'] ?? 'Supplier') ?></h1>
    <a href="../auth/logout.php" class="btn-logout">Logout</a>
  </div>

  <div class="container">
    <div class="card">
      <h3>📩 Recent Notifications</h3>
      <table class="low-stock-table">
        <thead>
          <tr>
            <th>Message</th>
            <th>Status</th>
            <th>Date</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($notifications): ?>
            <?php foreach ($notifications as $notif): ?>
              <tr>
                <td><?= htmlspecialchars($notif['MESSAGE']) ?></td>
                <td>
                  <?php if ($notif['STATUS'] === 'unread'): ?>
                    <span class="status-badge red">Unread</span>
                  <?php else: ?>
                    <span class="status-badge green">Viewed</span>
                  <?php endif; ?>
                </td>
                <td><?= date('d M Y, h:i A', strtotime($notif['NOTIF_DATE'])) ?></td>
              </tr>
            <?php endforeach; ?>
          <?php else: ?>
            <tr><td colspan="3">No notifications.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<script>
  function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    sidebar.classList.toggle('active');
  }
</script>

</body>
</html>

