<?php
// reset_clean_db.php
require_once 'config/database.php';

echo "<h1>🧹 Factory Reset (Cleaning Data)...</h1>";

try {
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");

    // List of tables to wipe
    $tables = [
        'suppliers', 
        'products', 
        'transactions', 
        'transaction_items', 
        'photostat_debts', 
        'nametag_orders', 
        'debtors', 
        'general_debts', 
        'notifications',
        'product_bundles'
    ];

    foreach ($tables as $t) {
        $pdo->exec("TRUNCATE TABLE $t");
        echo "Cleared table: $t<br>";
    }

    // Clean Supplier Users Only
    $pdo->exec("DELETE FROM users WHERE role = 'supplier'");
    echo "Removed Supplier accounts.<br>";

    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
    echo "<h3>✅ Cleanup Complete. Ready to Seed.</h3>";

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>
