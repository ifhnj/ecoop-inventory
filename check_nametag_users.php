<?php
require_once 'config/database.php';

echo "<h2>🕵️ Checking Supplier Users...</h2>";

$sql = "SELECT id, username, full_name, role FROM users WHERE role = 'supplier'";
$users = $pdo->query($sql)->fetchAll();

if (empty($users)) {
    echo "❌ No supplier users found in database!<br>";
} else {
    echo "<table border='1'><tr><th>ID</th><th>Username</th><th>Full Name</th><th>Matches 'Tanda Nama'?</th></tr>";
    foreach ($users as $u) {
        $match = stripos($u['full_name'], 'Tanda Nama') !== false ? '✅ YES' : '❌ NO';
        echo "<tr><td>{$u['id']}</td><td>{$u['username']}</td><td>{$u['full_name']}</td><td>$match</td></tr>";
    }
    echo "</table>";
}
?>
