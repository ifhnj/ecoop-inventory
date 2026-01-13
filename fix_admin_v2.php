<?php
require_once 'config/database.php';

$desired_user = 'admin';
$desired_email = 'admin@ecoop.com';
$password = 'admin123';
$hashed = password_hash($password, PASSWORD_DEFAULT);

echo "Attempting to set Admin account...<br>";

// 1. Check by Username
$stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
$stmt->execute([$desired_user]);
$u_user = $stmt->fetch();

// 2. Check by Email
$stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
$stmt->execute([$desired_email]);
$u_email = $stmt->fetch();

if ($u_user) {
    echo "User 'admin' found (ID: {$u_user['id']}). Updating password/role...<br>";
    $pdo->prepare("UPDATE users SET password=?, role='admin', status='active', email=? WHERE id=?")
        ->execute([$hashed, $desired_email, $u_user['id']]);
    echo "Updated successfully.<br>";
} elseif ($u_email) {
    echo "User with email 'admin@ecoop.com' found (ID: {$u_email['id']}, Current User: {$u_email['username']}). Updating to 'admin'...<br>";
    // Check if conflicting username exists? No, we already checked $u_user was false.
    // So safe to rename this user to 'admin'
    $pdo->prepare("UPDATE users SET password=?, role='admin', status='active', username=? WHERE id=?")
        ->execute([$hashed, $desired_user, $u_email['id']]);
    echo "Updated successfully (Renamed to admin).<br>";
} else {
    echo "No existing user found. Creating new...<br>";
    $pdo->prepare("INSERT INTO users (username, email, password, full_name, role, status) VALUES (?, ?, ?, 'System Administrator', 'admin', 'active')")
        ->execute([$desired_user, $desired_email, $hashed]);
    echo "Created successfully.<br>";
}

echo "Done. Credentials: admin / admin123";
?>
