<?php
// simulate_payment_flow.php
require_once 'config/database.php';

try {
    echo "<h1>Payment Flow Simulation</h1>";
    
    // 1. Reset Teacher (Teacher ID 1)
    $tid = 1;
    $pdo->prepare("UPDATE teachers SET credit_balance = 0.00 WHERE id = ?")->execute([$tid]);
    $pdo->prepare("DELETE FROM photostat_debts WHERE teacher_id = ?")->execute([$tid]);
    
    echo "✅ Reset Teacher (ID: $tid) - Credit: 0.00, Debts: Solved.<br>";

    // 2. Add Debt: RM 100
    $stmt = $pdo->prepare("INSERT INTO photostat_debts (teacher_id, amount, amount_paid, is_paid, created_at, description) VALUES (?, 100.00, 0.00, 0, NOW(), 'Test Debt 1')");
    $stmt->execute([$tid]);
    echo "✅ Added Debt: RM 100.00<br>";

    // 3. Make Payment: RM 120 (Overpayment)
    echo "👉 Making Payment: RM 120.00 (Expecting RM 100 paid, RM 20 credit)...<br>";

    // LOGIC COPY FROM view_teacher.php
    $pay_amount = 120.00;
    $remaining_payment = $pay_amount;
    
    $pdo->beginTransaction();
    $stmt = $pdo->prepare("SELECT * FROM photostat_debts WHERE teacher_id = ? AND (amount - amount_paid) > 0 ORDER BY created_at ASC");
    $stmt->execute([$tid]);
    $unpaid_debts = $stmt->fetchAll();

    foreach ($unpaid_debts as $debt) {
        if ($remaining_payment <= 0) break;
        $current_balance = $debt['amount'] - $debt['amount_paid'];
        if ($remaining_payment >= $current_balance) {
            $pdo->prepare("UPDATE photostat_debts SET amount_paid = amount, is_paid = 1 WHERE id = ?")->execute([$debt['id']]);
            $remaining_payment -= $current_balance;
        } else {
            $pdo->prepare("UPDATE photostat_debts SET amount_paid = amount_paid + ? WHERE id = ?")->execute([$remaining_payment, $debt['id']]);
            $remaining_payment = 0;
        }
    }

    if ($remaining_payment > 0) {
        $pdo->prepare("UPDATE teachers SET credit_balance = credit_balance + ? WHERE id = ?")->execute([$remaining_payment, $tid]);
    }
    $pdo->commit();
    
    // 4. Verify Results
    $teacher = $pdo->query("SELECT credit_balance FROM teachers WHERE id = $tid")->fetch();
    echo "🔍 Teacher Credit Balance: RM " . $teacher['credit_balance'] . " (Expected: 20.00)<br>";
    
    $debt = $pdo->query("SELECT is_paid, amount_paid FROM photostat_debts WHERE teacher_id = $tid")->fetch();
    echo "🔍 Debt Status: Paid=" . $debt['is_paid'] . ", Paid Amount=" . $debt['amount_paid'] . " (Expected: 1, 100.00)<br>";

    if ($teacher['credit_balance'] == 20.00 && $debt['is_paid'] == 1) {
        echo "🎉 <strong>SUCCESS! Logic Verified.</strong>";
    } else {
        echo "❌ <strong>FAILED!</strong>";
    }

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo "Error: " . $e->getMessage();
}
?>
