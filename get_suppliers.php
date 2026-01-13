<?php
require_once 'config/database.php';
$stmt = $pdo->query("SELECT id, username, 'password123' as default_pass, role, full_name FROM users WHERE role='supplier' LIMIT 5");
echo "<table border='1'><tr><th>ID</th><th>Username</th><th>Name</th><th>Role</th></tr>";
while ($row = $stmt->fetch()) {
    echo "<tr><td>{$row['id']}</td><td>{$row['username']}</td><td>{$row['full_name']}</td><td>{$row['role']}</td></tr>";
}
echo "</table>";
?>
