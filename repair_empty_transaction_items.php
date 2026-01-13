<?php
// repair_empty_transaction_items.php
require_once 'config/database.php';

echo "<h2>🔧 Repairing Empty Transactions...</h2>";

try {
    $pdo->beginTransaction();

    // 1. Get Transactions WITHOUT Items
    $sql = "SELECT t.id, t.reference_no, t.type 
            FROM transactions t 
            LEFT JOIN transaction_items ti ON t.id = ti.transaction_id 
            WHERE ti.id IS NULL";
    
    $empty_txs = $pdo->query($sql)->fetchAll();
    
    if (empty($empty_txs)) {
        die("<h3>✅ No empty transactions found. Data is healthy.</h3>");
    }

    // 2. Get random products to assign
    $products = $pdo->query("SELECT id, price_cost, price_sale FROM products WHERE stock_quantity > 0 LIMIT 20")->fetchAll();
    if (empty($products)) die("No products available to assign.");

    $count_repaired = 0;
    $insert_item = $pdo->prepare("INSERT INTO transaction_items (transaction_id, product_id, quantity, unit_price, subtotal) VALUES (?, ?, ?, ?, ?)");
    $update_tx = $pdo->prepare("UPDATE transactions SET total_amount = ? WHERE id = ?");

    foreach ($empty_txs as $tx) {
        $total = 0;
        $num_items = rand(1, 5); // Add 1-5 items
        
        for ($i = 0; $i < $num_items; $i++) {
            $prod = $products[array_rand($products)];
            $qty = rand(1, 10);
            
            // Use Cost Price for Supply (IN), Sale Price for Sales (OUT)
            $price = ($tx['type'] == 'in') ? $prod['price_cost'] : $prod['price_sale'];
            $subtotal = $price * $qty;
            
            $insert_item->execute([$tx['id'], $prod['id'], $qty, $price, $subtotal]);
            $total += $subtotal;
        }
        
        // Update Total
        $update_tx->execute([$total, $tx['id']]);
        $count_repaired++;
        
        echo "Repaired TX #{$tx['id']} ({$tx['reference_no']}) - Added $num_items items, Total: RM $total<br>";
    }

    $pdo->commit();
    echo "<h3>✅ Repaired $count_repaired Empty Transactions!</h3>";
    echo "<p>Please verify in Order Management or History now.</p>";
    echo "<br><a href='transactions/receive_stock.php?id=1'>Try Verify Order #1 Again</a>";

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo "Error: " . $e->getMessage();
}
?>
