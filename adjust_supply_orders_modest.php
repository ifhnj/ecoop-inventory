<?php
// adjust_supply_orders_modest.php
require_once 'config/database.php';

echo "<h2>📉 Downscaling Supply Orders (School Logic)...</h2>";

try {
    $pdo->beginTransaction();

    // 1. Find all "Stock In" (Supply) items
    $sql = "SELECT ti.id, ti.transaction_id, ti.product_id, ti.unit_price 
            FROM transaction_items ti 
            JOIN transactions t ON ti.transaction_id = t.id 
            WHERE t.type = 'in'"; 
            
    $items = $pdo->query($sql)->fetchAll();
    
    if (empty($items)) die("No supply items found.");
    
    $count = 0;
    $updated_tx_ids = [];
    $update_item = $pdo->prepare("UPDATE transaction_items SET quantity = ?, subtotal = ? * unit_price WHERE id = ?");
    
    foreach ($items as $item) {
        // School Logic: Modest restocking
        // Instead of 50-100, maybe 5, 10, 12, 15, 20, 24 units.
        $modest_qty = rand(3, 15); 
        
        // Sometimes maybe a box of 30 pencils, but rarely 100.
        if (rand(1, 10) > 8) $modest_qty = 30;

        $update_item->execute([$modest_qty, $modest_qty, $item['id']]);
        
        $updated_tx_ids[$item['transaction_id']] = true;
        $count++;
    }
    
    echo "<li>Downscaled $count items to modest quantities (3-30 units).</li>";

    // 2. Recalculate Transaction Totals
    $update_tx = $pdo->prepare("UPDATE transactions SET total_amount = (SELECT SUM(subtotal) FROM transaction_items WHERE transaction_id = ?) WHERE id = ?");
    
    foreach (array_keys($updated_tx_ids) as $tx_id) {
        $update_tx->execute([$tx_id, $tx_id]);
    }
    
    echo "<li>Recalculated totals for " . count($updated_tx_ids) . " orders.</li>";

    $pdo->commit();
    echo "<h3>✅ Supply Orders Adjusted!</h3>";
    echo "<p>Totals should now be in the hundreds (RM 50 - RM 300 range), not thousands.</p>";
    echo "<br><a href='transactions/orders.php'>Check Supply History</a>";

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo "Error: " . $e->getMessage();
}
?>
