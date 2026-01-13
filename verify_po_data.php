<?php
require_once __DIR__ . '/config/database.php';

echo "<h1>PO Data Verification</h1>";

// Check Transactions (IN)
$pos = $pdo->query("SELECT id, reference_no, total_amount, status FROM transactions WHERE type = 'in' ORDER BY id DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);

echo "<h3>Recent Purchase Orders (type='in')</h3>";
if ($pos) {
    echo "<table border='1' cellpadding='5'><tr><th>ID</th><th>Ref</th><th>Amount</th><th>Status</th></tr>";
    foreach($pos as $p) {
        echo "<tr><td>{$p['id']}</td><td>{$p['reference_no']}</td><td>{$p['total_amount']}</td><td>{$p['status']}</td></tr>";
    }
    echo "</table>";
} else {
    echo "NO Purchase Orders found.<br>";
}

// Check Returns
$rets = $pdo->query("SELECT id, reference_no, total_amount, status FROM transactions WHERE type = 'return_out' ORDER BY id DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);

echo "<h3>Recent Returns (type='return_out')</h3>";
if ($rets) {
    echo "<table border='1' cellpadding='5'><tr><th>ID</th><th>Ref</th><th>Amount</th><th>Status</th></tr>";
    foreach($rets as $p) {
        echo "<tr><td>{$p['id']}</td><td>{$p['reference_no']}</td><td>{$p['total_amount']}</td><td>{$p['status']}</td></tr>";
    }
    echo "</table>";
} else {
    echo "NO Returns found.<br>";
}

echo "<hr><a href='transactions/orders.php'>Go to Order Management</a>";
?>
