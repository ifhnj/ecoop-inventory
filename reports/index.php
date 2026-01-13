<?php
// reports/index.php
require_once __DIR__ . '/../includes/header.php';
requireAdmin();

$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-d');

$category_id = $_GET['category_id'] ?? '';

// Fetch Categories for Filter
$cats = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();

// --- LOGIC: FETCH SALES DATA BASED ON FILTER ---
if ($category_id) {
    // FILTERED: Fetch daily sales ONLY for the selected category using transaction_items
    // 1. For Chart (Daily Sum of specific Items)
    $trend_sql = "SELECT DATE(t.created_at) as sale_date, SUM(ti.subtotal) as daily_total 
                  FROM transaction_items ti 
                  JOIN transactions t ON ti.transaction_id = t.id 
                  JOIN products p ON ti.product_id = p.id 
                  WHERE t.type = 'out' 
                  AND p.category_id = ? 
                  AND DATE(t.created_at) BETWEEN ? AND ? 
                  GROUP BY sale_date";
    $stmt = $pdo->prepare($trend_sql);
    $stmt->execute([$category_id, $start_date, $end_date]);
    $trend_data_raw = $stmt->fetchAll(PDO::FETCH_KEY_PAIR); // [date => total]

    // 2. For Table (Transactions containing items of this category)
    $table_sql = "SELECT DISTINCT t.created_at, t.reference_no, t.total_amount, u.full_name 
                  FROM transactions t 
                  JOIN transaction_items ti ON t.id = ti.transaction_id
                  JOIN products p ON ti.product_id = p.id
                  JOIN users u ON t.user_id = u.id 
                  WHERE t.type = 'out' 
                  AND p.category_id = ? 
                  AND DATE(t.created_at) BETWEEN ? AND ? 
                  ORDER BY t.created_at DESC";
    $stmt = $pdo->prepare($table_sql);
    $stmt->execute([$category_id, $start_date, $end_date]);
    $sales = $stmt->fetchAll();

} else {
    // DEFAULT (ALL): Fetch standard total sales from transactions table
    $trend_sql = "SELECT DATE(created_at) as sale_date, SUM(total_amount) as daily_total 
                  FROM transactions 
                  WHERE type = 'out' 
                  AND DATE(created_at) BETWEEN ? AND ? 
                  GROUP BY sale_date";
    $stmt = $pdo->prepare($trend_sql);
    $stmt->execute([$start_date, $end_date]);
    $trend_data_raw = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

    $table_sql = "SELECT t.created_at, t.reference_no, t.total_amount, u.full_name 
                  FROM transactions t 
                  JOIN users u ON t.user_id = u.id 
                  WHERE t.type = 'out' 
                  AND DATE(t.created_at) BETWEEN ? AND ? 
                  ORDER BY t.created_at DESC";
    $stmt = $pdo->prepare($table_sql);
    $stmt->execute([$start_date, $end_date]);
    $sales = $stmt->fetchAll();
}

// Calculate Report Summary
$total_sales_display = 0; // Depends on view. If filtered, sum of filtered items? 
// Actually, usually table shows 'Transaction Total'. For clarity let's stick to Transaction Total in table.
// But for the "Total Sales" card, if filtered, it makes sense to show the SUM of the FILTERED items.
// Let's use the Trend Data sum for the "Total Sales" card value if filtered, to be accurate to the category.

$total_period_sales = 0;
foreach ($trend_data_raw as $amt) { $total_period_sales += $amt; }

// Prepare Chart Data (Fill gaps for nice graph)
$chart_data = [];
$period = new DatePeriod(new DateTime($start_date), new DateInterval('P1D'), (new DateTime($end_date))->modify('+1 day'));
foreach ($period as $dt) {
    $d = $dt->format('Y-m-d');
    $chart_data[$d] = $trend_data_raw[$d] ?? 0;
}

$trend_labels = json_encode(array_keys($chart_data));
$trend_values = json_encode(array_values($chart_data));

// ... (Keep existing Pie/Top Products Logic slightly as context - 
// Actually they should probably reflect the GLOBAL stats or Filtered? 
// Usually Pie Chart of Category Breakdown is useful when "All" is selected. 
// If "Runcit" is selected, Pie Chart is boring. 
// Let's keep them global for context or hide them? 
// User said "buat balik macam tadi" (meaning the advanced one), "tapi boleh filter".
// I will keep the Pie/Bar charts responding to DATE but maybe not Category to show Comparison context always?
// Or better: Re-run them with filter? Restricting Pie Chart of 1 category is useless.
// Decision: Keep Pie/Bar charts driven by DATE ONLY (Global Context) so user can see context even when filtering trend.
// BUT, the User main request is "Sales trend ... boleh filter".
// So only Trend Graph + Table + Total Card usually change.

// --- 2. SALES BY CATEGORY (Global Context for Date Range) ---
$cat_sql = "SELECT COALESCE(c.name, 'Uncategorized') as cat_name, SUM(ti.subtotal) as total_cat_sales 
            FROM transaction_items ti 
            JOIN transactions t ON ti.transaction_id = t.id 
            JOIN products p ON ti.product_id = p.id 
            LEFT JOIN categories c ON p.category_id = c.id 
            WHERE t.type = 'out' 
            AND DATE(t.created_at) BETWEEN ? AND ? 
            GROUP BY c.id 
            ORDER BY total_cat_sales DESC";
$stmt = $pdo->prepare($cat_sql);
$stmt->execute([$start_date, $end_date]);
$cat_sales = $stmt->fetchAll();
// ... (Pie Chart Labels Logic)
$cat_labels = []; $cat_values = []; $top_cat_name="N/A"; $top_cat_amt=0;
foreach ($cat_sales as $c) {
    $cat_labels[] = $c['cat_name']; $cat_values[] = $c['total_cat_sales'];
    if($c['total_cat_sales'] > $top_cat_amt){ $top_cat_amt=$c['total_cat_sales']; $top_cat_name=$c['cat_name']; }
}
$js_cat_labels = json_encode($cat_labels);
$js_cat_values = json_encode($cat_values);

// --- 3. TOP PRODUCTS (Global Context for Date Range - or Filtered?)
// If I filter "Runcit", Top Products should probably be "Top Runcit Products". That makes sense.
// Let's filter Top Products if Category is set.
$prod_sql = "SELECT p.name as product_name, SUM(ti.quantity) as total_qty 
             FROM transaction_items ti 
             JOIN transactions t ON ti.transaction_id = t.id 
             JOIN products p ON ti.product_id = p.id 
             WHERE t.type = 'out' 
             AND DATE(t.created_at) BETWEEN ? AND ? ";
$params = [$start_date, $end_date];

if ($category_id) {
    $prod_sql .= " AND p.category_id = ? ";
    $params[] = $category_id;
}
$prod_sql .= " GROUP BY p.id ORDER BY total_qty DESC LIMIT 5";

$stmt = $pdo->prepare($prod_sql);
$stmt->execute($params);
$top_products = $stmt->fetchAll();
// ... (Bar Chart Logic)
$prod_labels = []; $prod_values = [];
if ($top_products) { foreach ($top_products as $p) { $prod_labels[] = $p['product_name']; $prod_values[] = $p['total_qty']; } }
$js_prod_labels = json_encode($prod_labels);
$js_prod_values = json_encode($prod_values);


// --- 4. SMART INSIGHT ---
$peak_date = "N/A"; $peak_amount = 0;
foreach ($chart_data as $date => $amount) {
    if ($amount > $peak_amount) { $peak_amount = $amount; $peak_date = date('d M Y', strtotime($date)); }
}
$insight_text = "💡 <strong>Smart Insight:</strong> ";
if ($total_period_sales > 0) {
    $insight_text .= "Highest sales recorded on <strong>$peak_date</strong> (RM " . number_format($peak_amount, 2) . "). ";
    if (!$category_id) {
        $insight_text .= "The best-selling category is <strong>$top_cat_name</strong> (RM " . number_format($top_cat_amt, 2) . ").";
    } else {
        // Find category name
        $cat_name_selected = "Selected Category";
        foreach ($cats as $ct) { if($ct['id'] == $category_id) $cat_name_selected = $ct['name']; }
        $insight_text .= "This is the performance for the <strong>$cat_name_selected</strong> category.";
    }
} else {
    $insight_text .= "No sales data available for this period.";
}

?>

<div class="header-title" style="margin-bottom: 20px; padding: 0 30px;">
    <h2>Sales Report & Analytics</h2>
</div>

<!-- Filter & Smart Insight -->
<div class="card" style="margin: 0 30px 20px 30px;">
    <form method="GET" style="display: flex; align-items: flex-end; gap: 20px; margin-bottom: 20px; border-bottom: 1px solid #eee; padding-bottom: 20px; flex-wrap: wrap;">
        <div class="form-group" style="margin-bottom: 0;">
            <label>Start Date</label>
            <input type="date" name="start_date" class="form-control" value="<?php echo $start_date; ?>">
        </div>
        <div class="form-group" style="margin-bottom: 0;">
            <label>End Date</label>
            <input type="date" name="end_date" class="form-control" value="<?php echo $end_date; ?>">
        </div>
        
        <!-- Category Filter -->
        <div class="form-group" style="margin-bottom: 0;">
            <label>Category (Filter Graph)</label>
            <select name="category_id" class="form-control" style="min-width: 150px;">
                <option value="">All Categories</option>
                <?php foreach ($cats as $c): ?>
                    <option value="<?php echo $c['id']; ?>" <?php echo $category_id == $c['id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($c['name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <button type="submit" class="btn btn-primary">Filter Report</button>
        <?php if($category_id): ?>
            <a href="index.php" class="btn btn-outline-secondary">Reset</a>
        <?php endif; ?>
    </form>
    

</div>

<!-- TOTAL SALES CARD -->
<div class="dashboard-grid">
    <div class="card">
        <div>
            <div class="card-title">Total Sales <?php echo $category_id ? '(Filtered)' : '(All Categories)'; ?></div>
            <div class="card-value" style="color: #2d6a4f;"><?php echo formatPrice($total_period_sales); ?></div>
        </div>
    </div>
</div>

<!-- GRAPHS GRID -->
<div class="row" style="display: flex; gap: 20px; padding: 0 30px; margin-bottom: 20px;">
    <!-- Line Chart: Trend -->
    <div class="col" style="flex: 2;">
        <div class="card" style="height: 100%; padding: 20px;">
            <h4 style="margin-top:0; color:#555;">📈 Daily Sales Trend</h4>
            <div style="position: relative; height:300px;">
                <canvas id="trendChart"></canvas>
            </div>
        </div>
    </div>
</div>

<div class="row" style="display: flex; gap: 20px; padding: 0 30px; margin-bottom: 20px;">
    <!-- Pie Chart: Category (Always visible for context) -->
    <div class="col" style="flex: 1;">
        <div class="card" style="height: 100%; padding: 20px;">
            <h4 style="margin-top:0; color:#555;">🍰 Sales by Category (Distribution)</h4>
            <div style="position: relative; height:250px; display:flex; justify-content:center;">
                <canvas id="categoryChart"></canvas>
            </div>
        </div>
    </div>
    
    <!-- Bar Chart: Top Products (Filtered) -->
    <div class="col" style="flex: 1;">
        <div class="card" style="height: 100%; padding: 20px;">
            <h4 style="margin-top:0; color:#555;">🏆 Top 5 Best Selling Items</h4>
            <div style="position: relative; height:250px;">
                <canvas id="productChart"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Smart Insight Section (Bottom) -->
<div class="row" style="padding: 0 30px; margin-bottom: 20px;">
    <div class="alert alert-info" style="width: 100%; background-color: #e0f7fa; color: #006064; border: 1px solid #b2ebf2; padding: 15px; border-radius: 8px;">
        <?php echo $insight_text; ?>
    </div>
</div>

<!-- Chart.js Library & Config -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    // 1. TREND CHART (Line) - Single Series (Filtered or Total)
    new Chart(document.getElementById('trendChart'), {
        type: 'line',
        data: {
            labels: <?php echo $trend_labels; ?>,
            datasets: [{
                label: 'Revenue (RM)',
                data: <?php echo $trend_values; ?>,
                borderColor: '#0B6623',
                backgroundColor: 'rgba(11, 102, 35, 0.1)',
                borderWidth: 3,
                tension: 0.3,
                fill: true,
                pointRadius: 4,
                pointBackgroundColor: '#EDC001'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { 
                legend: { display: false },
                tooltip: { 
                    callbacks: { label: function(c) { return 'RM ' + c.parsed.y.toFixed(2); } }
                }
            },
            scales: { y: { beginAtZero: true } }
        }
    });

    // 2. CATEGORY CHART (Pie)
    new Chart(document.getElementById('categoryChart'), {
        type: 'pie',
        data: {
            labels: <?php echo $js_cat_labels; ?>,
            datasets: [{
                data: <?php echo $js_cat_values; ?>,
                backgroundColor: [
                    '#0d6efd', '#198754', '#ffc107', '#0dcaf0', '#d63384', '#6610f2'
                ],
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: 'right' } }
        }
    });

    // 3. PRODUCT CHART (Bar)
    new Chart(document.getElementById('productChart'), {
        type: 'bar',
        data: {
            labels: <?php echo $js_prod_labels; ?>,
            datasets: [{
                label: 'Units Sold',
                data: <?php echo $js_prod_values; ?>,
                backgroundColor: '#EDC001',
                borderRadius: 5
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            indexAxis: 'y', // Horizontal Bar Chart
            plugins: { legend: { display: false } },
             scales: { x: { beginAtZero: true } }
        }
    });
</script>



<div class="table-container">
    <table>
        <thead>
            <tr>
                <th>Date</th>
                <th>Reference</th>
                <th>Staff</th>
                <th>Amount</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($sales as $s): ?>
            <tr>
                <td><?php echo date('d M Y H:i', strtotime($s['created_at'])); ?></td>
                <td><?php echo htmlspecialchars($s['reference_no']); ?></td>
                <td><?php echo htmlspecialchars($s['full_name']); ?></td>
                <td><?php echo formatPrice($s['total_amount']); ?></td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($sales)): ?>
                <tr><td colspan="4" style="text-align:center;">No sales found for this period.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
