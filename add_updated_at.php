<?php
require_once 'config/database.php';

try {
    // Check if updated_at exists
    $stmt = $pdo->query("SHOW COLUMNS FROM transactions LIKE 'updated_at'");
    if ($stmt->rowCount() == 0) {
        $pdo->exec("ALTER TABLE transactions ADD COLUMN updated_at DATETIME NULL DEFAULT NULL");
        echo "✅ Added updated_at column.<br>";
    } else {
        echo "ℹ️ updated_at column already exists.<br>";
    }
    
    // Check if created_at exists (it should)
    $stmt = $pdo->query("SHOW COLUMNS FROM transactions LIKE 'created_at'");
    if ($stmt->rowCount() == 0) {
        $pdo->exec("ALTER TABLE transactions ADD COLUMN created_at DATETIME DEFAULT CURRENT_TIMESTAMP");
        echo "✅ Added created_at column.<br>";
    }

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
