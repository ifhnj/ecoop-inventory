<?php
session_start();
include '../includes/db.php';

// Handle report generation
$reportType = $_POST['report_type'] ?? '';
$startDate = $_POST['start_date'] ?? '';
$endDate = $_POST['end_date'] ?? '';
$reportData = null;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Sales Summary
    if ($reportType == 'sales_summary') {
        $stmt = $conn->prepare("
            SELECT s.sale_date, i.item_name, si.unit_price, si.quantity, (si.unit_price * si.quantity) AS total
            FROM tblsales s
            JOIN tblsale_items si ON s.sale_id = si.sale_id
            JOIN tblinventory i ON si.item_id = i.item_id
            WHERE s.sale_date BETWEEN ? AND ?
            ORDER BY s.sale_date DESC
        ");
        $stmt->execute([$startDate, $endDate]);
        $reportData = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Product Ranking
    if ($reportType === 'product_ranking') {
    $sql = "
        SELECT i.item_name, SUM(si.quantity) AS total_quantity
        FROM tblsale_items si
        JOIN tblinventory i ON si.item_id = i.item_id
        JOIN tblsales s ON si.sale_id = s.sale_id
        WHERE s.sale_date BETWEEN ? AND ?
        GROUP BY si.item_id
        ORDER BY total_quantity DESC
    ";
    $stmt = $conn->prepare($sql);
    $stmt->execute([$startDate, $endDate]);
    $reportData = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

    // Category Ranking (assuming `tblinventory` has category field)
if ($reportType === 'category_ranking') {
    $sql = "
        SELECT i.category, SUM(si.quantity) AS total_quantity
        FROM tblsale_items si
        JOIN tblinventory i ON si.item_id = i.item_id
        JOIN tblsales s ON si.sale_id = s.sale_id
        WHERE s.sale_date BETWEEN ? AND ?
        GROUP BY i.category
        ORDER BY total_quantity DESC
    ";
    $stmt = $conn->prepare($sql);
    $stmt->execute([$startDate, $endDate]);
    $reportData = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Admin Report Generation</title>
  <link rel="stylesheet" href="../assets/css/dashboard.css" />
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="bg-green-50 min-h-screen">

<!-- Sidebar -->
<div class="sidebar">
  <h2>E-COOP</h2>
  <ul>
    <li><a href="../dashboard/admin_dashboard.php"><i class="fas fa-chart-line"></i> Dashboard</a></li>
    <li><a href="../inventory/inventory.php"><i class="fas fa-boxes"></i> Inventory</a></li>
    <li><a href="../supplier/supplier.php"><i class="fas fa-users"></i> Suppliers</a></li>
    <li><a href="../transaction/transaction.php"><i class="fas fa-receipt"></i> Transactions</a></li>
    <li><a href="report.php" class="active"><i class="fas fa-flag"></i> Reports</a></li>
  </ul>
</div>

<!-- Main Content -->
<div class="main">
  <div class="max-w-4xl mx-auto bg-white p-8 rounded-xl shadow-lg">
    <h1 class="text-3xl font-bold text-green-800 mb-6">Generate Report</h1>

    <!-- Report Criteria Form -->
    <form method="POST" action="report.php" class="space-y-6">
      <div>
        <label for="report_type" class="block font-semibold mb-1 text-green-700">Report Type</label>
        <select name="report_type" id="report_type" class="border border-gray-300 rounded px-3 py-2 w-full">
          <option value="">-- Select Report Type --</option>
          <option value="sales_summary" <?= $reportType == 'sales_summary' ? 'selected' : '' ?>>Sales Summary</option>
          <option value="product_ranking" <?= $reportType == 'product_ranking' ? 'selected' : '' ?>>Product Ranking</option>
          <option value="category_ranking" <?= $reportType == 'category_ranking' ? 'selected' : '' ?>>Category Ranking</option>
        </select>
      </div>

      <div class="flex space-x-4">
        <div class="w-full">
          <label for="start_date" class="block font-semibold mb-1 text-green-700">Start Date</label>
          <input type="date" name="start_date" id="start_date" class="border border-gray-300 rounded px-3 py-2 w-full" value="<?= htmlspecialchars($startDate) ?>" />
        </div>
        <div class="w-full">
          <label for="end_date" class="block font-semibold mb-1 text-green-700">End Date</label>
          <input type="date" name="end_date" id="end_date" class="border border-gray-300 rounded px-3 py-2 w-full" value="<?= htmlspecialchars($endDate) ?>" />
        </div>
      </div>

      <button type="submit" class="bg-green-700 hover:bg-green-800 text-white px-5 py-2 rounded font-semibold flex items-center gap-2">
        <i class="fas fa-check-circle"></i> Generate Report
      </button>
    </form>

    <!-- Display Report -->
    <?php if ($reportData): ?>
      <div class="mt-10">
        <h2 class="text-2xl font-bold text-green-800 mb-4">Report Results</h2>

        <!-- Table or Chart Display -->
        <?php if ($reportType == 'sales_summary'): ?>
          <table class="w-full border-collapse border border-gray-300 text-sm">
            <thead class="bg-green-100">
              <tr>
                <th class="border border-gray-300 px-2 py-1">Sale Date</th>
                <th class="border border-gray-300 px-2 py-1">Item</th>
                <th class="border border-gray-300 px-2 py-1">Unit Price (RM)</th>
                <th class="border border-gray-300 px-2 py-1">Quantity</th>
                <th class="border border-gray-300 px-2 py-1">Total (RM)</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($reportData as $row): ?>
                <tr>
                  <td class="border border-gray-300 px-2 py-1"><?= htmlspecialchars($row['sale_date']) ?></td>
                  <td class="border border-gray-300 px-2 py-1"><?= htmlspecialchars($row['item_name']) ?></td>
                  <td class="border border-gray-300 px-2 py-1"><?= number_format($row['unit_price'], 2) ?></td>
                  <td class="border border-gray-300 px-2 py-1"><?= htmlspecialchars($row['quantity']) ?></td>
                  <td class="border border-gray-300 px-2 py-1"><?= number_format($row['total'], 2) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        <?php elseif ($reportType == 'product_ranking' || $reportType == 'category_ranking'): ?>
          <canvas id="chartCanvas"></canvas>
          <script>
            const data = <?= json_encode($reportData) ?>;
            const labels = data.map(item => item.item_name || item.category);
            const values = data.map(item => item.total_quantity);

            const ctx = document.getElementById('chartCanvas').getContext('2d');
            const chart = new Chart(ctx, {
              type: 'bar',
              data: {
                labels: labels,
                datasets: [{
                  label: 'Total Quantity Sold',
                  data: values,
                  backgroundColor: '#52b788',
                }]
              }
            });
          </script>
        <?php endif; ?>
      </div>
    <?php endif; ?>

    <!-- Export Options -->
    <div class="flex justify-between mt-6">
      <button class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded font-semibold">
        Export to CSV
      </button>
      <button class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded font-semibold">
        Export to PDF
      </button>
    </div>

  </div>
</div>

</body>
</html>
