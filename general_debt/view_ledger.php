<?php
require_once __DIR__ . '/../includes/header.php';
requireRole(['admin', 'staff']);

if (!isset($_GET['id'])) redirect('index.php');
$did = $_GET['id'];

// Get Debtor Info
$stmt = $pdo->prepare("SELECT * FROM debtors WHERE id = ?");
$stmt->execute([$did]);
$debtor = $stmt->fetch();

if (!$debtor) redirect('index.php');

// AUTO-FIX: Data Integrity
$pdo->exec("UPDATE general_debts SET amount_paid = 0.00 WHERE amount_paid IS NULL");

// Handle Payment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['pay_amount'])) {
    $pay_amount = (float)$_POST['pay_amount'];
    
    // FIFO Logic
    $stmt = $pdo->prepare("SELECT * FROM general_debts WHERE debtor_id = ? AND (amount - amount_paid) > 0.001 ORDER BY created_at ASC");
    $stmt->execute([$did]);
    $unpaid_debts = $stmt->fetchAll();

    $remaining_payment = $pay_amount;
    
    try {
        $pdo->beginTransaction();
        
        foreach ($unpaid_debts as $debt) {
            if ($remaining_payment <= 0) break;
            
            $current_balance = $debt['amount'] - $debt['amount_paid'];
            
            if ($remaining_payment >= $current_balance) {
                // Fully Paid
                $pdo->prepare("UPDATE general_debts SET amount_paid = amount, is_paid = 1 WHERE id = ?")->execute([$debt['id']]);
                $remaining_payment -= $current_balance;
            } else {
                // Partial
                $pdo->prepare("UPDATE general_debts SET amount_paid = amount_paid + ? WHERE id = ?")->execute([$remaining_payment, $debt['id']]);
                $remaining_payment = 0;
            }
        }

        // Credit Balance Logic
        if ($remaining_payment > 0) {
            $pdo->prepare("UPDATE debtors SET credit_balance = credit_balance + ? WHERE id = ?")->execute([$remaining_payment, $did]);
            $credit_msg = " and RM " . number_format($remaining_payment, 2) . " credited.";
        } else {
            $credit_msg = "";
        }
        
        $pdo->commit();
        echo "<script>alert('Payment Recorded!' + '$credit_msg'); window.location='view_ledger.php?id=$did';</script>";
        
    } catch (Exception $e) {
        $pdo->rollBack();
        echo "<script>alert('Error: " . $e->getMessage() . "');</script>";
    }
}

// Get Ledger
$stmt = $pdo->prepare("SELECT * FROM general_debts WHERE debtor_id = ? ORDER BY created_at DESC");
$stmt->execute([$did]);
$debts = $stmt->fetchAll();

$total_balance = 0;
foreach ($debts as $d) {
    $total_balance += ($d['amount'] - $d['amount_paid']);
}
?>

<div class="row mb-5 justify-content-center">
    <div class="col-md-10">
        <!-- Header -->
        <div class="d-flex align-items-center mb-4">
            <a href="index.php" class="btn btn-light rounded-circle shadow-sm me-3" style="width:40px; height:40px; display:flex; align-items:center; justify-content:center;">
                <i class="fas fa-arrow-left text-muted"></i>
            </a>
            <div>
                <span class="badge bg-light text-secondary border mb-1"><?php echo htmlspecialchars($debtor['reference_info']); ?></span>
                <h2 class="fw-bold text-dark mb-0"><?php echo htmlspecialchars($debtor['name']); ?></h2>
                <small class="text-muted text-uppercase"><?php echo ucfirst($debtor['type']); ?></small>
            </div>
            <div class="ms-auto text-end">
                <small class="text-uppercase fw-bold text-muted">Total Outstanding</small>
                <div class="display-6 fw-bold <?php echo $total_balance > 0 ? 'text-danger' : 'text-success'; ?>">
                    RM <?php echo number_format($total_balance, 2); ?>
                </div>
                <?php if ($debtor['credit_balance'] > 0): ?>
                    <div class="text-primary fw-bold mt-1">
                        <i class="fas fa-coins"></i> Credit: RM <?php echo number_format($debtor['credit_balance'], 2); ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Payment Form -->
        <div class="card border-0 shadow-sm mb-4" style="background: linear-gradient(to right, #ffffff, #f9fafb); border-radius: 12px; border-left: 5px solid #10b981 !important;">
            <div class="card-body p-4">
                <form method="POST" class="row g-3 align-items-end">
                    <div class="col-md-8">
                        <label class="fw-bold text-dark mb-2">Make Payment / Deposit</label>
                        <div class="input-group input-group-lg">
                            <span class="input-group-text bg-white border-end-0 text-muted">RM</span>
                            <input type="number" name="pay_amount" class="form-control border-start-0 ps-0" step="0.01" placeholder="0.00" required style="font-weight:600;">
                        </div>
                    </div>
                    <div class="col-md-4 text-end">
                        <button type="submit" class="btn btn-success btn-lg w-100 shadow-sm" onclick="return confirm('Confirm payment?')">
                            Pay Now <i class="fas fa-arrow-right ms-2"></i>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Ledger Table -->
        <div class="card shadow-sm border-0" style="border-radius: 12px; overflow: hidden;">
             <div class="card-header bg-white py-3 border-bottom-0">
                <h5 class="mb-0 fw-bold"><i class="fas fa-history text-muted me-2"></i> Transaction History</h5>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light text-muted text-uppercase" style="font-size: 0.75rem;">
                        <tr>
                            <th class="ps-4">Date</th>
                            <th>Description</th>
                            <th class="text-end">Amount</th>
                            <th class="text-end">Paid</th>
                            <th class="text-end">Balance</th>
                            <th class="text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($debts as $d): ?>
                        <?php 
                            $bal = $d['amount'] - $d['amount_paid'];
                            $is_paid = $bal <= 0.001;
                        ?>
                        <tr class="<?php echo $is_paid ? 'opacity-50' : ''; ?>">
                            <td class="ps-4">
                                <div class="fw-bold"><?php echo date('d M Y', strtotime($d['created_at'])); ?></div>
                                <small class="text-muted"><?php echo date('h:i A', strtotime($d['created_at'])); ?></small>
                            </td>
                            <td><?php echo htmlspecialchars($d['description']); ?></td>
                            <td class="text-end fw-bold">RM <?php echo number_format($d['amount'], 2); ?></td>
                            <td class="text-end text-success"><?php echo $d['amount_paid'] > 0 ? 'RM '.number_format($d['amount_paid'], 2) : '-'; ?></td>
                            <td class="text-end fw-bold <?php echo $bal > 0 ? 'text-danger' : 'text-success'; ?>">
                                RM <?php echo number_format($bal, 2); ?>
                            </td>
                            <td class="text-center">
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
