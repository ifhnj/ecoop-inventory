<?php
// update_schema_returns.php
require_once 'config/database.php';

echo "<h2>🔧 Updating Schema for Supplier Returns...</h2>";

try {
    // 1. Add 'return_out' to transactions.type ENUM
    // Note: We must redefine the entire ENUM list including existing values
    $sql = "ALTER TABLE transactions MODIFY COLUMN type ENUM('in', 'out', 'adjustment', 'return_out') NOT NULL";
    
    $pdo->exec($sql);
    
    echo "<li>Successfully added 'return_out' to transaction types.</li>";
    echo "<h3>✅ Schema Updated!</h3>";
    echo "<br><a href='transactions/return_stock.php'>Go to Return Stock</a>";

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>
