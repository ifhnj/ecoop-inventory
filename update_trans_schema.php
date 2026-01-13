<?php
require_once 'config/database.php';
try {
    echo "<h2>Updating Transactions Schema...</h2>";
    
    // 1. Delivery Status Enum
    $pdo->exec("ALTER TABLE transactions MODIFY COLUMN delivery_status ENUM('pending', 'processing', 'shipped', 'delivered', 'cancelled') DEFAULT 'pending'");
    echo "✅ Updated delivery_status ENUM.<br>";

    // 2. Payment Method (Add if missing)
    $stmt = $pdo->query("SHOW COLUMNS FROM transactions LIKE 'payment_method'");
    if ($stmt->rowCount() == 0) {
        $pdo->exec("ALTER TABLE transactions ADD COLUMN payment_method VARCHAR(50) DEFAULT 'Cash'");
        echo "✅ Added payment_method column.<br>";
    } else {
        echo "ℹ️ payment_method column exists.<br>";
    }
    
    echo "Done.";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
