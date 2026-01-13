<?php
// admin/dashboard_new.php
require_once __DIR__ . '/../includes/header.php';

// Only Admin
if ($_SESSION['role'] !== 'admin') {
    redirect('../dashboard/index.php');
}

// Fetch Admin Stats
$total_users = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$total_suppliers = $pdo->query("SELECT COUNT(*) FROM suppliers")->fetchColumn();
$pending_transactions = $pdo->query("SELECT COUNT(*) FROM transactions WHERE delivery_status != 'delivered' AND delivery_status != 'completed' AND delivery_status != 'cancelled'")->fetchColumn();
$total_sales_today = $pdo->query("SELECT SUM(total_amount) FROM transactions WHERE DATE(created_at) = CURDATE() AND type='out'")->fetchColumn();

// Recent Activities
$recent_tx = $pdo->query("
    SELECT t.*, u.full_name, u.role 
    FROM transactions t 
    JOIN users u ON t.user_id = u.id 
    ORDER BY t.created_at DESC LIMIT 5
")->fetchAll();
?>

<div class="row mb-4">
    <div class="col-12">
        <h2>👑 Admin Dashboard <small class="text-muted fs-6">(v2.0 New Layout)</small></h2>
        <p class="text-muted">System Overview & Management</p>
    </div>
</div>

<!-- Admin Stats Grid -->
<div class="dashboard-grid">
    <div class="card bg-primary text-white">
        <div>
            <div class="card-icon" style="color: rgba(255,255,255,0.7);"><i class="fas fa-users"></i></div>
            <div class="card-title text-white">Total Users</div>
            <div class="card-value text-white"><?php echo number_format($total_users); ?></div>
        </div>
    </div>
    <div class="card bg-success text-white">
        <div>
            <div class="card-icon" style="color: rgba(255,255,255,0.7);"><i class="fas fa-truck"></i></div>
            <div class="card-title text-white">Suppliers</div>
            <div class="card-value text-white"><?php echo number_format($total_suppliers); ?></div>
        </div>
    </div>
    <div class="card bg-warning text-dark">
        <div>
            <div class="card-icon" style="color: rgba(0,0,0,0.3);"><i class="fas fa-clock"></i></div>
            <div class="card-title text-dark">Active Orders</div>
            <div class="card-value text-dark"><?php echo number_format($pending_transactions); ?></div>
        </div>
    </div>
    <div class="card bg-info text-white">
        <div>
            <div class="card-icon" style="color: rgba(255,255,255,0.7);"><i class="fas fa-chart-line"></i></div>
            <div class="card-title text-white">Sales Today</div>
            <div class="card-value text-white"><?php echo formatPrice($total_sales_today ?? 0); ?></div>
        </div>
    </div>
</div>

<div class="row mt-4">
    <!-- Quick Actions -->
    <div class="col-md-4">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white py-3 d-flex align-items-center" style="min-height: 65px;">
                <h5 class="mb-0 text-dark fw-bold"><i class="fas fa-th-large text-primary me-2"></i>Admin Shortcuts</h5>
            </div>
            <div class="card-body p-4">
                <style>
                    /* CUSTOM STYLE FOR SHORTCUTS TO BYPASS GLOBAL.CSS CONFLICTS */
                    .shortcut-container {
                        display: grid;
                        grid-template-columns: 1fr 1fr;
                        gap: 20px;
                    }
                    .shortcut-box {
                        display: flex;
                        flex-direction: column;
                        align-items: center;
                        justify-content: center;
                        padding: 25px;
                        background-color: #ffffff;
                        border-radius: 16px; /* Matches Global Border Radius */
                        box-shadow: 0 4px 10px rgba(0,0,0,0.03);
                        border: 1px solid #f1f3f5;
                        text-decoration: none !important; /* Force remove underline */
                        transition: all 0.3s ease;
                        position: relative;
                        overflow: hidden;
                    }
                    .shortcut-box:hover {
                        transform: translateY(-5px);
                        box-shadow: 0 15px 30px rgba(0,0,0,0.08); /* Deeper shadow on hover */
                        border-color: transparent;
                    }
                    .shortcut-box h6 {
                        font-weight: 700;
                        font-size: 1rem;
                        color: #1f2937; /* Gray 800 */
                        margin-top: 15px;
                        margin-bottom: 5px;
                    }
                    .shortcut-box span {
                        font-size: 0.8rem;
                        color: #6b7280; /* Gray 500 */
                    }
                    
                    /* Variable Colors per item */
                    .shortcut-box.users:hover { border-bottom: 4px solid #0d6efd; }
                    .shortcut-box.suppliers:hover { border-bottom: 4px solid #198754; }
                    .shortcut-box.reports:hover { border-bottom: 4px solid #0dcaf0; }
                    .shortcut-box.inventory:hover { border-bottom: 4px solid #ffc107; }

                    .icon-bg {
                        width: 60px;
                        height: 60px;
                        border-radius: 50%;
                        display: flex;
                        align-items: center;
                        justify-content: center;
                        font-size: 1.5rem;
                        transition: transform 0.3s ease;
                    }
                    .shortcut-box:hover .icon-bg {
                        transform: scale(1.1) rotate(5deg);
                    }
                </style>

                <div class="shortcut-container">
                    <!-- Users -->
                    <a href="users.php" class="shortcut-box users">
                        <div class="icon-bg" style="background-color: #e7f1ff; color: #0d6efd;">
                            <i class="fas fa-user-shield"></i>
                        </div>
                        <h6>Users</h6>
                        <span>Manage Accounts</span>
                    </a>
                    
                    <!-- Suppliers -->
                    <a href="../suppliers/index.php" class="shortcut-box suppliers">
                        <div class="icon-bg" style="background-color: #e6f6ee; color: #198754;">
                            <i class="fas fa-truck"></i>
                        </div>
                        <h6>Suppliers</h6>
                        <span>Vendor List</span>
                    </a>
                    
                    <!-- Reports -->
                    <a href="../reports/index.php" class="shortcut-box reports">
                        <div class="icon-bg" style="background-color: #dcfce7; color: #0dcaf0; background-color: #e0faff;">
                            <i class="fas fa-file-invoice-dollar"></i>
                        </div>
                        <h6>Reports</h6>
                        <span>View Analytics</span>
                    </a>
                    
                    <!-- Inventory -->
                    <a href="../inventory/index.php" class="shortcut-box inventory">
                        <div class="icon-bg" style="background-color: #fff3cd; color: #856404;">
                            <i class="fas fa-boxes"></i>
                        </div>
                        <h6>Inventory</h6>
                        <span>Check Stock</span>
                    </a>
                </div>
            </div>
        </div>
        <style>
            .card-hover { transition: all 0.3s ease; }
            .card-hover:hover { 
                transform: translateY(-5px); 
                background: #f8f9fa; /* Light grey on hover */
                border-color: var(--primary-color) !important;
                box-shadow: 0 5px 15px rgba(0,0,0,0.05) !important;
            }
            .icon-shape { font-size: 1.2rem; }
        </style>
    </div>

    <!-- System Log / Recent Transactions -->
    <div class="col-md-8">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center" style="min-height: 65px;">
                <h5 class="mb-0"><i class="fas fa-list-alt me-2"></i>Recent System Activity</h5>
                <a href="../transactions/index.php" class="btn btn-sm btn-outline-primary">View All</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0 align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Time</th>
                            <th>User</th>
                            <th>Action / Type</th>
                            <th>Ref No</th>
                            <th class="text-end">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_tx as $t): ?>
                        <tr>
                            <td><small class="text-muted"><?php echo date('H:i', strtotime($t['created_at'])); ?></small></td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <div class="user-avatar-sm me-2" style="width:24px; height:24px; font-size:10px;"><?php echo strtoupper(substr($t['full_name'],0,1)); ?></div>
                                    <?php echo htmlspecialchars($t['full_name']); ?>
                                </div>
                            </td>
                            <td>
                                <?php if($t['type'] == 'in'): ?>
                                    <span class="badge bg-success-subtle text-success">Purchase Order</span>
                                <?php elseif($t['type'] == 'out'): ?>
                                    <span class="badge bg-danger-subtle text-danger">Stock Out</span>
                                <?php elseif($t['type'] == 'return_out'): ?>
                                    <span class="badge bg-warning-subtle text-warning">Return</span>
                                <?php else: ?>
                                    <span class="badge bg-light text-dark"><?php echo $t['type']; ?></span>
                                <?php endif; ?>
                            </td>
                            <td><span class="font-monospace text-muted"><?php echo $t['reference_no']; ?></span></td>
                            <td class="text-end fw-bold"><?php echo formatPrice($t['total_amount']); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
