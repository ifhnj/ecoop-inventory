<?php
include '../includes/db.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Inventory Management</title>
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
  <link rel="stylesheet" href="../assets/css/dashboard.css">
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <style>
    .search-container {
      margin-bottom: 15px;
    }

    .search-container input {
      width: 100%;
      max-width: 300px;
      padding: 8px 12px;
      font-size: 14px;
      border: 1px solid #ccc;
      border-radius: 6px;
      box-sizing: border-box;
    }

    .btn {
      background-color: #1b4332;
      color: white;
      padding: 8px 14px;
      border: none;
      border-radius: 6px;
      cursor: pointer;
    }

    .btn:hover {
      background-color: #2d6a4f;
    }

    .add-btn {
      background-color: #f1c40f;   /* warna kuning tema */
      color: black;
      padding: 6px 12px;
      border-radius: 6px;
      text-decoration: none;
      font-weight: bold;
      border: none;
      transition: background-color 0.3s ease;
    }

    .add-btn:hover {
      background-color: #e0b400;   /* warna hover */
      color: white;
      cursor: pointer;
    }

    .modal {
  display: none;
  position: fixed;
  top: 0; left: 0; right: 0; bottom: 0;
  background: rgba(0,0,0,0.5);
  justify-content: center;
  align-items: center;
  z-index: 1001;
  padding: 20px;            /* tambah padding supaya modal content tak rapat sangat ke tepi skrin */
  box-sizing: border-box;   /* supaya padding termasuk dalam ukuran */
}

.modal-content {
  background: white;
  padding: 20px 25px;       /* tambah sedikit padding kiri kanan */
  border-radius: 10px;
  width: 100%;
  max-width: 400px;
  box-sizing: border-box;   /* penting supaya padding tak tambah lebar luar */
  box-shadow: 0 5px 15px rgba(0,0,0,0.3);
  overflow: hidden;         /* elak content overflow */
}

.modal input[type="text"],
.modal input[type="number"],
.modal input[type="email"],
.modal select {
  width: 100%;
  margin-bottom: 15px;
  padding: 10px 12px;
  border: 1px solid #ccc;
  border-radius: 6px;
  font-size: 14px;
  box-sizing: border-box;
  background-color: white;
}

/* ONLY apply arrow icon to selects with this class */
.modal select.select-icon {
  appearance: none;
  -webkit-appearance: none;
  -moz-appearance: none;
  background-image: url("data:image/svg+xml;utf8,<svg fill='black' height='20' viewBox='0 0 24 24' width='20' xmlns='http://www.w3.org/2000/svg'><path d='M7 10l5 5 5-5z'/></svg>");
  background-repeat: no-repeat;
  background-position: right 10px center;
  background-size: 16px;
}

.modal label {
  font-weight: 600;
  margin-bottom: 5px;
  display: block;
}

    .toggle-btn {
      display: none;
      position: absolute;
      top: 15px;
      left: 15px;
      font-size: 24px;
      color: #ffe600;
      cursor: pointer;
      z-index: 1001;
    }

    @media (max-width: 768px) {
      .toggle-btn {
        display: block;
      }

      .sidebar {
        transform: translateX(-100%);
        transition: transform 0.3s ease-in-out;
      }

      .sidebar.active {
        transform: translateX(0);
      }

      .main {
        margin-left: 0 !important;
      }
    }
  </style>
</head>
<body>

<!-- 🔘 Sidebar Toggle Button -->
<div class="toggle-btn" onclick="toggleSidebar()">
  <i class="fas fa-bars"></i>
</div>

<!-- 📌 Sidebar -->
<div class="sidebar" id="sidebar">
  <h2>E-COOP</h2>
  <ul>
    <li><a href="../dashboard/admin_dashboard.php"><i class="fas fa-chart-line"></i> Dashboard</a></li>
    <li class="active"><a href="inventory.php"><i class="fas fa-boxes"></i> Inventory</a></li>
    <li><a href="../supplier/supplier.php"><i class="fas fa-users"></i> Suppliers</a></li>
    <li><a href="../transaction/transaction.php"><i class="fas fa-receipt"></i> Transactions</a></li>
    <li><a href="../reports/report.php"><i class="fas fa-flag"></i> Reports</a></li>
  </ul>
</div>

<!-- 📦 Main Content -->
<div class="main">
  <div class="header">
    <h2>Inventory Management</h2>
    <button class="add-btn" onclick="showAddModal()">+ Add Item</button>
  </div>

  <div class="search-container">
    <input type="text" id="searchInput" placeholder="Search item name/category...">
  </div>

  <div class="container">
    <table class="low-stock-table">
      <thead>
      <tr>
        <th>Name</th><th>Category</th><th>Price</th><th>Qty</th><th>Supplier</th><th>Actions</th>
      </tr>
      </thead>
      <tbody id="inventoryTable"></tbody>
    </table>
  </div>
</div>

<!-- Add Modal -->
<div class="modal" id="addModal">
  <div class="modal-content">
    <h3 class="text-lg font-semibold mb-3 text-green-800">Add Inventory Item</h3>
    <form id="addForm">
      <label>Item Name</label>
      <input type="text" id="add_name" placeholder="e.g. Pilot Pen" required>

      <label>Category</label>
      <input type="text" id="add_category" placeholder="e.g. Stationery" required>

      <label>Unit Price (RM)</label>
      <input type="number" id="add_price" step="0.01" min="0" required>

      <label>Quantity</label>
      <input type="number" id="add_qty" min="0" required>

      <label>Stock Threshold</label>
      <input type="number" id="add_threshold" min="1" required>

      <label>Supplier</label>
      <select id="add_supplier" required></select>

      <div class="flex justify-end mt-4 space-x-2">
        <button type="button" class="btn bg-gray-400 hover:bg-gray-500" onclick="closeModal('addModal')">Cancel</button>
        <button type="button" class="btn" onclick="addItem()">Save</button>
      </div>
    </form>
  </div>
</div>

<!-- Edit Modal -->
<div class="modal" id="editModal">
  <div class="modal-content">
    <h3 class="text-lg font-semibold mb-3 text-green-800">Edit Inventory Item</h3>
    <form id="editForm">
      <input type="hidden" id="edit_id">

      <label>Item Name</label>
      <input type="text" id="edit_name" required title="Name of the item">

      <label>Category</label>
      <input type="text" id="edit_category" required title="Category the item belongs to">

      <label>Unit Price (RM)</label>
      <input type="number" id="edit_price" step="0.01" min="0" required title="Selling price per unit">

      <label>Quantity</label>
      <input type="number" id="edit_qty" min="0" required title="Current quantity in stock">

      <label>Stock Threshold</label>
      <input type="number" id="edit_threshold" min="1" required title="Minimum stock before alert">

      <label>Supplier</label>
      <select id="edit_supplier" required></select>

      <div class="flex justify-end mt-4 space-x-2">
        <button type="button" class="btn bg-gray-400 hover:bg-gray-500" onclick="closeModal('editModal')">Cancel</button>
        <button type="button" class="btn" onclick="updateItem()">Update</button>
      </div>
    </form>
  </div>
</div>

<script>
function toggleSidebar() {
  const sidebar = document.getElementById("sidebar");
  sidebar.classList.toggle("active");
}

function showAddModal() {
  $('#addModal').css('display', 'flex');
  loadSuppliers('add_supplier');
}

function showEditModal(item) {
  $('#editModal').css('display', 'flex');
  $('#edit_id').val(item.ITEM_ID);
  $('#edit_name').val(item.ITEM_NAME);
  $('#edit_category').val(item.CATEGORY);
  $('#edit_price').val(item.UNIT_PRICE);
  $('#edit_qty').val(item.QUANTITY);
  $('#edit_threshold').val(item.STOCK_THRESHOLD);
  loadSuppliers('edit_supplier', item.SUPPLIER_ID);
}

function closeModal(id) {
  $('#' + id).hide();
}

function loadInventory() {
  $.get('get_inventory.php', function(data) {
    let html = '';
    data.forEach(row => {
      html += `<tr>
        <td>${row.ITEM_NAME}</td>
        <td>${row.CATEGORY}</td>
        <td>RM ${row.UNIT_PRICE}</td>
        <td>${row.QUANTITY}</td>
        <td>${row.COMPANY_NAME}</td>
        <td>
          <button onclick='showEditModal(${JSON.stringify(row)})'>✏️</button>
          <button onclick='deleteItem(${row.ITEM_ID})'>🗑️</button>
        </td>
      </tr>`;
    });
    $('#inventoryTable').html(html);
  }, 'json');
}

function loadSuppliers(selectId, selectedId = '') {
  $.get('get_suppliers.php', function(data) {
    let html = '';
    data.forEach(s => {
      html += `<option value="${s.supplier_id}" ${s.supplier_id == selectedId ? 'selected' : ''}>${s.company_name}</option>`;
    });
    $('#' + selectId).html(html);
  }, 'json');
}

function addItem() {
  $.post('add_item.php', {
    item_name: $('#add_name').val(),
    category: $('#add_category').val(),
    unit_price: $('#add_price').val(),
    quantity: $('#add_qty').val(),
    stock_threshold: $('#add_threshold').val(),
    supplier_id: $('#add_supplier').val()
  }, res => {
    Swal.fire('Success', res.message, 'success');
    closeModal('addModal');
    loadInventory();
  }, 'json');
}

function updateItem() {
  $.post('edit_item.php', {
    item_id: $('#edit_id').val(),
    item_name: $('#edit_name').val(),
    category: $('#edit_category').val(),
    unit_price: $('#edit_price').val(),
    quantity: $('#edit_qty').val(),
    stock_threshold: $('#edit_threshold').val(),
    supplier_id: $('#edit_supplier').val()
  }, res => {
    Swal.fire('Updated', res.message, 'success');
    closeModal('editModal');
    loadInventory();
  }, 'json');
}

function deleteItem(id) {
  Swal.fire({
    title: 'Delete?',
    text: 'This action cannot be undone.',
    icon: 'warning',
    showCancelButton: true
  }).then(result => {
    if (result.isConfirmed) {
      $.post('delete_item.php', { item_id: id }, res => {
        Swal.fire('Deleted', res.message, 'success');
        loadInventory();
      }, 'json');
    }
  });
}

// Search Function
$('#searchInput').on('keyup', function () {
  const value = $(this).val().toLowerCase();
  $("#inventoryTable tr").filter(function () {
    $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1)
  });
});

loadInventory();
</script>
</body>
</html>
