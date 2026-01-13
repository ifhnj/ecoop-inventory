<?php
// fix_null_debts.php
require_once 'config/database.php';

try {
    echo "Checking for NULL amount_paid...<br>";
    
    // Count NULLs
    $stmt = $pdo->query("SELECT COUNT(*) FROM photostat_debts WHERE amount_paid IS NULL");
    $count = $stmt->fetchColumn();
    
    echo "Found $count records with NULL amount_paid.<br>";

    if ($count > 0) {
        $rows = $pdo->exec("UPDATE photostat_debts SET amount_paid = 0.00 WHERE amount_paid IS NULL");
        echo "✅ Fixed $rows records. All set to 0.00.<br>";
    } else {
        echo "ℹ️ No NULL records found.<br>";
    }
    
    // Also fix Teachers Credit Balance if NULL
    $stmt = $pdo->query("SELECT COUNT(*) FROM teachers WHERE credit_balance IS NULL");
    $t_count = $stmt->fetchColumn();
    if ($t_count > 0) {
        $pdo->exec("UPDATE teachers SET credit_balance = 0.00 WHERE credit_balance IS NULL");
        echo "✅ Fixed $t_count teachers with NULL credit.<br>";
    }

} catch (PDOException $e) {
    echo "❌ Error: " . $e->getMessage();
}
?>
