<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include '../includes/auth_admin.php'; // or auth_staff.php if staff
$user_role = $_SESSION['user_role'] ?? 'guest'; // Default to 'guest' if no role exists
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Admin Dashboard - E-COOP</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="stylesheet" href="../assets/css/dashboard.css">
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
    <li><a href="admin_dashboard.php"><i class="fas fa-chart-line"></i> Dashboard</a></li>
    
    <?php if ($user_role == 'admin'): ?>
      <!-- Admin-specific links -->
      <li><a href="../inventory/inventory.php"><i class="fas fa-boxes"></i> Inventory</a></li>
      <li><a href="../supplier/supplier.php"><i class="fas fa-users"></i> Suppliers</a></li>
      <li><a href="../transaction/transaction.php"><i class="fas fa-receipt"></i> Transactions</a></li>
      <li><a href="../reports/report.php"><i class="fas fa-flag"></i> Reports</a></li>
    <?php elseif ($user_role == 'staff'): ?>
      <!-- Staff-specific links -->
      <li><a href="../inventory/inventory.php"><i class="fas fa-boxes"></i> Inventory</a></li>
      <li><a href="../transaction/transaction.php"><i class="fas fa-receipt"></i> Transactions</a></li>
    <?php endif; ?>

  </ul>
</div>

<!-- Main Content -->
<div class="main">
  <div class="header">
    <h1>Admin Dashboard</h1>
    <a href="../auth/logout.php" class="btn-logout">Logout</a>
  </div>

  <div class="container">
    <!-- Charts & Summary Panels -->
    <div class="card"><h3>📊 Monthly Sales Summary</h3><canvas id="salesChart"></canvas></div>
    <div class="card"><h3>📦 Category Distribution</h3><canvas id="categoryChart"></canvas></div>
    <div class="card"><h3>🔥 Top 5 Selling Products</h3><canvas id="topProductsChart"></canvas></div>
    <div class="card"><h3>🏢 Supplier Stock Count</h3><canvas id="supplierChart"></canvas></div>

    <div class="card">
      <h3>⚠️ Low Stock Summary</h3>
      <table class="low-stock-table">
        <thead>
          <tr><th>Item</th><th>Quantity</th><th>Threshold</th><th>Status</th></tr>
        </thead>
        <tbody id="lowStockBody"></tbody>
      </table>
    </div>
  </div>
</div>

<script src="../assets/js/dashboard.js" defer></script>
<script>
  function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    sidebar.classList.toggle('active');
  }
</script>
</body>
</html>
