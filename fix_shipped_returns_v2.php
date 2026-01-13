<?php
require_once 'config/database.php';
echo "<h2>🧹 Deep Clean Return Statuses</h2>";

try {
    // Fix: Delivery Status is 'shipped' but should be 'processing' (Ready for Pickup)
    // Only for returns that are not yet completed
    $sql = "UPDATE transactions 
            SET delivery_status = 'processing' 
            WHERE type = 'return_out' 
            AND status = 'processing'
            AND delivery_status IN ('shipped', 'out_for_delivery')";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $count = $stmt->rowCount();

    echo "✅ Fixed $count records where delivery_status was 'shipped' (Converted to 'processing').<br>";
    
    // Also ensure completed returns are consistent
    $pdo->exec("UPDATE transactions SET delivery_status='delivered' WHERE type='return_out' AND status='completed' AND delivery_status != 'delivered'");
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
