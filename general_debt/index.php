<?php
require_once __DIR__ . '/../includes/header.php';
requireRole(['admin', 'staff']);

// PREVENTIVE FIX: Ensure tables exist
try {
    $pdo->query("SELECT 1 FROM debtors LIMIT 1");
} catch (Exception $e) {
    // Table missing, create it
    $pdo->exec("CREATE TABLE IF NOT EXISTS debtors (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(255) NOT NULL,
        type ENUM('student', 'teacher', 'staff', 'other') NOT NULL DEFAULT 'student',
        reference_info VARCHAR(255),
        phone VARCHAR(50),
        credit_balance DECIMAL(10,2) DEFAULT 0.00,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
     $pdo->exec("CREATE TABLE IF NOT EXISTS general_debts (
        id INT AUTO_INCREMENT PRIMARY KEY,
        debtor_id INT NOT NULL,
        description VARCHAR(255) NOT NULL,
        amount DECIMAL(10,2) NOT NULL,
        amount_paid DECIMAL(10,2) DEFAULT 0.00,
        is_paid TINYINT(1) DEFAULT 0,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (debtor_id) REFERENCES debtors(id) ON DELETE CASCADE
    )");
}

// Filter Logic
$search = $_GET['search'] ?? '';

// Query Debtors with Outstanding Balance (Calculated)
$sql = "SELECT d.*, 
        SUM(gd.amount - gd.amount_paid) as current_debt 
        FROM debtors d 
        LEFT JOIN general_debts gd ON d.id = gd.debtor_id 
        WHERE 1=1";

$params = [];
if ($search) {
    $sql .= " AND (d.name LIKE ? OR d.reference_info LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$sql .= " GROUP BY d.id ORDER BY d.name";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$debtors = $stmt->fetchAll();

// Calculate Grand Total
$grand_total = 0;
foreach ($debtors as $d) {
    if ($d['current_debt'] > 0) $grand_total += $d['current_debt'];
}
?>

<div class="row">
    <div class="col-md-3">
        <!-- Stats Card -->
        <div class="card bg-gradient-primary text-white text-center p-4 shadow mb-4" style="background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%); border:none; border-radius: 15px;">
            <h6 class="text-uppercase" style="letter-spacing:1px; font-size: 0.75rem; opacity: 0.9;">Total Outstanding</h6>
            <h2 class="mb-0 fw-bold display-6">RM <?php echo number_format($grand_total, 2); ?></h2>
        </div>

        <div class="card shadow-sm border-0" style="border-radius: 12px;">
            <div class="card-body">
                <h6 class="fw-bold text-muted mb-3"><i class="fas fa-search me-2"></i> Find Debtor</h6>
                <form method="GET">
                    <div class="input-group">
                        <input type="text" name="search" class="form-control" placeholder="Name or Class..." value="<?php echo htmlspecialchars($search); ?>">
                        <button class="btn btn-primary"><i class="fas fa-search"></i></button>
                    </div>
                </form>
                <?php if($search): ?>
                    <a href="index.php" class="btn btn-sm btn-outline-secondary w-100 mt-2">Clear Search</a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-md-9">
        <div class="card shadow border-0" style="border-radius: 12px;">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h5 class="mb-0 fw-bold text-dark"><i class="fas fa-book-open text-primary me-2"></i> Buku Hutang (Runcit)</h5>
                <div>
                     <a href="create_debtor.php" class="btn btn-sm btn-success px-3 shadow-sm" style="border-radius: 20px;"><i class="fas fa-user-plus"></i> New Debtor</a>
                     <a href="add_debt.php" class="btn btn-sm btn-primary px-3 shadow-sm" style="border-radius: 20px;"><i class="fas fa-plus"></i> Add Debt</a>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light text-muted text-uppercase" style="font-size: 0.75rem; letter-spacing: 0.5px;">
                        <tr>
                            <th class="ps-4 py-3">Name</th>
                            <th>Type / Info</th>
                            <th>Current Debt</th>
                            <th class="text-end pe-4">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($debtors as $d): ?>
                        <tr style="cursor: pointer;" onclick="window.location='view_ledger.php?id=<?php echo $d['id']; ?>'">
                            <td class="ps-4">
                                <span class="fw-bold text-dark"><?php echo htmlspecialchars($d['name']); ?></span>
                            </td>
                            <td>
                                <?php if($d['type'] == 'student'): ?>
                                    <span class="badge bg-info text-dark border"><?php echo htmlspecialchars($d['reference_info']); ?></span>
                                    <small class="text-muted ms-1">(Student)</small>
                                <?php else: ?>
                                    <span class="badge bg-light text-dark border"><?php echo htmlspecialchars($d['reference_info'] ?: 'Teacher'); ?></span>
                                    <small class="text-muted ms-1">(<?php echo ucfirst($d['type']); ?>)</small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($d['current_debt'] > 0): ?>
                                    <span class="badge bg-danger bg-opacity-10 text-danger px-3 py-2 rounded-pill">
                                        RM <?php echo number_format($d['current_debt'], 2); ?>
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-success bg-opacity-10 text-success px-3 py-2 rounded-pill">
                                        <i class="fas fa-check"></i> Settled
                                    </span>
                                <?php endif; ?>
                                
                                <?php if ($d['credit_balance'] > 0): ?>
                                    <span class="badge bg-primary bg-opacity-10 text-primary px-3 py-2 rounded-pill ms-2">
                                        Credit: RM <?php echo number_format($d['credit_balance'], 2); ?>
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end pe-4">
                                <a href="view_ledger.php?id=<?php echo $d['id']; ?>" class="btn btn-sm btn-light text-primary rounded-circle shadow-sm" style="width:32px; height:32px; display:inline-flex; align-items:center; justify-content:center;">
                                    <i class="fas fa-chevron-right"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($debtors)): ?>
                             <tr><td colspan="4" class="text-center py-5 text-muted"><i class="fas fa-users-slash fa-3x mb-3 text-light"></i><br>No debtors found. Click "New Debtor" to start.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
