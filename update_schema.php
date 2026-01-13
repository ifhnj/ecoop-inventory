<?php
// update_schema.php
require_once 'config/database.php';

try {
    // 1. Add status columns to transactions table if they don't exist
    $sql = "SHOW COLUMNS FROM transactions LIKE 'status'";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    if ($stmt->fetchColumn() === false) {
        $pdo->exec("ALTER TABLE transactions 
            ADD COLUMN status ENUM('pending', 'completed', 'cancelled') DEFAULT 'completed' AFTER total_amount,
            ADD COLUMN delivery_status ENUM('pending', 'shipped', 'delivered') DEFAULT NULL AFTER status,
            ADD COLUMN payment_method VARCHAR(50) DEFAULT 'Cash' AFTER delivery_status
        ");
        echo "Added status columns to transactions table.<br>";
    } else {
        echo "Columns already exist in transactions.<br>";
    }

    // 2. Create Product Bundles Table
    $sql = "CREATE TABLE IF NOT EXISTS product_bundles (
        id INT AUTO_INCREMENT PRIMARY KEY,
        parent_id INT NOT NULL,
        child_id INT NOT NULL,
        quantity INT NOT NULL DEFAULT 1,
        FOREIGN KEY (parent_id) REFERENCES products(id) ON DELETE CASCADE,
        FOREIGN KEY (child_id) REFERENCES products(id) ON DELETE CASCADE
    )";
    $pdo->exec($sql);
    echo "Table `product_bundles` checked/created.<br>";
    
    // 3. Add 'is_bundle' flag to products
    $sql = "SHOW COLUMNS FROM products LIKE 'type'";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    if ($stmt->fetchColumn() === false) {
        $pdo->exec("ALTER TABLE products ADD COLUMN type ENUM('single', 'bundle') DEFAULT 'single' AFTER name");
        echo "Added type column to products.<br>";
    }

    echo "<h3>Schema Updated for Phase 2!</h3>";
    echo "<a href='index.php'>Go Home</a>";

} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}
?>
