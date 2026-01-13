<?php
require_once 'config/database.php';

echo "<h1>🔍 Debugging Users Table</h1>";

$users = $pdo->query("SELECT id, username, full_name, role, status FROM users")->fetchAll();

echo "<table border='1'><tr><th>ID</th><th>Username</th><th>Name</th><th>Role</th><th>Status</th></tr>";
foreach ($users as $u) {
    echo "<tr>
        <td>{$u['id']}</td>
        <td>{$u['username']}</td>
        <td>{$u['full_name']}</td>
        <td>{$u['role']}</td>
        <td>{$u['status']}</td>
    </tr>";
}
echo "</table>";

echo "<h2>Checking for 'sup_nametag':</h2>";
$chk = $pdo->query("SELECT * FROM users WHERE username='sup_nametag'")->fetch();
if ($chk) {
    echo "✅ FOUND! ID: " . $chk['id'];
} else {
    echo "❌ NOT FOUND.";
}
?>
