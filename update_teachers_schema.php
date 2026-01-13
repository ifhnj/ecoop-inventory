<?php
// update_teachers_schema.php
require_once 'config/database.php';

try {
    // Check if column exists
    $stmt = $pdo->query("DESCRIBE teachers");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);

    if (!in_array('credit_balance', $columns)) {
        // Add credit_balance column
        $pdo->exec("ALTER TABLE teachers ADD COLUMN credit_balance DECIMAL(10,2) DEFAULT 0.00 AFTER room_name");
        echo "✅ Added 'credit_balance' column to teachers table.<br>";
    } else {
        echo "ℹ️ 'credit_balance' column already exists.<br>";
    }

    echo "Schema Update Complete.";

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>
