<?php
ini_set('display_errors', 1);
require_once 'config/database.php';

echo "<h1>Database Schema Repair Tool</h1>";

try {
    // 1. Add `updated_at` to transactions
    echo "<h3>1. Checking 'updated_at' column...</h3>";
    try {
        $pdo->query("SELECT updated_at FROM transactions LIMIT 1");
        echo "<span style='color:green'>Column exists.</span><br>";
    } catch (Exception $e) {
        echo "Column missing. Adding... ";
        $pdo->exec("ALTER TABLE transactions ADD COLUMN updated_at DATETIME NULL DEFAULT NULL");
        echo "<span style='color:green'>Done.</span><br>";
    }

    // 2. Add `payment_method` to transactions
    echo "<h3>2. Checking 'payment_method' column...</h3>";
    try {
        $pdo->query("SELECT payment_method FROM transactions LIMIT 1");
        echo "<span style='color:green'>Column exists.</span><br>";
    } catch (Exception $e) {
        echo "Column missing. Adding... ";
        $pdo->exec("ALTER TABLE transactions ADD COLUMN payment_method VARCHAR(50) DEFAULT 'Cash'");
        echo "<span style='color:green'>Done.</span><br>";
    }

    // 3. Fix `delivery_status` ENUM
    echo "<h3>3. Updating 'delivery_status' Definition...</h3>";
    $pdo->exec("ALTER TABLE transactions MODIFY COLUMN delivery_status ENUM('pending', 'processing', 'shipped', 'delivered', 'cancelled') DEFAULT 'pending'");
    echo "<span style='color:green'>ENUM updated successfully.</span><br>";

    // 4. Fix NULL statuses
    echo "<h3>4. Fixing Blank Statuses...</h3>";
    $stmt = $pdo->prepare("UPDATE transactions SET delivery_status = 'pending' WHERE delivery_status IS NULL OR delivery_status = ''");
    $stmt->execute();
    echo "<span style='color:green'>Fixed " . $stmt->rowCount() . " rows.</span><br>";

    echo "<hr><h1>✅ SUCCESS! All fixes applied.</h1>";
    echo "<p>Please go back and try your action again.</p>";

} catch (PDOException $e) {
    echo "<h2 style='color:red'>Critical Error: " . $e->getMessage() . "</h2>";
}
?>
