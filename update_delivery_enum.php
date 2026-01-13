<?php
require_once __DIR__ . '/config/database.php';

echo "<h1>Updating Delivery Status Enum</h1>";

try {
    // Current: enum('pending','processing','shipped','out_for_delivery','delivered','cancelled')
    // Target: enum('pending','processing','to_ship','shipped','out_for_delivery','arrived','delivered','cancelled')
    
    // Note: 'shipped' is often synonymous with 'out_for_delivery' in simple systems, but user wants granular.
    // We will keep 'shipped' for backward comp but realistically user flow is:
    // Processing -> To Ship -> Out for Delivery -> Arrived -> Delivered (Completed)
    
    $sql = "ALTER TABLE transactions MODIFY COLUMN delivery_status ENUM('pending','processing','to_ship','shipped','out_for_delivery','arrived','delivered','cancelled') DEFAULT 'pending'";
    
    $pdo->exec($sql);
    echo "✅ Successfully updated 'delivery_status' ENUM.<br>";
    
    // Verify
    $stmt = $pdo->query("DESCRIBE transactions delivery_status");
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "New Type: " . $row['Type'];
    
} catch (PDOException $e) {
    echo "❌ Error: " . $e->getMessage();
}
?>
