<?php
require_once __DIR__ . '/config/database.php';

echo "<h1>Cleaning Orphan Notifications</h1>";

// 1. Get all notifications with PO references
$stmt = $pdo->query("SELECT id, message FROM notifications WHERE message LIKE '%PO-%'");
$notifs = $stmt->fetchAll();

$deleted = 0;

foreach ($notifs as $n) {
    if (preg_match('/(PO-\d+-\d+)/', $n['message'], $matches)) {
        $ref = $matches[1];
        
        // Check if transaction exists
        $check = $pdo->prepare("SELECT COUNT(*) FROM transactions WHERE reference_no = ?");
        $check->execute([$ref]);
        
        if ($check->fetchColumn() == 0) {
            // Transaction doesn't exist -> Delete Notification
            $pdo->prepare("DELETE FROM notifications WHERE id = ?")->execute([$n['id']]);
            echo "🗑️ Deleted Notification ID {$n['id']} (Ref $ref not found)<br>";
            $deleted++;
        }
    }
}

if ($deleted === 0) {
    echo "✅ No orphan notifications found. All clean!";
} else {
    echo "<hr><h3>Total Cleared: $deleted</h3>";
}
?>
