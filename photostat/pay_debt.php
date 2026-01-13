<?php
// photostat/pay_debt.php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/header.php';

if (!isset($_GET['id'])) {
    redirect('index.php');
}

$id = $_GET['id'];
$debt = $pdo->prepare("SELECT pd.*, t.name, t.room_name FROM photostat_debts pd JOIN teachers t ON pd.teacher_id = t.id WHERE pd.id = ?");
$debt->execute([$id]);
$d = $debt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pay_amount = $_POST['pay_amount'];
    
    $new_paid = $d['amount_paid'] + $pay_amount;
    $remaining = $d['amount'] - $new_paid;
    
    $is_paid = ($remaining <= 0) ? 1 : 0;
    
    $stmt = $pdo->prepare("UPDATE photostat_debts SET amount_paid = ?, is_paid = ?, paid_at = IF(?=1, NOW(), NULL) WHERE id = ?");
    $stmt->execute([$new_paid, $is_paid, $is_paid, $id]);
    
    echo "<script>alert('Payment Recorded!'); window.location='view_room.php?room=" . urlencode($d['room_name']) . "';</script>";
}

$remaining_balance = $d['amount'] - $d['amount_paid'];
?>

<div class="table-container" style="max-width: 500px; margin: 30px auto;">
    <h2>Record Payment</h2>
    <p><strong>Teacher:</strong> <?php echo htmlspecialchars($d['name']); ?> (<?php echo $d['room_name']; ?>)</p>
    <p><strong>Total Debt:</strong> RM <?php echo $d['amount']; ?></p>
    <p><strong>Already Paid:</strong> RM <?php echo $d['amount_paid']; ?></p>
    <h3 style="color:red">Remaining: RM <?php echo number_format($remaining_balance, 2); ?></h3>
    
    <form method="POST">
        <div class="form-group">
            <label>Payment Amount (RM)</label>
            <input type="number" step="0.01" name="pay_amount" class="form-control" value="<?php echo $remaining_balance; ?>" max="<?php echo $remaining_balance; ?>" required>
        </div>
        <button type="submit" class="btn btn-primary" style="width:100%">Confirm Payment</button>
    </form>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
