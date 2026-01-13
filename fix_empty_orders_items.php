<?php
require_once 'config/database.php';

echo "<h2>🔧 Fixing Empty Orders (Adding Items)...</h2>";

try {
    $pdo->beginTransaction();

    // 1. Find Transactions with NO items
    $sql = "SELECT t.id, t.reference_no 
            FROM transactions t 
            LEFT JOIN transaction_items ti ON t.id = ti.transaction_id 
            WHERE ti.id IS NULL AND t.type = 'in'";
    
    $empty_txs = $pdo->query($sql)->fetchAll();

    if (empty($empty_txs)) {
        echo "No empty orders found. All good.<br>";
    } else {
        // 2. Get some products
        $products = $pdo->query("SELECT id, price_cost FROM products LIMIT 20")->fetchAll();
        
        if (empty($products)) die("Error: No products in DB to add.");

        $stmtItem = $pdo->prepare("INSERT INTO transaction_items (transaction_id, product_id, quantity, unit_price, subtotal) VALUES (?, ?, ?, ?, ?)");
        $stmtUpdateTotal = $pdo->prepare("UPDATE transactions SET total_amount = ? WHERE id = ?");

        foreach ($empty_txs as $tx) {
            echo "Populating Order <strong>{$tx['reference_no']}</strong> (ID: {$tx['id']})...<br>";
            
            $item_count = rand(2, 5);
            $total_amt = 0;

            for ($i=0; $i<$item_count; $i++) {
                $prod = $products[array_rand($products)];
                $qty = rand(10, 50);
                $cost = $prod['price_cost'];
                $sub = $qty * $cost;
                
                $stmtItem->execute([$tx['id'], $prod['id'], $qty, $cost, $sub]);
                $total_amt += $sub;
            }

            // Update Header Total
            $stmtUpdateTotal->execute([$total_amt, $tx['id']]);
        }
        
        echo "✅ Fixed " . count($empty_txs) . " empty orders.<br>";
    }

    $pdo->commit();
    echo "<h3>Done! Refresh the 'Verify Arrival' page now.</h3>";

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo "Error: " . $e->getMessage();
}
?>
