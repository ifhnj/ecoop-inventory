<?php
require_once 'config/database.php';
echo "<h2>🕵️ Debugging Return Data</h2>";

try {
    // 1. Check Count
    $count = $pdo->query("SELECT COUNT(*) FROM transactions WHERE type='return_out'")->fetchColumn();
    echo "Total Return Transactions: <strong>$count</strong><br>";

    // 2. List recent
    $rows = $pdo->query("
        SELECT t.id, t.reference_no, t.status, t.delivery_status, t.created_at, u.username
        FROM transactions t 
        LEFT JOIN users u ON t.user_id = u.id 
        WHERE t.type='return_out' 
        ORDER BY t.created_at DESC 
        LIMIT 10
    ")->fetchAll(PDO::FETCH_ASSOC);

    if ($count > 0) {
        echo "<table border='1' cellpadding='5'><tr><th>ID</th><th>Ref</th><th>Status</th><th>Del Status</th><th>User</th><th>Date</th></tr>";
        foreach ($rows as $r) {
            echo "<tr>
                <td>{$r['id']}</td>
                <td>{$r['reference_no']}</td>
                <td>{$r['status']}</td>
                <td>{$r['delivery_status']}</td>
                <td>{$r['username']}</td>
                <td>{$r['created_at']}</td>
            </tr>";
        }
        echo "</table>";
    } else {
        echo "❌ No data found. Seed script might have failed silently.";
    }

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
