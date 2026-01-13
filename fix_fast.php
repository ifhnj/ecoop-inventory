<?php
// fix_fast.php
// Optimized bulk update script (Instant)
require_once 'config/database.php';

echo "<h2>🚀 FAST REPAIR STARTING...</h2>";
$start = microtime(true);

try {
    $pdo->beginTransaction();

    // 1. Bulk Update Product Costs (0 -> 70% of Sell)
    echo "Updating Products... ";
    $rows = $pdo->exec("UPDATE products SET price_cost = price_sell * 0.70 WHERE price_cost = 0 AND price_sell > 0");
    echo "Done ($rows updated).<br>";

    // 2. Bulk Update Item Prices from Products
    echo "Updating Item Prices... ";
    $rows = $pdo->exec("UPDATE transaction_items ti JOIN products p ON ti.product_id = p.id SET ti.unit_price = p.price_cost WHERE ti.unit_price = 0");
    echo "Done ($rows updated).<br>";

    // 3. Bulk Update Item Subtotals
    echo "Recalculating Subtotals... ";
    $rows = $pdo->exec("UPDATE transaction_items SET subtotal = quantity * unit_price");
    echo "Done ($rows updated).<br>";

    // 4. Bulk Update Transaction Totals (The Heavy Lifter)
    echo "Recalculating Order Totals... ";
    // MySQL efficient join update
    $sql = "UPDATE transactions t 
            JOIN (SELECT transaction_id, SUM(subtotal) as grand_total FROM transaction_items GROUP BY transaction_id) nums 
            ON t.id = nums.transaction_id 
            SET t.total_amount = nums.grand_total 
            WHERE t.type = 'in'";
    $rows = $pdo->exec($sql);
    echo "Done ($rows updated).<br>";

    $pdo->commit();
    
    $time = number_format(microtime(true) - $start, 4);
    echo "<h2>✅ SUCCESS! Completed in $time seconds.</h2>";
    echo "<p>Please close this tab and refresh your Orders page.</p>";

} catch (PDOException $e) {
    $pdo->rollBack();
    echo "<h2>❌ ERROR: " . $e->getMessage() . "</h2>";
}
?>
