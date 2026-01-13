<?php
require_once __DIR__ . '/../includes/header.php';
requireRole(['admin', 'staff']);

// 1. Handle Filter & Sort Inputs
$filter = $_GET['filter'] ?? 'all';
$sort = $_GET['sort'] ?? 'newest';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 50; // Items per page
$offset = ($page - 1) * $limit;

// 2. Build Query Conditions
$where = "";
if ($filter == '7days') {
    $where = "WHERE t.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
} elseif ($filter == 'month') {
    $where = "WHERE t.created_at >= DATE_SUB(NOW(), INTERVAL 1 MONTH)";
} elseif ($filter == '6months') {
    $where = "WHERE t.created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)";
} elseif ($filter == 'year') {
    $where = "WHERE t.created_at >= DATE_SUB(NOW(), INTERVAL 1 YEAR)";
}

$order = $sort == 'oldest' ? 'ASC' : 'DESC';

// 3. Get Total Count (For Pagination)
$count_sql = "SELECT COUNT(*) FROM transactions t $where";
$total_rows = $pdo->query($count_sql)->fetchColumn();
$total_pages = ceil($total_rows / $limit);

// 4. Get Data
$sql = "SELECT t.*, u.full_name 
        FROM transactions t 
        JOIN users u ON t.user_id = u.id 
        $where
        ORDER BY t.created_at $order
        LIMIT $limit OFFSET $offset";
$transactions = $pdo->query($sql)->fetchAll();
?>

<div class="header-title" style="margin-bottom: 20px; padding: 0 30px; display: flex; justify-content: space-between; align-items: center;">
    <h2>Transaction History</h2>
    
    <form method="GET" style="display: flex; align-items: center; gap: 10px;">
        <label>Filter:</label>
        <select name="filter" class="form-control" onchange="this.form.submit()" style="padding: 8px; border-radius: 8px; border: 1px solid #ccc;">
            <option value="all" <?php echo $filter == 'all' ? 'selected' : ''; ?>>All Time</option>
            <option value="7days" <?php echo $filter == '7days' ? 'selected' : ''; ?>>Last 7 Days</option>
            <option value="month" <?php echo $filter == 'month' ? 'selected' : ''; ?>>Last Month</option>
            <option value="6months" <?php echo $filter == '6months' ? 'selected' : ''; ?>>Last 6 Months</option>
            <option value="year" <?php echo $filter == 'year' ? 'selected' : ''; ?>>Last Year</option>
        </select>

        <label style="margin-left: 10px;">Sort:</label>
        <select name="sort" class="form-control" onchange="this.form.submit()" style="padding: 8px; border-radius: 8px; border: 1px solid #ccc;">
            <option value="newest" <?php echo $sort == 'newest' ? 'selected' : ''; ?>>Newest First</option>
            <option value="oldest" <?php echo $sort == 'oldest' ? 'selected' : ''; ?>>Oldest First</option>
        </select>
    </form>
</div>

<div class="table-container">
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Date</th>
                <th>Type</th>
                <th>Reference</th>
                <th>User</th>
                <th>Total Amount</th>
                <th>Notes</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($transactions)): ?>
                <tr><td colspan="7" style="text-align:center;">No transactions found.</td></tr>
            <?php else: ?>
                <?php foreach ($transactions as $t): ?>
                <tr>
                    <td>#<?php echo $t['id']; ?></td>
                    <td><?php echo date('d M Y H:i', strtotime($t['created_at'])); ?></td>
                    <td>
                        <?php 

                        $t_label = strtoupper($t['type']);
                        $t_class = 'status-out';

                        if ($t['type'] == 'in') {
                            if (strpos($t['notes'], 'Opening Balance') !== false) {
                                $t_label = 'Opening Balance';
                                $t_class = 'status-in'; // Green/Positive
                            } else {
                                $t_label = 'Stock In';
                                $t_class = 'status-in';
                            }
                        } elseif ($t['type'] == 'out') {
                            $t_label = 'Sale';
                            $t_class = 'status-out';
                        } elseif ($t['type'] == 'return_out') {
                            $t_label = 'Return to Supplier';
                            $t_class = 'status-out';
                        } elseif ($t['type'] == 'adjustment') { // If you have this type
                            $t_label = 'Adjustment';
                             $t_class = 'status-out'; // Or neutral
                        }
                        ?>
                        <span class="status-badge <?php echo $t_class; ?>">
                            <?php echo $t_label; ?>
                        </span>
                    </td>
                    <td><?php echo htmlspecialchars($t['reference_no']); ?></td>
                    <td><?php echo htmlspecialchars($t['full_name']); ?></td>
                    <td><?php echo formatPrice($t['total_amount']); ?></td>
                    <td><?php echo htmlspecialchars($t['notes']); ?></td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
    
    <!-- Pagination -->
    <?php if ($total_pages > 1): ?>
    <div style="margin-top: 20px; display: flex; justify-content: center; gap: 5px;">
        <?php 
        // Helper to build URL
        function pageUrl($p) {
            global $filter, $sort;
            return "?filter=$filter&sort=$sort&page=$p";
        }
        ?>
        
        <?php if ($page > 1): ?>
            <a href="<?php echo pageUrl(1); ?>" class="btn btn-sm btn-secondary">&laquo; First</a>
            <a href="<?php echo pageUrl($page - 1); ?>" class="btn btn-sm btn-secondary">Prev</a>
        <?php endif; ?>
        
        <span style="padding: 8px 12px; background: #e5e7eb; border-radius: 4px;">
            Page <?php echo $page; ?> of <?php echo $total_pages; ?>
        </span>
        
        <?php if ($page < $total_pages): ?>
            <a href="<?php echo pageUrl($page + 1); ?>" class="btn btn-sm btn-secondary">Next</a>
            <a href="<?php echo pageUrl($total_pages); ?>" class="btn btn-sm btn-secondary">Last &raquo;</a>
        <?php endif; ?>
    </div>
    <div style="text-align: center; margin-top: 5px; color: #666; font-size: 0.9em;">
        Total Records: <?php echo number_format($total_rows); ?>
    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
