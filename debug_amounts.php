<?php
// debug_amounts.php
require_once 'config/database.php';

echo "<h2>Checking Zero Amount Transactions</h2>";

// Find transactions with 0 amount
$stmt = $pdo->query("SELECT * FROM transactions WHERE total_amount = 0 AND type='in' ORDER BY id DESC LIMIT 10");
$zeros = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (empty($zeros)) {
    echo "No zero amount transactions found.<br>";
} else {
    echo "Found " . count($zeros) . " transactions with 0 amount.<br>";
    foreach ($zeros as $t) {
        echo "<hr>";
        echo "<strong>Ref:</strong> " . $t['reference_no'] . " (ID: " . $t['id'] . ")<br>";
        
        // Check items
        $istmt = $pdo->prepare("SELECT * FROM transaction_items WHERE transaction_id = ?");
        $istmt->execute([$t['id']]);
        $items = $istmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "Items count: " . count($items) . "<br>";
        echo "<table border='1'><tr><th>Prod ID</th><th>Name</th><th>Qty</th><th>Item Price</th><th>Master Cost</th></tr>";
        $calc_total = 0;
        foreach ($items as $i) {
            // Fetch product details
            $p_stmt = $pdo->prepare("SELECT name, price_cost FROM products WHERE id = ?");
            $p_stmt->execute([$i['product_id']]);
            $prod = $p_stmt->fetch(PDO::FETCH_ASSOC);

            echo "<tr>";
            echo "<td>" . $i['product_id'] . "</td>";
            echo "<td>" . htmlspecialchars($prod['name'] ?? 'Unknown') . "</td>";
            echo "<td>" . $i['quantity'] . "</td>";
            echo "<td>" . ($i['unit_price'] ?? 'NULL') . "</td>";
            echo "<td>" . ($prod['price_cost'] ?? 'NULL') . "</td>";
            echo "</tr>";
            
            // If price exists, calc
            $price_to_use = ($i['unit_price'] > 0) ? $i['unit_price'] : ($prod['price_cost'] ?? 0);
            $calc_total += $i['quantity'] * $price_to_use;
        }
        echo "</table>";
        echo "Calculated Total (Using Best Guess): " . number_format($calc_total, 2) . "<br>";
        
        // Auto-fix if we have a calculated value but DB is 0
        if ($calc_total > 0 && $t['total_amount'] == 0) {
             echo "<b>RECOMMENDATION: Run fix_zero_calc.php again (it might have missed this?)</b><br>";
        }
    }
}

// Check if transaction_items has a price column
$cols = $pdo->query("DESCRIBE transaction_items")->fetchAll(PDO::FETCH_COLUMN);
echo "<hr><strong>transaction_items Columns:</strong> " . implode(", ", $cols);
?>
