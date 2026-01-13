<?php
// add_credit_column_final.php
require_once 'config/database.php';

echo "Starting Schema Repair...\n";

try {
    // 1. Check if column exists
    $stmt = $pdo->query("DESCRIBE teachers");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    if (in_array('credit_balance', $columns)) {
        echo "✅ Column 'credit_balance' ALREADY EXISTS.\n";
    } else {
        echo "⚠️ Column missing. Adding now...\n";
        $pdo->exec("ALTER TABLE teachers ADD COLUMN credit_balance DECIMAL(10,2) DEFAULT 0.00 AFTER room_name");
        echo "✅ SUCCESS: Column added.\n";
    }

} catch (PDOException $e) {
    echo "❌ ERROR: " . $e->getMessage() . "\n";
}
echo "Repair Finished.\n";
?>
