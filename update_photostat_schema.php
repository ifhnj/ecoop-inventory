<?php
// update_photostat_schema.php
require_once 'config/database.php';

try {
    // 1. Check if column exists
    $stmt = $pdo->query("DESCRIBE photostat_debts");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);

    if (!in_array('amount_paid', $columns)) {
        // Add amount_paid column
        $pdo->exec("ALTER TABLE photostat_debts ADD COLUMN amount_paid DECIMAL(10,2) DEFAULT 0.00 AFTER amount");
        echo "✅ Added 'amount_paid' column.<br>";
    } else {
        echo "ℹ️ 'amount_paid' column already exists.<br>";
    }

    echo "Schema Update Complete.";

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>
