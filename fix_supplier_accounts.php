<?php
require_once __DIR__ . '/config/database.php';

echo "<h1>Fixing Supplier Accounts...</h1>";

$suppliers = $pdo->query("SELECT * FROM suppliers")->fetchAll(PDO::FETCH_ASSOC);

echo "<table border='1'><tr><th>Supplier</th><th>Username</th><th>Password</th><th>Status</th></tr>";

foreach ($suppliers as $s) {
    // Generate username from supplier name
    $cleanName = preg_replace('/[^a-zA-Z0-9]/', '', $s['name']); // remove spaces/symbols
    $username = strtolower(substr($cleanName, 0, 8)) . "_sup";
    $password = password_hash("password123", PASSWORD_DEFAULT);
    
    // Check if user exists by USERNAME
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $userId = $stmt->fetchColumn();

    $status = "";
    if ($userId) {
        $status = "User existed (Username), updated link & password.";
        $pdo->prepare("UPDATE users SET role = 'supplier', full_name = ?, password = ? WHERE id = ?")->execute([$s['name'], $password, $userId]);
    } else {
        // Check if user exists by EMAIL
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$s['email']]);
        $userId = $stmt->fetchColumn();

        if ($userId) {
            $status = "User existed (Email), updated link & password.";
            $pdo->prepare("UPDATE users SET role = 'supplier', full_name = ?, username = ?, password = ? WHERE id = ?")->execute([$s['name'], $username, $password, $userId]);
        } else {
            $status = "Created new user.";
            $stmt = $pdo->prepare("INSERT INTO users (username, password, role, full_name, email) VALUES (?, ?, 'supplier', ?, ?)");
            $stmt->execute([$username, $password, $s['name'], $s['email']]);
            $userId = $pdo->lastInsertId();
        }
    }

    // Link Supplier to User
    $pdo->prepare("UPDATE suppliers SET user_id = ? WHERE id = ?")->execute([$userId, $s['id']]);

    echo "<tr>
            <td>{$s['name']}</td>
            <td><strong>$username</strong></td>
            <td>$password</td>
            <td>$status</td>
          </tr>";
}
echo "</table>";
echo "<br><br><a href='auth/login.php' target='_blank'>Go to Login Page</a>";
?>
