<?php
require_once __DIR__ . '/../includes/header.php';

// Fetch Debtors for Dropdown
$debtors = $pdo->query("SELECT * FROM debtors ORDER BY name ASC")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $debtor_id = $_POST['debtor_id'];
    $description = $_POST['description'];
    $amount = (float)$_POST['amount'];
    
    // Check for Credit Balance to auto-deduct
    $stmt = $pdo->prepare("SELECT credit_balance FROM debtors WHERE id = ?");
    $stmt->execute([$debtor_id]);
    $credit = $stmt->fetchColumn() ?: 0;
    
    $paid_from_credit = 0;
    $is_paid = 0;

    try {
        $pdo->beginTransaction();

        if ($credit > 0) {
            if ($credit >= $amount) {
                $paid_from_credit = $amount;
                $new_credit = $credit - $amount;
                $is_paid = 1;
            } else {
                $paid_from_credit = $credit;
                $new_credit = 0;
            }
            // Update Credit
            $pdo->prepare("UPDATE debtors SET credit_balance = ? WHERE id = ?")->execute([$new_credit, $debtor_id]);
        }
        
        // Insert Debt
        $stmt = $pdo->prepare("INSERT INTO general_debts (debtor_id, description, amount, amount_paid, is_paid, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
        $stmt->execute([$debtor_id, $description, $amount, $paid_from_credit, $is_paid]);
        
        $pdo->commit();
        echo "<script>alert('Debt Recorded Successfully!'); window.location='index.php';</script>";
        
    } catch (Exception $e) {
        $pdo->rollBack();
        echo "<script>alert('Error: " . $e->getMessage() . "');</script>";
    }
}
?>

<div class="row justify-content-center mt-4">
    <div class="col-md-6">
        <div class="card shadow border-0" style="border-radius: 12px;">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0 fw-bold"><i class="fas fa-plus-circle text-primary me-2"></i> Add New Debt Record</h5>
            </div>
            <div class="card-body p-4">
                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label fw-bold">Select Debtor</label>
                        <select name="debtor_id" class="form-select form-select-lg" required>
                            <option value="">-- Choose Name --</option>
                            <?php foreach ($debtors as $d): ?>
                                <option value="<?php echo $d['id']; ?>">
                                    <?php echo htmlspecialchars($d['name']); ?> 
                                    (<?php echo htmlspecialchars($d['reference_info']); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="form-text mt-2">
                            Name not listed? <a href="create_debtor.php">Register New Debtor</a>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">Item Description</label>
                        <input type="text" name="description" class="form-control" placeholder="e.g. 3x Pilot Pen Blue" required>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-bold">Amount (RM)</label>
                        <div class="input-group input-group-lg">
                            <span class="input-group-text bg-light border-end-0">RM</span>
                            <input type="number" step="0.01" name="amount" class="form-control border-start-0 ps-0" placeholder="0.00" required>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 btn-lg shadow-sm">Save Record</button>
                    <a href="index.php" class="btn btn-outline-secondary w-100 mt-2">Cancel</a>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
