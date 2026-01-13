<?php
// bulk_up_supply_orders.php
require_once 'config/database.php';

echo "<h2>📦 Bulking Up Supply Orders...</h2>";

try {
    $pdo->beginTransaction();

    // 1. Find all "Stock In" (Supply) items
    $sql = "SELECT ti.id, ti.transaction_id, ti.product_id, ti.unit_price, p.name 
            FROM transaction_items ti 
            JOIN transactions t ON ti.transaction_id = t.id 
            JOIN products p ON ti.product_id = p.id
            WHERE t.type = 'in'"; // Only IN (Supplier) orders
            
    $items = $pdo->query($sql)->fetchAll();
    
    if (empty($items)) die("No supply items found.");
    
    $count = 0;
    $updated_tx_ids = [];
    
    $update_item = $pdo->prepare("UPDATE transaction_items SET quantity = ?, subtotal = ? * unit_price WHERE id = ?");
    
    foreach ($items as $item) {
        // Business Logic: Supply orders usually come in bulk
        // Min 10, Max 100, preferably multiples of 5 or 10
        $bulk_qty = rand(2, 20) * 5; // 10, 15, 20 ... 100
        
        // Use cost price (ensure unit_price is set, if 0 fallback to DB)
        // Note: unit_price should already be in TI table, we use that.
        
        $update_item->execute([$bulk_qty, $bulk_qty, $item['id']]);
        
        $updated_tx_ids[$item['transaction_id']] = true;
        $count++;
    }
    
    echo "<li>Updated quantities for $count items to realistic bulk values (10-100 units).</li>";

    // 2. Recalculate Transaction Totals
    $update_tx = $pdo->prepare("UPDATE transactions SET total_amount = (SELECT SUM(subtotal) FROM transaction_items WHERE transaction_id = ?) WHERE id = ?");
    
    foreach (array_keys($updated_tx_ids) as $tx_id) {
        $update_tx->execute([$tx_id, $tx_id]);
    }
    
    echo "<li>Recalculated totals for " . count($updated_tx_ids) . " supply orders.</li>";

    $pdo->commit();
    echo "<h3>✅ Supply Orders are now Logic! (Bulk Quantities)</h3>";
    echo "<p>Quantities are now realistic (e.g. 50 pcs, 100 pcs) instead of small retail numbers.</p>";
    echo "<br><a href='transactions/receive_stock.php?id=1'>Check Order #1</a> or <a href='transactions/orders.php'>View Order List</a>";

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo "Error: " . $e->getMessage();
}
?>
