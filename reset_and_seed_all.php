<?php
require_once __DIR__ . '/config/database.php';

echo "Cleaning up ALL transaction data...\n";

// Disable foreign key checks to allow truncation
$pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
$pdo->exec("TRUNCATE TABLE transaction_items");
$pdo->exec("TRUNCATE TABLE transactions");
$pdo->exec("TRUNCATE TABLE daily_sales_log"); // Clear the log too, to match
$pdo->exec("SET FOREIGN_KEY_CHECKS = 1");

echo "Tables truncated. Now re-seeding...\n";

// Re-run the Realistic History (Logs)
require_once __DIR__ . '/seed_realistic_sales.php'; 

echo "\n--------------------------------\n";

// Re-run the Today's Live Transactions
require_once __DIR__ . '/seed_today_transactions.php';

echo "\nDone! Data should now be clean and realistic.\n";
?>
