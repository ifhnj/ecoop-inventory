<?php
require_once 'config/database.php';

echo "<h2>🔎 ID/User verification</h2>";
$stmt = $pdo->query("SELECT id, username, role, status FROM users");
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (count($users) > 0) {
    echo "<table border='1' cellpadding='5'><tr><th>ID</th><th>Username</th><th>Role</th><th>Status</th></tr>";
    foreach ($users as $u) {
        echo "<tr>";
        echo "<td>{$u['id']}</td>";
        echo "<td>{$u['username']}</td>";
        echo "<td>{$u['role']}</td>";
        echo "<td>{$u['status']}</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "No users found.";
}
?>
