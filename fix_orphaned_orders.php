<?php
// fix_orphaned_orders.php
require_once 'config/database.php';

echo "<h2>🚑 Fixing Invisible Orders (Orphaned Data)</h2>";

try {
    $pdo->beginTransaction();

    // 1. Find a Valid User to own these orders
    // Try to find 'staff_koperasi', else 'admin'
    $stmt = $pdo->prepare("SELECT id, username FROM users WHERE username = 'staff_koperasi' OR role = 'admin' LIMIT 1");
    $stmt->execute();
    $validUser = $stmt->fetch();

    if (!$validUser) {
        die("❌ No valid user found to assign orders to.");
    }

    $validID = $validUser['id'];
    echo "Using valid user: <strong>{$validUser['username']}</strong> (ID: $validID)<br>";

    // 2. Count Orphans
    // Transactions where user_id does NOT exist in users table
    $sqlCount = "SELECT COUNT(*) FROM transactions WHERE user_id NOT IN (SELECT id FROM users)";
    $count = $pdo->query($sqlCount)->fetchColumn();

    if ($count > 0) {
        echo "Found $count orphaned transactions (User ID does not exist).<br>";
        
        // 3. Update Orphans
        $upd = $pdo->prepare("UPDATE transactions SET user_id = ? WHERE user_id NOT IN (SELECT id FROM users)");
        $upd->execute([$validID]);
        
        echo "✅ Reassigned $count transactions to User ID $validID.<br>";
    } else {
        echo "No orphaned transactions found.<br>";
    }

    // 4. Double Check Total In-Orders
    $total = $pdo->query("SELECT COUNT(*) FROM transactions WHERE type='in'")->fetchColumn();
    echo "Total Purchase Orders in DB: $total<br>";

    $pdo->commit();

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo "Error: " . $e->getMessage();
}
?>
