<?php
require_once 'config/database.php';
echo "<h2>🧹 Cleaning Up Return Statuses...</h2>";

try {
    // 1. Convert 'shipped'/'out_for_delivery' returns -> 'processing' (Waiting for Pickup)
    $sql = "UPDATE transactions 
            SET status = 'processing', delivery_status = 'processing' 
            WHERE type = 'return_out' 
            AND status IN ('shipped', 'out_for_delivery')";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $count = $stmt->rowCount(); // Gets rows affected (mysql_affected_rows)

    if ($count > 0) {
        echo "✅ Fixed $count records. Converted 'Shipped' returns to 'Processing' (Waiting Pickup).<br>";
    } else {
        echo "No invalid return statuses found. Data is clean.<br>";
    }

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
