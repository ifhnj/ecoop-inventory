<?php
// fix_received_by_data.php
require_once 'config/database.php';

echo "<h2>🔧 Backfilling Received By Data...</h2>";

try {
    // Update completed IN transactions where received_by is NULL
    $sql = "UPDATE transactions 
            SET received_by = 'Admin (Legacy Data)' 
            WHERE type = 'in' AND status = 'completed' AND (received_by IS NULL OR received_by = '')";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    
    $count = $stmt->rowCount();
    
    echo "<h3>✅ Updated $count historical records.</h3>";
    echo "They are now marked as received by 'Admin (Legacy Data)'.<br>";
    echo "<br><a href='transactions/orders.php'>Check Order Management</a>";

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>
