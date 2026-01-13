<?php
// fix_zero_calc.php
require_once 'config/database.php';

echo "<h2>Fixing Zero Amount Transactions...</h2>";

// 1. Get bad transactions
$stmt = $pdo->query("SELECT id, reference_no FROM transactions WHERE total_amount = 0 AND type='in'");
$bad_trans = $stmt->fetchAll();

if (empty($bad_trans)) {
    die("✅ No zero amount transactions found. All good!");
}

echo "Found " . count($bad_trans) . " transactions to fix.<br><br>";

$fixed = 0;

foreach ($bad_trans as $t) {
    echo "Processing <strong>" . $t['reference_no'] . "</strong>... ";
    
    // 2. Get Items for this transaction
    $istmt = $pdo->prepare("SELECT * FROM transaction_items WHERE transaction_id = ?");
    $istmt->execute([$t['id']]);
    $items = $istmt->fetchAll(PDO::FETCH_ASSOC);
    
    $total = 0;
    
    foreach ($items as $item) {
        $qty = $item['quantity'];
        $price = $item['unit_price']; // Check column name carefully
        
        // If price is missing/zero, fallback to product cost
        if ($price <= 0 || is_null($price)) {
            // Check if 'price' or 'unit_price' column exists or if we need to fetch from products
            // Assuming transaction_items has `unit_price` based on stock_in.php code
            // But if that is 0, fetch from products
            $p_stmt = $pdo->prepare("SELECT price_cost FROM products WHERE id = ?");
            $p_stmt->execute([$item['product_id']]);
            $product_cost = $p_stmt->fetchColumn();
            
            $price = $product_cost ?: 0;
            
            // Update the item price too for consistency
            if ($price > 0) {
                $upd_item = $pdo->prepare("UPDATE transaction_items SET unit_price = ?, subtotal = ? WHERE id = ?");
                $upd_item->execute([$price, $qty * $price, $item['id']]);
            }
        }
        
        $total += ($qty * $price);
    }
    
    // 3. Update Transaction
    if ($total > 0) {
        $upd = $pdo->prepare("UPDATE transactions SET total_amount = ? WHERE id = ?");
        $upd->execute([$total, $t['id']]);
        echo "<span style='color:green'>Fixed! Total: RM $total</span><br>";
        $fixed++;
    } else {
        echo "<span style='color:red'>Failed (Total still 0, check product costs)</span><br>";
    }
}

echo "<h3>Done. Fixed $fixed transactions.</h3>";
?>
