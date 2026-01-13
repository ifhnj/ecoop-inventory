<?php
require_once 'config/database.php';
echo "<h2>🔍 Validating Returns Data Visibility</h2>";

// 1. Raw Count
$raw_count = $pdo->query("SELECT COUNT(*) FROM transactions WHERE type='return_out'")->fetchColumn();
echo "Raw 'return_out' Count in DB: <strong>$raw_count</strong><br>";

// 2. Inner Join Count (The original query)
$join_count = $pdo->query("SELECT COUNT(*) FROM transactions t JOIN users u ON t.user_id = u.id WHERE t.type='return_out'")->fetchColumn();
echo "Count visible with INNER JOIN: <strong>$join_count</strong><br>";

// 3. User Check
if ($raw_count > 0 && $join_count == 0) {
    echo "<h3 style='color:red;'>⚠️ PROBLEM IDENTIFIED: User ID Mismatch</h3>";
    echo "Transactions exist but are not linked to a valid User ID.<br>";
    $txs = $pdo->query("SELECT id, user_id FROM transactions WHERE type='return_out' LIMIT 5")->fetchAll();
    echo "Sample Transactions User IDs: ";
    foreach($txs as $t) echo "[Tx:{$t['id']} -> User:{$t['user_id']}] ";
    echo "<br>Existing User IDs in DB: ";
    $uids = $pdo->query("SELECT id FROM users")->fetchAll(PDO::FETCH_COLUMN);
    echo implode(', ', $uids);
} else {
    echo "<h3 style='color:green;'>✅ Data Linkage Looks OK</h3>";
}
?>
