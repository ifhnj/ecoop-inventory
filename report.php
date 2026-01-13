<?php
include '../includes/db.php';
$type = $_POST['report_type'] ?? 'sales';
$filter = $_POST['filter_type'] ?? 'custom';
$start = $_POST['start_date'] ?? '';
$end = $_POST['end_date'] ?? '';
?>
<!DOCTYPE html>
<html>
<head>
  <title>Reports</title>
  <link rel="stylesheet" href="../assets/css/style.css">
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <style>
    @media print {
      body {
        background: white;
        color: black;
      }

      nav, .topbar, .no-print {
        display: none;
      }

      table {
        width: 100%;
        border-collapse: collapse;
      }

      table th, table td {
        border: 1px solid #000;
        padding: 5px;
      }
    }
  </style>
</head>
<body>
  <h2 class="text-xl font-bold mb-4">📊 Report</h2>

  <form method="POST" class="no-print mb-4">
    <label>Report Type:</label>
    <select name="report_type">
      <option value="sales" <?= $type == 'sales' ? 'selected' : '' ?>>Sales</option>
      <!-- Add other types if needed -->
    </select>

    <label>Filter by:</label>
    <select name="filter_type">
      <option value="custom" <?= $filter == 'custom' ? 'selected' : '' ?>>Custom Date Range</option>
      <option value="monthly" <?= $filter == 'monthly' ? 'selected' : '' ?>>Monthly (This Year)</option>
      <option value="yearly" <?= $filter == 'yearly' ? 'selected' : '' ?>>Yearly</option>
    </select>

    <label>From:</label>
    <input type="date" name="start_date" value="<?= $start ?>">
    <label>To:</label>
    <input type="date" name="end_date" value="<?= $end ?>">

    <button type="submit">Generate</button>
    <button type="button" onclick="window.print()">🖨 Print Report</button>
  </form>

  <?php
  $query = null;
  if ($type == 'sales') {
    if ($filter == 'monthly') {
      $query = $conn->query("SELECT MONTH(sale_date) AS label, SUM(quantity_sold) AS value FROM tblSale WHERE YEAR(sale_date) = YEAR(CURDATE()) GROUP BY MONTH(sale_date)");
    } else if ($filter == 'yearly') {
      $query = $conn->query("SELECT YEAR(sale_date) AS label, SUM(quantity_sold) AS value FROM tblSale GROUP BY YEAR(sale_date)");
    } else {
      $query = $conn->prepare("SELECT i.item_name AS label, SUM(s.quantity_sold) AS value 
                               FROM tblSale s JOIN tblInventory i ON s.item_id = i.item_id 
                               WHERE s.sale_date BETWEEN ? AND ? 
                               GROUP BY s.item_id");
      $query->execute([$start, $end]);
    }
  }

  if ($query && $query->rowCount() > 0): ?>
    <table class="table-auto border-collapse border border-gray-300 w-full">
      <thead>
        <tr>
          <th class="border px-4 py-2"><?= $filter == 'custom' ? 'Item Name' : ucfirst($filter) ?></th>
          <th class="border px-4 py-2">Quantity Sold</th>
        </tr>
      </thead>
      <tbody>
        <?php
        $labels = [];
        $values = [];
        while ($row = $query->fetch(PDO::FETCH_ASSOC)) {
          $labels[] = $row['label'];
          $values[] = $row['value'];
          echo "<tr><td class='border px-4 py-2'>{$row['label']}</td><td class='border px-4 py-2'>{$row['value']}</td></tr>";
        }
        ?>
      </tbody>
    </table>

    <!-- Chart Canvas -->
    <div class="mt-6">
      <canvas id="reportChart" width="600" height="300"></canvas>
    </div>

    <!-- Chart Script -->
    <script>
      const ctx = document.getElementById('reportChart').getContext('2d');
      new Chart(ctx, {
        type: 'bar',
        data: {
          labels: <?= json_encode($labels) ?>,
          datasets: [{
            label: 'Quantity Sold',
            data: <?= json_encode($values) ?>,
            backgroundColor: 'rgba(54, 162, 235, 0.5)',
            borderColor: 'rgba(54, 162, 235, 1)',
            borderWidth: 1
          }]
        },
        options: {
          responsive: true,
          scales: {
            y: { beginAtZero: true }
          }
        }
      });
    </script>
  <?php else: ?>
    <p class="text-gray-600">No data found for the selected filter.</p>
  <?php endif; ?>
</body>
</html>
