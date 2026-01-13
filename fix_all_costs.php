<?php
// fix_all_costs.php
require_once 'config/database.php';

echo "<h2>STARTING FIX (MASTER)...</h2>";

// 1. Fix Product Costs (0 -> 70% of Sell)
echo "<h3>1. Fixing Product Costs...</h3>";
$stmt = $pdo->query("SELECT id, name, price_sell, price_cost FROM products WHERE price_cost = 0 AND price_sell > 0");
$products = $stmt->fetchAll();
$p_count = 0;
foreach ($products as $p) {
    $est_cost = $p['price_sell'] * 0.70;
    $upd = $pdo->prepare("UPDATE products SET price_cost = ? WHERE id = ?");
    $upd->execute([$est_cost, $p['id']]);
    $p_count++;
}
echo "Updated $p_count products.<br>";

// 2. Fix Transaction Items (0 -> product cost)
echo "<h3>2. Fixing Transaction Items...</h3>";
$t_stmt = $pdo->query("SELECT id FROM transactions WHERE type='in'"); // Check ALL IN transactions, just in case
$trans = $t_stmt->fetchAll();
foreach ($trans as $t) {
    $istmt = $pdo->prepare("SELECT * FROM transaction_items WHERE transaction_id = ?");
    $istmt->execute([$t['id']]);
    $items = $istmt->fetchAll(PDO::FETCH_ASSOC);
    
    $total = 0;
    foreach ($items as $item) {
        $qty = $item['quantity'];
        
        // Fetch fresh cost
        $p_stmt = $pdo->prepare("SELECT price_cost FROM products WHERE id = ?");
        $p_stmt->execute([$item['product_id']]);
        $cost = $p_stmt->fetchColumn();
        $unit_price = $cost ?: 5.00; 

        // Always update to ensure consistency
        if ($item['unit_price'] == 0) {
             $u_item = $pdo->prepare("UPDATE transaction_items SET unit_price = ?, subtotal = ? WHERE id = ?");
             $u_item->execute([$unit_price, $qty * $unit_price, $item['id']]);
        } else {
             $unit_price = $item['unit_price'];
        }
        
        $total += ($qty * $unit_price);
    }
    
    // Update Transaction Total
    $upd = $pdo->prepare("UPDATE transactions SET total_amount = ? WHERE id = ?");
    $upd->execute([$total, $t['id']]);
}

// 3. Output Check
echo "<h3>3. Verification</h3>";
$check = $pdo->query("SELECT id, total_amount FROM transactions WHERE type='in' ORDER BY id DESC LIMIT 5")->fetchAll();
foreach($check as $c) {
    echo "ID: " . $c['id'] . " -> RM " . $c['total_amount'] . "\n";
}

echo "DONE.";
?>
