<?php
require_once 'config/database.php';

try {
    echo "<h1>🔔 Fixing Notifications Table...</h1>";

    $sql = "CREATE TABLE IF NOT EXISTS notifications (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        message TEXT NOT NULL,
        is_read TINYINT(1) DEFAULT 0,
        created_by INT DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )";
    $pdo->exec($sql);
    echo "✅ Table 'notifications' created.<br>";

    // Optional: Add dummy notification
    $count = $pdo->query("SELECT COUNT(*) FROM notifications")->fetchColumn();
    if ($count == 0) {
        // Try to find a supplier user
        $stmt = $pdo->query("SELECT id FROM users WHERE role='supplier' LIMIT 1");
        $suppId = $stmt->fetchColumn();
        
        if ($suppId) {
             $pdo->prepare("INSERT INTO notifications (user_id, message, created_at) VALUES (?, 'Welcome to E-COOP System!', NOW())")->execute([$suppId]);
             echo "✅ Added test notification.<br>";
        }
    }

    echo "<h3>Done. Try refreshing the module page.</h3>";
    echo "<a href='admin/notify_supplier.php'>Go Back</a>";

} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}
?>
