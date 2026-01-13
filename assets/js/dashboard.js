document.addEventListener("DOMContentLoaded", function () {
  loadCharts();
  loadLowStockTable();
});

function loadCharts() { 
  fetchChart('monthly_sales', 'salesChart', 'line', 'Monthly Sales', 'rgba(75, 192, 192, 0.6)');
  fetchChart('top_products', 'topProductsChart', 'bar', 'Top Products', 'rgba(255, 99, 132, 0.6)');
  fetchPieChart('category_distribution', 'categoryChart');
  fetchChart('supplier_stock_count', 'supplierChart', 'bar', 'Items per Supplier', 'rgba(255, 205, 86, 0.6)');
}

function fetchChart(action, canvasId, type, label, color) {
  fetch(`dashboard_data.php?action=${action}`)
    .then(res => res.json())
    .then(data => {
      const labels = data.map(d => Object.values(d)[0]);
      const values = data.map(d => Object.values(d)[1]);

      new Chart(document.getElementById(canvasId), {
        type: type,
        data: {
          labels: labels,
          datasets: [{
            label: label,
            data: values,
            backgroundColor: color,
            borderColor: color.replace('0.6', '1'),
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
    });
}

function fetchPieChart(action, canvasId) {
  fetch(`dashboard_data.php?action=${action}`)
    .then(res => res.json())
    .then(data => {
      const labels = data.map(d => d.category);
      const values = data.map(d => d.count);
      const bg = ['#10b981', '#f59e0b', '#3b82f6', '#ef4444', '#8b5cf6'];

      new Chart(document.getElementById(canvasId), {
        type: 'pie',
        data: {
          labels: labels,
          datasets: [{
            label: 'Category Distribution',
            data: values,
            backgroundColor: bg,
            borderColor: '#ffffff',
            borderWidth: 1
          }]
        }
      });
    });
}

function loadLowStockTable() {
  fetch('dashboard_data.php?action=low_stock_summary')
    .then(res => res.json())
    .then(data => {
      const table = document.getElementById("lowStockBody");
      table.innerHTML = "";
      data.forEach(item => {
        // Assign 'critical' if stock is 0, otherwise 'warning' for low stock
        const statusClass = item.quantity === 0 ? 'critical' : 'warning';
        const statusText = item.quantity === 0 ? 'Out of Stock' : 'Running Low';

        // Insert data into the table
        table.innerHTML += `
          <tr>
            <td>${item.item_name}</td>
            <td>${item.quantity}</td>
            <td>${item.stock_threshold}</td>
            <td><span class="status ${statusClass}">${statusText}</span></td>
          </tr>`;
      });
    })
    .catch(error => console.error('Error loading low stock data:', error));
}
