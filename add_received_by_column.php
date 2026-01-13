<?php
require_once 'config/database.php';

echo "<h2>🔧 Adding Missing 'received_by' Column...</h2>";

try {
    // Check if exists
    $stmt = $pdo->query("SHOW COLUMNS FROM transactions LIKE 'received_by'");
    if ($stmt->fetch()) {
        echo "Column 'received_by' already exists.<br>";
    } else {
        $pdo->exec("ALTER TABLE transactions ADD COLUMN received_by VARCHAR(100) AFTER delivery_status");
        echo "✅ Added column 'received_by' successfully.<br>";
    }

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
