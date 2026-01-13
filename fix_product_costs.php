<?php
// fix_product_costs.php
require_once 'config/database.php';

echo "<h2>Fixing Missing Product Costs...</h2>";

// 1. Find products with 0 cost but >0 sell price
$stmt = $pdo->query("SELECT id, name, price_sell, price_cost FROM products WHERE price_cost = 0 AND price_sell > 0");
$products = $stmt->fetchAll();

if (empty($products)) {
    echo "No products with missing cost found.<br>";
} else {
    echo "Found " . count($products) . " products with 0 cost.<br>";
    $count = 0;
    foreach ($products as $p) {
        // Estimate cost as 70% of sell price
        $est_cost = $p['price_sell'] * 0.70;
        
        $upd = $pdo->prepare("UPDATE products SET price_cost = ? WHERE id = ?");
        $upd->execute([$est_cost, $p['id']]);
        
        $count++;
    }
    echo "Updated $count products with estimated cost (70% of sell price).<br>";
}

echo "<hr>";
echo "<h3>Now Re-running Transaction Total Fix...</h3>";

// 2. Re-run transaction fix logic inline
$t_stmt = $pdo->query("SELECT id, reference_no FROM transactions WHERE total_amount = 0 AND type='in'");
$trans = $t_stmt->fetchAll();

foreach ($trans as $t) {
    $istmt = $pdo->prepare("SELECT * FROM transaction_items WHERE transaction_id = ?");
    $istmt->execute([$t['id']]);
    $items = $istmt->fetchAll(PDO::FETCH_ASSOC);
    
    $total = 0;
    foreach ($items as $item) {
        $qty = $item['quantity'];
        // Re-fetch fresh cost from product
        $p_stmt = $pdo->prepare("SELECT price_cost FROM products WHERE id = ?");
        $p_stmt->execute([$item['product_id']]);
        $cost = $p_stmt->fetchColumn();
        
        $unit_price = $cost ?: 5.00; // Fallback to 5.00 if still fails
        
        // Update item
        $u_item = $pdo->prepare("UPDATE transaction_items SET unit_price = ?, subtotal = ? WHERE id = ?");
        $u_item->execute([$unit_price, $qty * $unit_price, $item['id']]);
        
        $total += ($qty * $unit_price);
    }
    
    // Update Transaction
    if ($total > 0) {
        $upd = $pdo->prepare("UPDATE transactions SET total_amount = ? WHERE id = ?");
        $upd->execute([$total, $t['id']]);
        echo "Fixed Transaction " . $t['reference_no'] . ": RM " . number_format($total, 2) . "<br>";
    }
}
echo "<h3>ALL DONEEEE.</h3>";
?>
