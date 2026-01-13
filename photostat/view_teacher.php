<?php
// photostat/view_teacher.php
require_once __DIR__ . '/../includes/header.php';
requireRole(['admin', 'staff']);

if (!isset($_GET['id'])) redirect('index.php');
$tid = $_GET['id'];

// Get Teacher Info
$stmt = $pdo->prepare("SELECT * FROM teachers WHERE id = ?");
$stmt->execute([$tid]);
$teacher = $stmt->fetch();

// AUTO-FIX: Ensure 'credit_balance' column exists to prevent crash
try {
    $pdo->query("SELECT credit_balance FROM teachers LIMIT 1");
} catch (Exception $e) {
    // Column missing, add it
    $pdo->exec("ALTER TABLE teachers ADD COLUMN credit_balance DECIMAL(10,2) DEFAULT 0.00 AFTER room_name");
}

// AUTO-FIX: Ensure no NULL values exist
$pdo->exec("UPDATE photostat_debts SET amount_paid = 0.00 WHERE amount_paid IS NULL");
$pdo->exec("UPDATE teachers SET credit_balance = 0.00 WHERE credit_balance IS NULL");

// Handle Payment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['pay_amount'])) {
    $pay_amount = (float)$_POST['pay_amount'];
    
    // Get all UNPAID debts ordered by date ASC (FIFO)
    $stmt = $pdo->prepare("SELECT * FROM photostat_debts WHERE teacher_id = ? AND (amount - amount_paid) > 0.001 ORDER BY created_at ASC");
    $stmt->execute([$tid]);
    $unpaid_debts = $stmt->fetchAll();
    
    $debts_found = count($unpaid_debts);
    $paid_count = 0;

    $remaining_payment = $pay_amount;
    
    try {
        $pdo->beginTransaction();
        
        // 1. Pay off existing debts
        foreach ($unpaid_debts as $debt) {
            if ($remaining_payment <= 0) break;
            
            $current_balance = $debt['amount'] - $debt['amount_paid'];
            
            if ($remaining_payment >= $current_balance) {
                // Fully pay off this record
                $pdo->prepare("UPDATE photostat_debts SET amount_paid = amount, is_paid = 1 WHERE id = ?")->execute([$debt['id']]);
                $remaining_payment -= $current_balance;
            } else {
                // Partial pay this record
                $pdo->prepare("UPDATE photostat_debts SET amount_paid = amount_paid + ? WHERE id = ?")->execute([$remaining_payment, $debt['id']]);
                $remaining_payment = 0;
            }
            $paid_count++;
        }

        // 2. If there is still money left, add to Credit Balance
        $credit_added = 0;
        if ($remaining_payment > 0) {
            $pdo->prepare("UPDATE teachers SET credit_balance = credit_balance + ? WHERE id = ?")->execute([$remaining_payment, $tid]);
            $credit_added = $remaining_payment;
            $credit_msg = " and RM " . number_format($remaining_payment, 2) . " added to credit balance";
        } else {
            $credit_msg = "";
        }
        
        $pdo->commit();
        
        // Detailed Debug Message
        $debug_msg = "Payment Processed:\\n";
        $debug_msg .= "- Paid RM " . number_format($pay_amount, 2) . "\\n";
        $debug_msg .= "- debts found: $debts_found\\n";
        $debug_msg .= "- debts updated: $paid_count\\n";
        $debug_msg .= "- credit added: RM " . number_format($credit_added, 2);

        echo "<script>alert('$debug_msg'); window.location='view_teacher.php?id=$tid';</script>";
        
    } catch (Exception $e) {
        $pdo->rollBack();
        echo "<script>alert('Error: " . $e->getMessage() . "');</script>";
    }
}

// Get Ledger Items
$stmt = $pdo->prepare("SELECT * FROM photostat_debts WHERE teacher_id = ? ORDER BY created_at DESC");
$stmt->execute([$tid]);
$debts = $stmt->fetchAll();

$total_balance = 0;
foreach ($debts as $d) {
    $total_balance += ($d['amount'] - $d['amount_paid']);
}
?>

<div class="row mb-5 justify-content-center">
    <!-- Header Card -->
    <div class="col-md-10">
        <div class="d-flex align-items-center mb-4">
            <a href="index.php?room=<?php echo urlencode($teacher['room_name']); ?>" class="btn btn-light rounded-circle shadow-sm me-3" style="width:40px; height:40px; display:flex; align-items:center; justify-content:center;">
                <i class="fas fa-arrow-left text-muted"></i>
            </a>
            <div>
                <h6 class="text-muted text-uppercase mb-0" style="font-size:0.75rem; letter-spacing:1px;"><?php echo htmlspecialchars($teacher['room_name']); ?></h6>
                <h2 class="fw-bold text-dark mb-0"><?php echo htmlspecialchars($teacher['name']); ?></h2>
            </div>
            <div class="ms-auto text-end">
                <small class="text-uppercase fw-bold text-muted" style="font-size:0.7rem;">Total Balance</small>
                <div class="display-6 fw-bold <?php echo $total_balance > 0 ? 'text-danger' : 'text-success'; ?>">
                    RM <?php echo number_format($total_balance, 2); ?>
                </div>
                <?php 
                $credit = isset($teacher['credit_balance']) ? $teacher['credit_balance'] : 0;
                if ($credit > 0): 
                ?>
                    <div class="text-primary fw-bold mt-1">
                        <i class="fas fa-coins"></i> Credit: RM <?php echo number_format($credit, 2); ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Payment Card (Always Visible now to allow Pre-payment) -->
        <div class="card border-0 shadow-sm mb-4" style="background: linear-gradient(to right, #ffffff, #f9fafb); border-radius: 12px; border-left: 5px solid #10b981 !important;">
            <div class="card-body p-4">
                <form method="POST" class="row g-3 align-items-end">
                    <div class="col-md-8">
                        <label class="fw-bold text-dark mb-2"><i class="fas fa-wallet text-success me-2"></i> Make a Payment / Deposit</label>
                        <div class="input-group input-group-lg">
                            <span class="input-group-text bg-white border-end-0 text-muted">RM</span>
                            <!-- Removed max attribute to allow overpayment -->
                            <input type="number" name="pay_amount" class="form-control border-start-0 ps-0" step="0.01" placeholder="0.00" required style="font-weight:600;">
                        </div>
                        <div class="form-text text-muted mt-2"><i class="fas fa-info-circle me-1"></i> Excess payment will be saved as <strong>Credit Balance</strong>.</div>
                    </div>
                    <div class="col-md-4 text-end">
                        <button type="submit" class="btn btn-success btn-lg w-100 shadow-sm" onclick="return confirm('Confirm payment?')">
                            Pay / Deposit <i class="fas fa-arrow-right ms-2"></i>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Ledger Table -->
        <div class="card shadow-sm border-0" style="border-radius: 12px; overflow:hidden;">
            <div class="card-header bg-white py-3 border-bottom-0">
                <h5 class="mb-0 fw-bold"><i class="fas fa-history text-muted me-2"></i> Transaction Ledger</h5>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light text-muted text-uppercase" style="font-size: 0.75rem; letter-spacing: 0.5px;">
                        <tr>
                            <th class="ps-4 py-3">Date (Month)</th>
                            <th>Description</th>
                            <th class="text-end">Debt</th>
                            <th class="text-end">Paid</th>
                            <th class="text-end">Balance</th>
                            <th class="text-center pe-4">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($debts as $d): ?>
                        <?php 
                            $balance = $d['amount'] - $d['amount_paid'];
                            $is_paid = $balance <= 0.001; 
                        ?>
                        <tr class="<?php echo $is_paid ? 'opacity-50' : ''; ?>" style="transition: all 0.2s;">
                            <td class="ps-4">
                                <div class="fw-bold text-dark"><?php echo date('F Y', strtotime($d['created_at'])); ?></div>
                                <small class="text-muted"><?php echo date('d/m/Y h:i A', strtotime($d['created_at'])); ?></small>
                            </td>
                            <td>
                                <?php echo htmlspecialchars($d['description'] ?: 'Fotostat Charge'); ?>
                                <?php if($d['copies'] > 0): ?>
                                    <br><span class="badge bg-light text-secondary border"><?php echo $d['copies']; ?> Copies</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end fw-bold text-dark">RM <?php echo number_format($d['amount'], 2); ?></td>
                            <td class="text-end text-success">
                                <?php echo $d['amount_paid'] > 0 ? 'RM '.number_format($d['amount_paid'], 2) : '-'; ?>
                            </td>
                            <td class="text-end fw-bold <?php echo $balance > 0 ? 'text-danger' : 'text-success'; ?>">
                                RM <?php echo number_format($balance, 2); ?>
                            </td>
                            <td class="text-center pe-4">
                                <?php if ($is_paid): ?>
                                    <span class="badge bg-success bg-opacity-10 text-success rounded-pill px-3">PAID</span>
                                <?php elseif ($d['amount_paid'] > 0): ?>
                                    <span class="badge bg-warning bg-opacity-10 text-warning rounded-pill px-3">PARTIAL</span>
                                <?php else: ?>
                                    <span class="badge bg-danger bg-opacity-10 text-danger rounded-pill px-3">UNPAID</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
