<?php
require_once __DIR__ . '/config/database.php';

echo "<h1>Supplier Account Audit</h1>";

// 1. List All Users with role='supplier'
echo "<h3>Users (Role='supplier')</h3>";
$users = $pdo->query("SELECT id, username, full_name FROM users WHERE role = 'supplier'")->fetchAll(PDO::FETCH_ASSOC);
if ($users) {
    echo "<table border='1'><tr><th>ID</th><th>Username</th><th>Full Name</th></tr>";
    foreach($users as $u) {
        echo "<tr><td>{$u['id']}</td><td>{$u['username']}</td><td>{$u['full_name']}</td></tr>";
    }
    echo "</table>";
} else {
    echo "NO 'supplier' users found.<br>";
}

// 2. List All Suppliers and their Linked User ID
echo "<h3>Suppliers Table</h3>";
$suppliers = $pdo->query("SELECT s.id, s.name, s.user_id, u.username as linked_username, u.role as linked_role 
                          FROM suppliers s 
                          LEFT JOIN users u ON s.user_id = u.id")->fetchAll(PDO::FETCH_ASSOC);

echo "<table border='1'><tr><th>ID</th><th>Supplier Name</th><th>Linked User ID</th><th>Linked Username</th><th>Linked Role</th></tr>";
foreach($suppliers as $s) {
    $alert = ($s['linked_role'] !== 'supplier') ? "style='background-color: #ffcccc;'" : "";
    echo "<tr $alert>
            <td>{$s['id']}</td>
            <td>{$s['name']}</td>
            <td>{$s['user_id']}</td>
            <td>{$s['linked_username']}</td>
            <td>{$s['linked_role']}</td>
          </tr>";
}
echo "</table>";
?>
