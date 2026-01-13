document.addEventListener("DOMContentLoaded", function () {
  loadInventory();

  // 🔍 Search functionality
  document.getElementById("searchInput").addEventListener("keyup", function () {
    const filter = this.value.toLowerCase();
    const rows = document.querySelectorAll("#inventoryTable tr");

    rows.forEach(row => {
      const text = row.textContent.toLowerCase();
      row.style.display = text.includes(filter) ? "" : "none";
    });
  });
});

// 🧾 Load inventory data from DB
function loadInventory() {
  $.get('get_inventory.php', function (data) {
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

// 📦 Show add modal
function showAddModal() {
  $('#addModal').css('display', 'flex');
  loadSuppliers('add_supplier');
}

// ✏️ Show edit modal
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

// ❌ Close modal
function closeModal(id) {
  $('#' + id).hide();
}

// 📥 Load supplier list
function loadSuppliers(selectId, selectedId = '') {
  $.get('get_suppliers.php', function (data) {
    let html = '';
    data.forEach(s => {
      html += `<option value="${s.supplier_id}" ${s.supplier_id == selectedId ? 'selected' : ''}>${s.company_name}</option>`;
    });
    $('#' + selectId).html(html);
  }, 'json');
}

// ✅ Add item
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

// 🔄 Update item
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

// 🗑️ Delete item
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
