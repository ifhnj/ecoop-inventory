<?php
require_once __DIR__ . '/../includes/header.php';
requireRole(['admin', 'staff']); // Both can access

// PREVENTIVE FIX: Ensure table exists
try {
    $pdo->query("SELECT 1 FROM daily_sales_log LIMIT 1");
} catch (Exception $e) {
    // ... create table code ...
}



// Handle Closing Action Logic (Check if already closed today)
$today = date('Y-m-d');
$stmt = $pdo->prepare("SELECT * FROM daily_sales_log WHERE date = ?");
$stmt->execute([$today]);
$existing_close = $stmt->fetch();

// Fetch Live Sales Data for TODAY
$sql_today = "SELECT 
            SUM(ti.quantity * ti.unit_price) as subtotal,
            c.name as category_name
        FROM transactions t
        JOIN transaction_items ti ON t.id = ti.transaction_id
        JOIN products p ON ti.product_id = p.id
        JOIN categories c ON p.category_id = c.id
        WHERE DATE(t.created_at) = CURDATE() AND t.status = 'completed' AND t.type = 'out'
        GROUP BY c.name";

$live_sales = $pdo->query($sql_today)->fetchAll(PDO::FETCH_ASSOC);

$today_total = 0;
$today_goods = 0;
$today_photostat = 0;

foreach ($live_sales as $row) {
    $amount = (float)$row['subtotal'];
    $today_total += $amount;
    if (stripos($row['category_name'], 'Service') !== false || stripos($row['category_name'], 'Fotostat') !== false || stripos($row['category_name'], 'Perkhidmatan') !== false) {
        $today_photostat += $amount;
    } else {
        $today_goods += $amount;
    }
}

$can_close = !$existing_close;

// Fetch History
$stmt = $pdo->query("SELECT d.*, u.full_name FROM daily_sales_log d LEFT JOIN users u ON d.user_id = u.id ORDER BY d.date DESC LIMIT 30");
$history = $stmt->fetchAll();
?>

<div class="container-fluid px-4">
    
    <!-- Title Section -->
    <!-- Title Section -->
    <div class="d-flex align-items-center justify-content-between my-4">
        <div>
            <h2 class="fw-bold text-dark mb-0">Daily Closing Report</h2>
            <p class="text-muted mb-0">Daily sales records & staff salary logs.</p>
        </div>
        <div class="text-end">
            <span class="badge bg-light text-dark border px-3 py-2 rounded-pill fw-normal">
                <i class="far fa-calendar-alt me-2"></i> <?php echo date('d F Y'); ?>
            </span>
        </div>
    </div>



    <div class="row g-4">
        <!-- Main Action Section -->
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-bottom-0 pt-4 pb-0 px-4">
                    <h5 class="fw-bold mb-0">Today's Status</h5>
                </div>
                <div class="card-body p-4 d-flex flex-column justify-content-center">
                    <?php if ($can_close): ?>
                        <div class="text-center py-4">
                            <i class="fas fa-exclamation-circle text-warning fa-3x mb-3"></i>
                            <h4 class="fw-bold">Not Closed Yet</h4>
                            
                            <!-- Live Data Display -->
                            <div class="my-4 p-3 bg-light rounded text-start">
                                <h6 class="text-uppercase text-muted" style="font-size: 0.75rem;">Current Collection Today</h6>
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span>Shop Sales</span>
                                    <strong>RM <?php echo number_format($today_goods, 2); ?></strong>
                                </div>
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span>Photostat</span>
                                    <strong>RM <?php echo number_format($today_photostat, 2); ?></strong>
                                </div>
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span>Staff Salary</span>
                                    <strong class="text-danger">RM 30 (Upon Closing)</strong>
                                </div>
                                <div class="border-top pt-2 d-flex justify-content-between align-items-center">
                                    <span class="fw-bold">Grand Total</span>
                                    <strong class="fs-4 text-primary">RM <?php echo number_format($today_total, 2); ?></strong>
                                </div>
                            </div>

                            <p class="text-muted mb-4">Please submit the closing report before leaving.</p>
                            <a href="create.php" class="btn btn-dark w-100 py-2 rounded-3 fw-bold">
                                <i class="fas fa-lock me-2"></i> Close Shop Now
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-4">
                            <i class="fas fa-check-circle text-success fa-3x mb-3"></i>
                            <h4 class="fw-bold">Completed!</h4>
                            <p class="text-muted mb-4">Shop has been closed for today.</p>
                            
                            <div class="d-grid gap-2">
                                <button class="btn btn-success rounded-3 fw-bold disabled opacity-75">
                                    Report Submitted
                                </button>
                                <!-- Edit Button available for Today's Report -->
                                <?php if($existing_close['date'] === date('Y-m-d')): ?>
                                    <a href="edit.php?id=<?php echo $existing_close['id']; ?>" class="btn btn-outline-warning btn-sm border-0 fw-bold text-uppercase mt-2">
                                        <i class="fas fa-edit me-1"></i> Update Report
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- History Section (Admin Only) -->
        <?php if ($_SESSION['role'] === 'admin'): ?>
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-bottom py-3 px-4">
                    <h5 class="fw-bold mb-0">Previous Records</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="bg-light">
                                <tr>
                                    <th class="px-4 py-3 text-uppercase small text-muted font-weight-bold border-0">Date</th>
                                    <th class="py-3 text-uppercase small text-muted font-weight-bold border-0">Officer</th>
                                    <th class="py-3 text-end text-uppercase small text-muted font-weight-bold border-0">Sales</th>
                                    <th class="px-4 py-3 text-center text-uppercase small text-muted font-weight-bold border-0">Salary</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($history)): ?>
                                    <tr>
                                        <td colspan="4" class="text-center py-5 text-muted">No records found.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($history as $h): ?>
                                    <tr>
                                        <td class="px-4 py-3">
                                            <span class="fw-bold text-dark"><?php echo date('d M Y', strtotime($h['date'])); ?></span>
                                            <div class="small text-muted"><?php echo date('l', strtotime($h['date'])); ?></div>
                                        </td>
                                        <td class="py-3">
                                            <span class="fw-bold text-dark"><?php echo htmlspecialchars($h['full_name']); ?></span>
                                        </td>
                                        <td class="py-3 text-end font-monospace fw-bold">
                                            RM <?php echo number_format($h['total_sales'], 2); ?>
                                        </td>
                                        <td class="px-4 py-3 text-center">
                                            <?php if($h['salary_taken'] > 0): ?>
                                                <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 rounded-pill">Taken</span>
                                            <?php else: ?>
                                                <span class="text-muted small">-</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
