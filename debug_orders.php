<?php
require_once 'config/database.php';

echo "<h2>🕵️ Debugging Orders Data</h2>";

// 1. Raw Count of 'in' transactions
$count = $pdo->query("SELECT COUNT(*) FROM transactions WHERE type='in'")->fetchColumn();
echo "Total 'in' Transactions: $count<br>";

// 2. Dump first 5 'in' transactions
if ($count > 0) {
    echo "<h3>First 5 Records:</h3>";
    $stmt = $pdo->query("SELECT id, user_id, status, delivery_status, created_at FROM transactions WHERE type='in' LIMIT 5");
    echo "<table border='1'><tr><th>ID</th><th>User ID</th><th>Status</th><th>Del. Status</th><th>Date</th></tr>";
    while ($r = $stmt->fetch()) {
        echo "<tr><td>{$r['id']}</td><td>{$r['user_id']}</td><td>{$r['status']}</td><td>{$r['delivery_status']}</td><td>{$r['created_at']}</td></tr>";
    }
    echo "</table>";
}

// 3. Check Users
echo "<h3>Valid Users (Admin/Staff)</h3>";
$stmt = $pdo->query("SELECT id, username, role FROM users WHERE role IN ('admin', 'staff')");
while ($u = $stmt->fetch()) {
    echo "User: {$u['username']} (ID: {$u['id']}, Role: {$u['role']})<br>";
}

// 4. Check for Orphaned Transactions
$orphans = $pdo->query("SELECT COUNT(*) FROM transactions t LEFT JOIN users u ON t.user_id = u.id WHERE t.type='in' AND u.id IS NULL")->fetchColumn();
echo "<h3>Orphaned Transactions (Invalid User ID): $orphans</h3>";

?>
