<?php
require_once 'config/database.php';

echo "<h2>🔧 Fixing Products Table Schema...</h2>";

try {
    // Check if column exists
    $stmt = $pdo->query("SHOW COLUMNS FROM products LIKE 'type'");
    $exists = $stmt->fetch();

    if (!$exists) {
        echo "Adding 'type' column... ";
        $pdo->exec("ALTER TABLE products ADD COLUMN type ENUM('single', 'bundle') DEFAULT 'single' AFTER name");
        echo "✅ Done.<br>";
    } else {
        echo "ℹ️ Column 'type' already exists.<br>";
    }

    echo "<h3>Schema Updated. POS should work now.</h3>";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
