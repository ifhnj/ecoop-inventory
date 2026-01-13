<?php
include '../includes/auth_admin.php';
include '../includes/db.php';

$stmt = $conn->query("SELECT * FROM tblsupplier ORDER BY company_name ASC");
$suppliers = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Supplier Management</title>
  <link rel="stylesheet" href="../assets/css/dashboard.css">
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">

  <style>
    .search-bar {
      margin-bottom: 15px;
    }

    .search-bar input {
      width: 100%;
      max-width: 300px;
      padding: 8px 12px;
      font-size: 14px;
      border: 1px solid #ccc;
      border-radius: 6px;
      box-sizing: border-box;
    }

    .modal {
      display: none;
      position: fixed;
      top: 0; left: 0;
      width: 100%; height: 100%;
      background: rgba(0, 0, 0, 0.5);
      justify-content: center;
      align-items: center;
      z-index: 9999;
    }

    .modal.show {
      display: flex;
    }

    .modal-content {
      background: white;
      padding: 20px;
      width: 90%;
      max-width: 400px;
      border-radius: 10px;
      box-shadow: 0 5px 15px rgba(0,0,0,0.3);
      z-index: 10000;
      position: relative;
    }

    .modal label {
      font-weight: bold;
      display: block;
      margin-bottom: 5px;
    }

    .modal input, .modal select {
      width: 100%;
      padding: 10px;
      margin-bottom: 12px;
      border-radius: 5px;
      border: 1px solid #ccc;
      box-sizing: border-box;
      font-size: 14px;
    }

    .modal .btn {
      background-color: #1b4332;
      color: white;
      padding: 10px 15px;
      border: none;
      margin-right: 10px;
      border-radius: 6px;
      cursor: pointer;
      font-weight: 600;
      font-size: 14px;
      transition: background-color 0.2s ease;
    }

    .modal .btn:hover {
      background-color: #2d6a4f;
    }

    .close-btn {
      position: absolute;
      right: 16px;
      top: 10px;
      font-size: 20px;
      cursor: pointer;
      color: #999;
    }

    .close-btn:hover {
      color: black;
    }

    .add-btn {
      background-color: #f1c40f;
      color: black;
      padding: 6px 12px;
      border-radius: 6px;
      text-decoration: none;
      font-weight: bold;
      border: none;
      cursor: pointer;
      transition: background-color 0.2s ease;
    }

    .add-btn:hover {
      background-color: #e0b400;
      color: white;
    }

    /* SweetAlert2 z-index fix */
    .swal2-container {
      z-index: 20000 !important;
    }
  </style>
</head>
<body>

<!-- Sidebar -->
<div class="toggle-btn" onclick="toggleSidebar()"><i class="fas fa-bars"></i></div>
<div class="sidebar" id="sidebar">
  <h2>E-COOP</h2>
  <ul>
    <li><a href="../dashboard/admin_dashboard.php"><i class="fas fa-chart-line"></i> Dashboard</a></li>
    <li><a href="../inventory/inventory.php"><i class="fas fa-boxes"></i> Inventory</a></li>
    <li class="active"><a href="supplier.php"><i class="fas fa-users"></i> Suppliers</a></li>
    <li><a href="../transaction/transaction.php"><i class="fas fa-receipt"></i> Transactions</a></li>
    <li><a href="../reports/report.php"><i class="fas fa-flag"></i> Reports</a></li>
  </ul>
</div>

<!-- Main Content -->
<div class="main">
  <div class="header">
    <h2>Supplier Management</h2>
    <button class="btn add-btn" onclick="showAddModal()">+ Add Supplier</button>
  </div>

  <div class="search-bar">
    <input type="text" id="supplierSearch" placeholder="Search suppliers...">
  </div>

  <table class="low-stock-table">
    <thead>
      <tr>
        <th>Company Name</th>
        <th>Contact Person</th>
        <th>Phone</th>
        <th>Email</th>
        <th>Address</th>
        <th>Actions</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($suppliers as $s): ?>
        <tr>
          <td><?= htmlspecialchars($s['company_name']) ?></td>
          <td><?= htmlspecialchars($s['contact_name']) ?></td>
          <td><?= htmlspecialchars($s['phone']) ?></td>
          <td><?= htmlspecialchars($s['email']) ?></td>
          <td><?= htmlspecialchars($s['address']) ?></td>
          <td>
            <button onclick='showEditModal(<?= json_encode($s) ?>)'>✏️</button>
            <button onclick='deleteSupplier(<?= $s['supplier_id'] ?>)'>🗑️</button>
          </td>
        </tr>
      <?php endforeach ?>
    </tbody>
  </table>
</div>

<!-- ADD Modal -->
<div class="modal" id="addModal">
  <div class="modal-content">
    <span class="close-btn" onclick="closeModal('addModal')">&times;</span>
    <h3>Add Supplier</h3>

    <label>Company Name</label>
    <input type="text" id="add_company" autocomplete="off">

    <label>Contact Person</label>
    <input type="text" id="add_contact" autocomplete="off">

    <label>Phone</label>
    <input type="text" id="add_phone" autocomplete="off">

    <label>Email</label>
    <input type="email" id="add_email" autocomplete="off">

    <label>Address</label>
    <input type="text" id="add_address" autocomplete="off">

    <label>Product Type</label>
    <input type="text" id="add_products" autocomplete="off">

    <button class="btn" onclick="addSupplier()">Save</button>
    <button class="btn" onclick="closeModal('addModal')">Cancel</button>
  </div>
</div>

<!-- EDIT Modal -->
<div class="modal" id="editModal">
  <div class="modal-content">
    <span class="close-btn" onclick="closeModal('editModal')">&times;</span>
    <h3>Edit Supplier</h3>
    <input type="hidden" id="edit_id">

    <label>Company Name</label>
    <input type="text" id="edit_company" autocomplete="off">

    <label>Contact Person</label>
    <input type="text" id="edit_contact" autocomplete="off">

    <label>Phone</label>
    <input type="text" id="edit_phone" autocomplete="off">

    <label>Email</label>
    <input type="email" id="edit_email" autocomplete="off">

    <label>Address</label>
    <input type="text" id="edit_address" autocomplete="off">

    <label>Product Type</label>
    <input type="text" id="edit_products" autocomplete="off">

    <button class="btn" onclick="updateSupplier()">Update</button>
    <button class="btn" onclick="closeModal('editModal')">Cancel</button>
  </div>
</div>

<script>
  function showAddModal() {
    $('#addModal').addClass('show');
  }

  function closeModal(id) {
    $('#' + id).removeClass('show');
  }

  function showEditModal(supplier) {
    $('#edit_id').val(supplier.supplier_id);
    $('#edit_company').val(supplier.company_name);
    $('#edit_contact').val(supplier.contact_name);
    $('#edit_phone').val(supplier.phone);
    $('#edit_email').val(supplier.email);
    $('#edit_address').val(supplier.address);
    $('#edit_products').val(supplier.product_type);
    $('#editModal').addClass('show');
  }

  function addSupplier() {
    const data = {
      company_name: $('#add_company').val().trim(),
      contact_name: $('#add_contact').val().trim(),
      phone: $('#add_phone').val().trim(),
      email: $('#add_email').val().trim(),
      address: $('#add_address').val().trim(),
      product_type: $('#add_products').val().trim()
    };

    for (const key in data) {
      if (!data[key]) {
        Swal.fire('Error', `Please fill in the ${key.replace('_', ' ')}`, 'error');
        return;
      }
    }

    $.post('add_supplier.php', data, function(res) {
      if (res.success) {
        Swal.fire('Success', res.message, 'success').then(() => {
          // Clear inputs
          $('#add_company').val('');
          $('#add_contact').val('');
          $('#add_phone').val('');
          $('#add_email').val('');
          $('#add_address').val('');
          $('#add_products').val('');
          // Close modal
          closeModal('addModal');
          // Reload table
          location.reload();
        });
      } else {
        Swal.fire('Error', res.message, 'error');
      }
    }, 'json').fail(() => {
      Swal.fire('Error', 'Failed to connect to server', 'error');
    });
  }

  function updateSupplier() {
    const data = {
      supplier_id: $('#edit_id').val(),
      company_name: $('#edit_company').val().trim(),
      contact_name: $('#edit_contact').val().trim(),
      phone: $('#edit_phone').val().trim(),
      email: $('#edit_email').val().trim(),
      address: $('#edit_address').val().trim(),
      product_type: $('#edit_products').val().trim()
    };

    for (const key in data) {
      if (key !== 'supplier_id' && !data[key]) {
        Swal.fire('Error', `Please fill in the ${key.replace('_', ' ')}`, 'error');
        return;
      }
    }

    $.post('edit_supplier.php', data, function(res) {
      if (res.success) {
        Swal.fire('Success', res.message, 'success').then(() => {
          // Clear inputs
          $('#edit_id').val('');
          $('#edit_company').val('');
          $('#edit_contact').val('');
          $('#edit_phone').val('');
          $('#edit_email').val('');
          $('#edit_address').val('');
          $('#edit_products').val('');
          // Close modal
          closeModal('editModal');
          // Reload table
          location.reload();
        });
      } else {
        Swal.fire('Error', res.message, 'error');
      }
    }, 'json').fail(() => {
      Swal.fire('Error', 'Failed to connect to server', 'error');
    });
  }

  function deleteSupplier(id) {
    Swal.fire({
      title: 'Delete?',
      text: 'Are you sure?',
      icon: 'warning',
      showCancelButton: true
    }).then(result => {
      if (result.isConfirmed) {
        $.post('delete_supplier.php', { supplier_id: id }, function(res) {
          Swal.fire('Deleted', res.message, 'success').then(() => location.reload());
        }, 'json');
      }
    });
  }

  function toggleSidebar() {
    document.getElementById("sidebar").classList.toggle("active");
  }

  // Search filter
  $(document).ready(function () {
    $('#supplierSearch').on('keyup', function () {
      let value = $(this).val().toLowerCase();
      $('table.low-stock-table tbody tr').filter(function () {
        $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1);
      });
    });
  });
</script>

</body>
</html>
