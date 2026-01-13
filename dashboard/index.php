<?php
// dashboard/index.php
require_once __DIR__ . '/../includes/header.php';

// Fetch Metrics
$total_products = $pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
$low_stock = $pdo->query("SELECT COUNT(*) FROM products WHERE stock_quantity <= low_stock_threshold")->fetchColumn();
$total_value = $pdo->query("SELECT SUM(stock_quantity * price_cost) FROM products")->fetchColumn();
$recent_transactions = $pdo->query("
    SELECT t.*, u.full_name 
    FROM transactions t 
    JOIN users u ON t.user_id = u.id 
    ORDER BY t.created_at DESC LIMIT 5
")->fetchAll();
?>

<div class="dashboard-grid">
    <div class="card">
        <div>
            <div class="card-icon"><i class="fas fa-boxes"></i></div>
            <div class="card-title">Total Products</div>
            <div class="card-value"><?php echo number_format($total_products); ?></div>
        </div>
    </div>
    <div class="card">
        <div>
            <div class="card-icon"><i class="fas fa-exclamation-triangle" style="color: #ef476f;"></i></div>
            <div class="card-title">Low Stock Alerts</div>
            <div class="card-value" style="color: #ef476f;"><?php echo number_format($low_stock); ?></div>
        </div>
    </div>
    <div class="card">
        <div>
            <div class="card-icon"><i class="fas fa-wallet"></i></div>
            <div class="card-title">Inventory Value</div>
            <div class="card-value"><?php echo formatPrice($total_value); ?></div>
        </div>
    </div>
</div>

<div class="table-container">
    <h3 style="margin-bottom: 20px;">Recent Transactions</h3>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Type</th>
                <th>User</th>
                <th>Ref No</th>
                <th>Amount</th>
                <th>Date</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($recent_transactions as $t): ?>
            <tr>
                <td>#<?php echo $t['id']; ?></td>
                <td>
                    <span class="status-badge <?php echo $t['type'] == 'in' ? 'status-in' : 'status-out'; ?>">
                        <?php echo strtoupper($t['type']); ?>
                    </span>
                </td>
                <td><?php echo htmlspecialchars($t['full_name']); ?></td>
                <td><?php echo htmlspecialchars($t['reference_no']); ?></td>
                <td><?php echo formatPrice($t['total_amount']); ?></td>
                <td><?php echo date('d M Y H:i', strtotime($t['created_at'])); ?></td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($recent_transactions)): ?>
                <tr><td colspan="6" style="text-align:center;">No recent transactions.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
