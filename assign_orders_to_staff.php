<?php
// assign_orders_to_staff.php
require_once 'config/database.php';

echo "<h2>👮 Assigning P.O. to Staff...</h2>";

try {
    $pdo->beginTransaction();

    // 1. Get 'staff_koperasi' ID
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = 'staff_koperasi'");
    $stmt->execute();
    $staffID = $stmt->fetchColumn();

    if (!$staffID) {
        die("❌ User 'staff_koperasi' not found.");
    }

    echo "Target Staff ID: $staffID<br>";

    // 2. Update ALL 'in' transactions
    $upd = $pdo->prepare("UPDATE transactions SET user_id = ? WHERE type = 'in'");
    $upd->execute([$staffID]);
    $count = $upd->rowCount();

    echo "✅ Assigned $count Purchase Orders to 'staff_koperasi'.<br>";

    // 3. Verify Data Presence
    $check = $pdo->query("SELECT COUNT(*) FROM transactions WHERE type='in'")->fetchColumn();
    echo "Total Purchase Orders in DB: $check<br>";

    $pdo->commit();

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo "Error: " . $e->getMessage();
}
?>
