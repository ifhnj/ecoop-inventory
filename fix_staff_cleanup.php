<?php
// fix_staff_cleanup.php
require_once 'config/database.php';

echo "<h2>箒 Cleaning up Staff Accounts...</h2>";

try {
    $pdo->beginTransaction();

    // 1. Get Target User (staff_koperasi)
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = 'staff_koperasi'");
    $stmt->execute();
    $targetID = $stmt->fetchColumn();

    if (!$targetID) {
        die("❌ Error: User 'staff_koperasi' not found. Please run Update Staff.bat first.");
    }
    echo "Target Staff ID: $targetID (staff_koperasi)<br>";

    // 2. Find old staff to remove (Anyone with role 'staff' who is NOT the target)
    $stmt = $pdo->query("SELECT id, username FROM users WHERE role = 'staff' AND id != $targetID");
    $old_staff = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (count($old_staff) > 0) {
        $ids = [];
        foreach ($old_staff as $s) {
            $ids[] = $s['id'];
            echo "Found old staff: <strong>{$s['username']}</strong> (ID: {$s['id']})<br>";
        }
        $inQuery = implode(',', $ids);

        // 3. Reassign Transactions
        // Check if transactions table exists and has user_id
        try {
            $updateTrans = $pdo->exec("UPDATE transactions SET user_id = $targetID WHERE user_id IN ($inQuery)");
            echo "✅ Reassigned $updateTrans transactions to staff_koperasi.<br>";
        } catch (Exception $ex) {
            echo "Warning (Transactions): " . $ex->getMessage() . "<br>";
        }

        // 4. Delete Old Staff
        $del = $pdo->exec("DELETE FROM users WHERE id IN ($inQuery)");
        echo "✅ Deleted $del old staff account(s).<br>";
        
    } else {
        echo "No other staff accounts found. Clean.<br>";
    }

    $pdo->commit();
    echo "<h3>✅ Cleanup Complete. Only 'staff_koperasi' remains.</h3>";

    // Show current users verification
    echo "<hr><strong>Current Users:</strong><br>";
    $final = $pdo->query("SELECT username, role, status FROM users ORDER BY role, username");
    while ($row = $final->fetch()) {
        echo "{$row['username']} ({$row['role']}) - {$row['status']}<br>";
    }

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo "Error: " . $e->getMessage();
}
?>
