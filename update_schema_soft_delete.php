<?php
require_once __DIR__ . '/config/database.php';

echo "<h1>Updating Products Schema...</h1>";

try {
    // Check if column exists
    $check = $pdo->query("SHOW COLUMNS FROM products LIKE 'status'");
    if ($check->rowCount() == 0) {
        // Add status column
        $pdo->exec("ALTER TABLE products ADD COLUMN status ENUM('active', 'inactive') DEFAULT 'active' AFTER image_path");
        echo "✅ Added 'status' column.<br>";
    } else {
        echo "ℹ️ 'status' column already exists.<br>";
    }

    // Ensure SKU is big enough for appended suffix
    $pdo->exec("ALTER TABLE products MODIFY COLUMN sku VARCHAR(100)");
    echo "✅ Expanded SKU column width.<br>";

    // Set all existing null status to active
    $pdo->exec("UPDATE products SET status = 'active' WHERE status IS NULL");
    echo "✅ Set default status to active.<br>";

} catch (PDOException $e) {
    echo "❌ Error: " . $e->getMessage();
}
?>
