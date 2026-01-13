<?php
session_start();
include '../includes/db.php';

// Get all items for dropdown (id, name, unit price)
$stmt = $conn->query("SELECT item_id, item_name, unit_price FROM tblinventory WHERE quantity > 0 ORDER BY item_name ASC");
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

$error = $_SESSION['error'] ?? '';
$success = $_SESSION['success'] ?? '';
$last_sale_id = $_SESSION['last_sale_id'] ?? null;
unset($_SESSION['error'], $_SESSION['success'], $_SESSION['last_sale_id']);

// Fetch sale details for receipt if last sale id exists
$receipt = null;
if ($last_sale_id) {
    $stmt = $conn->prepare("
        SELECT s.sale_id, s.sale_date, i.item_name, si.unit_price, si.quantity
        FROM tblsales s
        JOIN tblsale_items si ON s.sale_id = si.sale_id
        JOIN tblinventory i ON si.item_id = i.item_id
        WHERE s.sale_id = ?
    ");
    $stmt->execute([$last_sale_id]);
    $receipt = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Record Transaction</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
  <link rel="stylesheet" href="../assets/css/dashboard.css" />
  <script src="https://cdn.tailwindcss.com"></script>
  <style>
    body, .sidebar h2 {
      font-family: 'Segoe UI', sans-serif; /* Replace with your preferred font */
    }
  </style>
</head>
<body class="bg-green-50 min-h-screen">

<!-- Toggle Button -->
<div class="toggle-btn" onclick="toggleSidebar()">
  <i class="fas fa-bars"></i>
</div>

<!-- Sidebar -->
<div class="toggle-btn" onclick="toggleSidebar()"><i class="fas fa-bars"></i></div>
<div class="sidebar" id="sidebar">
  <h2>E-COOP</h2>
  <ul>
    <li><a href="../dashboard/admin_dashboard.php"><i class="fas fa-chart-line"></i> Dashboard</a></li>

    <?php if ($_SESSION['user_role'] === 'admin'): ?>
      <li><a href="../inventory/inventory.php"><i class="fas fa-boxes"></i> Inventory</a></li>
      <li><a href="../supplier/supplier.php"><i class="fas fa-users"></i> Suppliers</a></li>
      <li class="active"><a href="transaction.php"><i class="fas fa-receipt"></i> Transactions</a></li>
      <li><a href="../reports/report.php"><i class="fas fa-flag"></i> Reports</a></li>
    <?php elseif ($_SESSION['user_role'] === 'staff'): ?>
      <li><a href="../inventory/inventory.php"><i class="fas fa-boxes"></i> Inventory</a></li>
      <li class="active"><a href="transaction.php"><i class="fas fa-receipt"></i> Transactions</a></li>
    <?php endif; ?>
  </ul>
</div>

<!-- Main Content Wrapper -->
<div class="main">
  <div class="max-w-4xl mx-auto bg-white p-8 rounded-xl shadow-lg">
    <h1 class="text-3xl font-bold text-green-800 mb-6">Record Transaction</h1>

    <?php if ($error): ?>
      <div class="bg-red-100 text-red-700 p-3 rounded mb-4"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
      <div class="bg-green-100 text-green-700 p-3 rounded mb-4"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <form id="transactionForm" method="POST" action="transaction_save.php" class="space-y-6">
      <!-- Sale Date -->
      <div>
        <label for="sale_date" class="block font-semibold mb-1 text-green-700">Sale Date</label>
        <input type="date" name="sale_date" id="sale_date" required class="border border-gray-300 rounded px-3 py-2 w-full max-w-xs" value="<?= date('Y-m-d') ?>" />
      </div>

      <!-- Table of sale items -->
      <table class="w-full border border-gray-300 rounded">
        <thead class="bg-green-100">
          <tr>
            <th class="border border-gray-300 px-3 py-2 text-left">Item</th>
            <th class="border border-gray-300 px-3 py-2 text-left">Unit Price (RM)</th>
            <th class="border border-gray-300 px-3 py-2 text-left">Quantity</th>
            <th class="border border-gray-300 px-3 py-2 text-left">Total (RM)</th>
            <th class="border border-gray-300 px-3 py-2 text-left">Action</th>
          </tr>
        </thead>
        <tbody id="saleItemsBody">
          <!-- Dynamic rows inserted here -->
        </tbody>
      </table>

      <!-- Buttons aligned horizontally -->
      <div class="flex justify-between items-center mt-4">
        <button type="button" id="addItemBtn" class="bg-yellow-400 hover:bg-yellow-500 text-black px-4 py-2 rounded font-semibold flex items-center gap-2">
          <i class="fas fa-plus-circle"></i> Add Item
        </button>

        <button type="submit" class="bg-green-700 hover:bg-green-800 text-white px-5 py-2 rounded font-semibold flex items-center gap-2">
          <i class="fas fa-check-circle"></i> Save Sale
        </button>
      </div>
    </form>

    <?php if ($receipt): ?>
      <div class="mt-10 p-6 border border-gray-400 rounded bg-white shadow-md max-w-md mx-auto" id="receiptSection">
        <h2 class="text-xl font-bold mb-4 text-center">Sale Receipt (ID: <?= htmlspecialchars($last_sale_id) ?>)</h2>
        <table class="w-full text-sm mb-4 border-collapse">
          <thead>
            <tr class="border-b border-gray-300">
              <th class="text-left px-2 py-1">Item</th>
              <th class="text-right px-2 py-1">Unit Price (RM)</th>
              <th class="text-right px-2 py-1">Quantity</th>
              <th class="text-right px-2 py-1">Total (RM)</th>
            </tr>
          </thead>
          <tbody>
            <?php
              $grandTotal = 0;
              foreach ($receipt as $row):
                $total = $row['unit_price'] * $row['quantity'];
                $grandTotal += $total;
            ?>
              <tr>
                <td class="px-2 py-1 border-b border-gray-200"><?= htmlspecialchars($row['item_name']) ?></td>
                <td class="px-2 py-1 border-b border-gray-200 text-right"><?= number_format($row['unit_price'], 2) ?></td>
                <td class="px-2 py-1 border-b border-gray-200 text-right"><?= htmlspecialchars($row['quantity']) ?></td>
                <td class="px-2 py-1 border-b border-gray-200 text-right"><?= number_format($total, 2) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
          <tfoot>
            <tr>
              <td colspan="3" class="text-right font-bold px-2 py-1 border-t border-gray-300">Grand Total (RM):</td>
              <td class="text-right font-bold px-2 py-1 border-t border-gray-300"><?= number_format($grandTotal, 2) ?></td>
            </tr>
          </tfoot>
        </table>
        <div class="text-center">
          <button onclick="window.print()" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded font-semibold">
            <i class="fas fa-print"></i> Print Receipt
          </button>
        </div>
      </div>
    <?php endif; ?>

  </div>
</div>

<script>
  const itemsData = <?= json_encode($items) ?>;
  const saleItemsBody = document.getElementById('saleItemsBody');

  // Function to create an item row
  function createItemRow() {
    const tr = document.createElement('tr');

    // Item select dropdown
    const tdItem = document.createElement('td');
    const select = document.createElement('select');
    select.name = 'item_id[]';
    select.required = true;
    select.classList.add('border', 'border-gray-300', 'rounded', 'px-2', 'py-1', 'w-full');
    select.innerHTML = `<option value="">-- Select Item --</option>` + 
      itemsData.map(i => `<option value="${i.item_id}" data-price="${i.unit_price}">${i.item_name}</option>`).join('');
    tdItem.appendChild(select);
    tr.appendChild(tdItem);

    // Unit Price readonly
    const tdPrice = document.createElement('td');
    const priceInput = document.createElement('input');
    priceInput.type = 'text';
    priceInput.name = 'unit_price[]';
    priceInput.readOnly = true;
    priceInput.classList.add('border', 'border-gray-300', 'rounded', 'px-2', 'py-1', 'w-full', 'bg-gray-100');
    tdPrice.appendChild(priceInput);
    tr.appendChild(tdPrice);

    // Quantity input
    const tdQty = document.createElement('td');
    const qtyInput = document.createElement('input');
    qtyInput.type = 'number';
    qtyInput.name = 'quantity[]';
    qtyInput.min = 1;
    qtyInput.value = 1;
    qtyInput.required = true;
    qtyInput.classList.add('border', 'border-gray-300', 'rounded', 'px-2', 'py-1', 'w-full');
    tdQty.appendChild(qtyInput);
    tr.appendChild(tdQty);

    // Total (calculated)
    const tdTotal = document.createElement('td');
    const totalInput = document.createElement('input');
    totalInput.type = 'text';
    totalInput.readOnly = true;
    totalInput.classList.add('border', 'border-gray-300', 'rounded', 'px-2', 'py-1', 'w-full', 'bg-gray-100');
    tdTotal.appendChild(totalInput);
    tr.appendChild(tdTotal);

    // Action - remove row button
    const tdAction = document.createElement('td');
    tdAction.classList.add('text-center');
    const delBtn = document.createElement('button');
    delBtn.type = 'button';
    delBtn.classList.add('text-red-600', 'removeRowBtn', 'mx-auto', 'block');
    delBtn.innerHTML = '<i class="fas fa-trash"></i>';
    tdAction.appendChild(delBtn);
    tr.appendChild(tdAction);

    // Event listeners
    select.addEventListener('change', () => {
      const selectedOption = select.selectedOptions[0];
      const price = selectedOption ? selectedOption.getAttribute('data-price') : 0;
      priceInput.value = price ? parseFloat(price).toFixed(2) : '';
      calculateTotal();
    });

    qtyInput.addEventListener('input', () => {
      if (qtyInput.value < 1) qtyInput.value = 1;
      calculateTotal();
    });

    delBtn.addEventListener('click', () => {
      tr.remove();
    });

    // Calculate total when price or qty changes
    function calculateTotal() {
      const price = parseFloat(priceInput.value) || 0;
      const qty = parseInt(qtyInput.value) || 0;
      const total = price * qty;
      totalInput.value = total.toFixed(2);
    }

    return tr;
  }

  document.getElementById('addItemBtn').addEventListener('click', () => {
    saleItemsBody.appendChild(createItemRow());
  });

  // Load sale history
  function loadSaleHistory() {
    fetch('transaction_history.php')
      .then(res => res.json())
      .then(data => {
        const tbody = document.getElementById('saleHistoryBody');
        tbody.innerHTML = '';
        data.forEach(row => {
          const tr = document.createElement('tr');
          tr.innerHTML = `
            <td class="border border-gray-300 px-2 py-1">${row.sale_date}</td>
            <td class="border border-gray-300 px-2 py-1">${row.item_name}</td>
            <td class="border border-gray-300 px-2 py-1">${parseFloat(row.unit_price).toFixed(2)}</td>
            <td class="border border-gray-300 px-2 py-1">${row.quantity}</td>
            <td class="border border-gray-300 px-2 py-1">${(row.unit_price * row.quantity).toFixed(2)}</td>
          `;
          tbody.appendChild(tr);
        });
      });
  }

  // Start with one row
  document.addEventListener('DOMContentLoaded', () => {
    document.getElementById('addItemBtn').click();
    loadSaleHistory();
  });

  // Sidebar toggle function
  function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    sidebar.classList.toggle('active');
  }
</script>

</body>
</html>

