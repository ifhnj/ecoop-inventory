<?php
// fix_delivery_status_nulls.php
require_once 'config/database.php';

echo "<h2>🔧 Fixing Empty Delivery Statuses...</h2>";

try {
    // Update NULL or Empty to 'pending'
    $sql = "UPDATE transactions 
            SET delivery_status = 'pending' 
            WHERE type = 'in' AND (delivery_status IS NULL OR delivery_status = '')";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $count = $stmt->rowCount();
    
    echo "<h3>✅ Updated $count records with empty status to 'pending'.</h3>";
    echo "<br><a href='transactions/orders.php'>Check Order Management</a>";

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>
