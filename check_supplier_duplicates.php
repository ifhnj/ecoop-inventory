<?php
require_once __DIR__ . '/config/database.php';

echo "<h1>Check Duplicate Suppliers</h1>";

// Check Users with role 'supplier'
echo "<h3>Users (Role='supplier')</h3>";
$users = $pdo->query("SELECT id, username, full_name, email, created_at FROM users WHERE role = 'supplier' ORDER BY full_name")->fetchAll(PDO::FETCH_ASSOC);

if (empty($users)) {
    echo "No supplier users found.<br>";
} else {
    echo "<table border='1'><tr><th>ID</th><th>Username</th><th>Full Name</th><th>Email</th><th>Created At</th></tr>";
    foreach ($users as $u) {
        echo "<tr>";
        foreach ($u as $k => $v) echo "<td>$v</td>";
        echo "</tr>";
    }
    echo "</table>";
}

// Check if any names appear more than once
$names = array_column($users, 'full_name');
$counts = array_count_values($names);
$dupes = array_filter($counts, function($c) { return $c > 1; });

if (!empty($dupes)) {
    echo "<h3>⚠️ Duplicates Detected!</h3>";
    foreach ($dupes as $name => $count) {
        echo "<strong>$name</strong> appears $count times.<br>";
    }
} else {
    echo "<h3>✅ No Name Duplicates.</h3>";
}
?>
