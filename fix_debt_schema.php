<?php
// fix_debt_schema.php
require_once 'config/database.php';

try {
    echo "Creating 'debtors' table... ";
    $pdo->exec("CREATE TABLE IF NOT EXISTS debtors (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(255) NOT NULL,
        type ENUM('student', 'teacher', 'staff', 'other') NOT NULL DEFAULT 'student',
        reference_info VARCHAR(255),
        phone VARCHAR(50),
        credit_balance DECIMAL(10,2) DEFAULT 0.00,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    echo "✅ Done.<br>";

    echo "Creating 'general_debts' table... ";
    $pdo->exec("CREATE TABLE IF NOT EXISTS general_debts (
        id INT AUTO_INCREMENT PRIMARY KEY,
        debtor_id INT NOT NULL,
        description VARCHAR(255) NOT NULL,
        amount DECIMAL(10,2) NOT NULL,
        amount_paid DECIMAL(10,2) DEFAULT 0.00,
        is_paid TINYINT(1) DEFAULT 0,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (debtor_id) REFERENCES debtors(id) ON DELETE CASCADE
    )");
    echo "✅ Done.<br>";
    
    // Test Select
    $pdo->query("SELECT * FROM debtors LIMIT 1");
    echo "✅ Verification Select Successful.";

} catch (PDOException $e) {
    echo "❌ Error: " . $e->getMessage();
}
?>
