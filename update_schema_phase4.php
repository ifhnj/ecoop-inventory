<?php
// update_schema_phase4.php
require_once 'config/database.php';

try {
    echo "<h2>Updating Database for Phase 4...</h2>";

    // 1. Auth: Add status column to users
    $sql = "SHOW COLUMNS FROM users LIKE 'status'";
    if ($pdo->query($sql)->rowCount() == 0) {
        $pdo->exec("ALTER TABLE users ADD COLUMN status ENUM('pending', 'active', 'rejected') DEFAULT 'pending' AFTER role");
        // Set existing users to active so they don't get locked out
        $pdo->exec("UPDATE users SET status = 'active' WHERE status = 'pending'");
        echo "✅ Added 'status' column to `users` (Existing users set to ACTIVE).<br>";
    } else {
        echo "ℹ️ `users` table already has 'status'.<br>";
    }

    // 2. Notifications: Create Table
    $sql = "CREATE TABLE IF NOT EXISTS notifications (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL, -- Target user (usually supplier)
        message TEXT NOT NULL,
        is_read TINYINT(1) DEFAULT 0,
        created_by INT, -- Admin who sent it
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )";
    $pdo->exec($sql);
    echo "✅ Table `notifications` checked/created.<br>";

    // 3. Photostat: Add 'copies' and 'amount_paid'
    $sql = "SHOW COLUMNS FROM photostat_debts LIKE 'copies'";
    if ($pdo->query($sql)->rowCount() == 0) {
        $pdo->exec("ALTER TABLE photostat_debts ADD COLUMN copies INT DEFAULT 0 AFTER description");
        echo "✅ Added 'copies' column to `photostat_debts`.<br>";
    }
    
    $sql = "SHOW COLUMNS FROM photostat_debts LIKE 'amount_paid'";
    if ($pdo->query($sql)->rowCount() == 0) {
        $pdo->exec("ALTER TABLE photostat_debts ADD COLUMN amount_paid DECIMAL(10,2) DEFAULT 0.00 AFTER amount");
        echo "✅ Added 'amount_paid' column to `photostat_debts`.<br>";
    }

    echo "<h3>All Schema Updates Complete!</h3>";
    echo "<p><a href='index.php'>Return to Dashboard</a></p>";

} catch (PDOException $e) {
    die("❌ DB ERROR: " . $e->getMessage());
}
?>
