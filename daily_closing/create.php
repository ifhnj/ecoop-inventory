<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/../includes/header.php';
requireRole(['admin', 'staff']);

$today = date('Y-m-d');

// Prevent Duplicate Closing
$stmt = $pdo->prepare("SELECT id FROM daily_sales_log WHERE date = ?");
$stmt->execute([$today]);
if ($stmt->fetch()) {
    echo "<script>alert('Shop is already closed for today!'); window.location='index.php';</script>";
    exit;
}

// 1. Calculate Today's Sales
// We join transaction_items -> products -> categories to differentiate
$sql = "SELECT 
            SUM(ti.quantity * ti.unit_price) as subtotal,
            c.name as category_name
        FROM transactions t
        JOIN transaction_items ti ON t.id = ti.transaction_id
        JOIN products p ON ti.product_id = p.id
        JOIN categories c ON p.category_id = c.id
        WHERE DATE(t.created_at) = ? AND t.status = 'completed' AND t.type = 'out'
        GROUP BY c.name";

$stmt = $pdo->prepare($sql);
$stmt->execute([$today]);
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);

$total_sales = 0;
$sales_photostat = 0;
$sales_goods = 0;

foreach ($results as $row) {
    $amount = (float)$row['subtotal'];
    $total_sales += $amount;
    
    // Check if category indicates service/photostat
    if (stripos($row['category_name'], 'Service') !== false || stripos($row['category_name'], 'Fotostat') !== false || stripos($row['category_name'], 'Perkhidmatan') !== false) {
        $sales_photostat += $amount;
    } else {
        $sales_goods += $amount;
    }
}

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Capture User Inputs (Allowing manual override)
    $sales_goods_input = isset($_POST['sales_goods']) ? (float)$_POST['sales_goods'] : 0.00;
    $sales_photostat_input = isset($_POST['sales_photostat']) ? (float)$_POST['sales_photostat'] : 0.00;
    
    // Recalculate Total based on User Input
    $total_sales_input = $sales_goods_input + $sales_photostat_input;

    $salary_taken = isset($_POST['salary_taken']) ? 30.00 : 0.00;
    $notes = $_POST['notes'];
    
    // Save the User's Values (Not the system calculated ones)
    $stmt = $pdo->prepare("INSERT INTO daily_sales_log (user_id, date, total_sales, sales_goods, sales_photostat, salary_taken, notes) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$_SESSION['user_id'], $today, $total_sales_input, $sales_goods_input, $sales_photostat_input, $salary_taken, $notes]);
    
    echo "<script>alert('Thank you! Record has been saved.'); window.location='index.php';</script>";
    exit;
}
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6">
            
            <div class="card border-0 shadow-sm" style="border-radius: 12px;">
                <!-- Header Removed -->

                <div class="card-body p-4">
                    <!-- Clean Corporate/Receipt Style CSS -->
                    <style>
                        .receipt-row {
                            display: flex;
                            justify-content: space-between;
                            align-items: center;
                            padding: 1rem 0;
                            border-bottom: 1px dashed #e2e8f0;
                        }
                        .receipt-row:last-child {
                            border-bottom: none;
                        }
                        .receipt-label {
                            font-size: 0.95rem;
                            color: #64748b;
                            font-weight: 500;
                        }
                        .receipt-value {
                            font-size: 1.1rem;
                            font-weight: 700;
                            color: #1e293b;
                            font-family: 'Segoe UI', monospace;
                        }
                        .total-row {
                            background-color: #f8fafc;
                            border-radius: 12px;
                            padding: 1.5rem;
                            margin-top: 1rem;
                            border: 1px solid #e2e8f0;
                        }
                        .btn-submit {
                            transition: transform 0.2s;
                        }
                        .btn-submit:hover {
                            transform: translateY(-2px);
                        }
                    </style>

                    <?php 
                        // Fetch detailed transactions for this day
                        $sql_trans = "SELECT t.id, t.created_at, t.total_amount, COUNT(ti.id) as item_count
                                      FROM transactions t
                                      JOIN transaction_items ti ON t.id = ti.transaction_id
                                      WHERE DATE(t.created_at) = ? AND t.status = 'completed' AND t.type = 'out'
                                      GROUP BY t.id
                                      ORDER BY t.created_at DESC";
                        $stmt_trans = $pdo->prepare($sql_trans);
                        $stmt_trans->execute([$today]);
                        $daily_transactions = $stmt_trans->fetchAll(PDO::FETCH_ASSOC);
                    ?>

                    <form method="POST" id="closingForm">
                        
                        <!-- Header Context -->
                        <div class="text-center mb-4 pt-2">
                            <h4 class="fw-bold text-dark mb-1">Sales Summary</h4>
                            <p class="text-muted small text-uppercase" style="letter-spacing: 1px;"><?php echo date('d F Y', strtotime($today)); ?></p>
                        </div>

                        <!-- 1. The Numbers (Receipt Style) -->
                        <div class="mb-4">
                            <!-- Items -->
                            <div class="receipt-row">
                                <div class="d-flex align-items-center">
                                    <i class="fas fa-shopping-cart text-secondary me-3" style="width: 20px; text-align: center;"></i>
                                    <span class="receipt-label">Shop Sales (Retail)</span>
                                </div>
                                <input type="number" step="0.01" name="sales_goods" id="input_goods" class="form-control text-end fw-bold" style="width: 150px; border: 1px solid #ccc;" value="<?php echo number_format($sales_goods, 2, '.', ''); ?>" oninput="calculateTotal()">
                            </div>

                            <div class="receipt-row">
                                <div class="d-flex align-items-center">
                                    <i class="fas fa-print text-secondary me-3" style="width: 20px; text-align: center;"></i>
                                    <span class="receipt-label">Photostat Services</span>
                                </div>
                                <input type="number" step="0.01" name="sales_photostat" id="input_photostat" class="form-control text-end fw-bold" style="width: 150px; border: 1px solid #ccc;" value="<?php echo number_format($sales_photostat, 2, '.', ''); ?>" oninput="calculateTotal()">
                            </div>

                            <!-- Total -->
                            <div class="total-row d-flex justify-content-between align-items-center mb-4">
                                <div>
                                    <h6 class="mb-0 text-muted text-uppercase small fw-bold" style="letter-spacing: 1px;">Grand Total</h6>
                                    <div class="small text-muted">Cash Collection Today</div>
                                </div>
                                <h1 class="mb-0 fw-bolder text-primary">RM <span id="display_total"><?php echo number_format($total_sales, 2); ?></span></h1>
                            </div>
                            
                            <script>
                                function calculateTotal() {
                                    let goods = parseFloat(document.getElementById('input_goods').value) || 0;
                                    let photo = parseFloat(document.getElementById('input_photostat').value) || 0;
                                    let total = goods + photo;
                                    document.getElementById('display_total').innerText = total.toFixed(2);
                                }
                            </script>

                             <!-- Transaction Logs (Collapsible) -->
                            <div class="mb-4">
                                <a class="btn btn-outline-secondary btn-sm w-100 rounded-3 border-dashed" data-bs-toggle="collapse" href="#transactionLogs" role="button" aria-expanded="false" aria-controls="transactionLogs" style="border-style: dashed !important;">
                                    <i class="fas fa-list-ul me-2"></i> View Transaction List (<?php echo count($daily_transactions); ?>)
                                </a>
                                <div class="collapse mt-3" id="transactionLogs">
                                    <div class="card card-body bg-light border-0 p-2 rounded-3">
                                        <?php if(empty($daily_transactions)): ?>
                                            <div class="text-center text-muted small p-2">No transactions today.</div>
                                        <?php else: ?>
                                            <div class="table-responsive">
                                                <table class="table table-sm table-borderless mb-0 small">
                                                    <thead class="text-muted border-bottom">
                                                        <tr>
                                                            <th>Time</th>
                                                            <th>Item</th>
                                                            <th class="text-end">Amount</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        <?php foreach($daily_transactions as $dt): ?>
                                                        <tr class="border-bottom border-light">
                                                            <td class="text-secondary"><?php echo date('h:i A', strtotime($dt['created_at'])); ?></td>
                                                            <td><?php echo $dt['item_count']; ?> item</td>
                                                            <td class="text-end fw-bold text-dark">RM <?php echo number_format($dt['total_amount'], 2); ?></td>
                                                        </tr>
                                                        <?php endforeach; ?>
                                                    </tbody>
                                                </table>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- 2. Staff Salary (Clean Row) -->
                        <div class="mb-4 py-3 border-top border-bottom">
                            <div class="d-flex align-items-center justify-content-between">
                                <div class="d-flex align-items-center">
                                    <!-- Clean Icon without background -->
                                    <i class="fas fa-hand-holding-usd fa-lg text-dark me-3"></i>
                                    <div>
                                        <span class="d-block fw-bold text-dark">Take Salary (RM 30)</span>
                                        <small class="text-muted">Tick if cash taken today</small>
                                    </div>
                                </div>
                                <div class="form-check form-switch mb-0">
                                    <input class="form-check-input" type="checkbox" id="salaryCheck" name="salary_taken" value="1" style="width: 3rem; height: 1.6rem; cursor: pointer;">
                                </div>
                            </div>
                        </div>

                        <!-- 3. Notes -->
                        <div class="mb-4">
                            <label class="form-label fw-bold small text-secondary">Additional Notes</label>
                            <textarea name="notes" class="form-control bg-light border-0 text-dark" rows="2" placeholder="Example: Short change return..." style="border-radius: 8px;"></textarea>
                        </div>
                        
                        <!-- 4. Verification -->
                        <div class="mb-4 p-3 bg-white rounded-3 d-flex align-items-start border">
                             <input class="form-check-input mt-1 me-3" type="checkbox" required id="certifyCheck" style="min-width: 1.2rem; min-height: 1.2rem; cursor: pointer;">
                             <div>
                                 <label class="form-check-label fw-bold text-dark small" for="certifyCheck" style="cursor: pointer;">
                                     Officer Verification
                                 </label>
                                 <div class="small text-muted lh-sm mt-1">
                                     I, <strong class="text-dark"><?php echo htmlspecialchars($_SESSION['full_name'] ?? 'Staff'); ?></strong>, certify that this report is true and correct.
                                 </div>
                             </div>
                        </div>

                        <!-- Action -->
                        <div class="d-grid">
                            <button type="submit" class="btn btn-dark py-3 rounded-3 fw-bold shadow-sm btn-submit" style="letter-spacing: 0.5px;">
                                SUBMIT REPORT
                            </button>
                            <a href="index.php" class="btn btn-link text-decoration-none text-muted mt-2 small">Return to Dashboard</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
