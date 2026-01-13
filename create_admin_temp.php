<?php
require_once 'config/database.php';

$username = 'admin';
$password = 'admin123';
$role = 'admin';
$email = 'admin@ecoop.com';

// Check who owns the email
$stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
$stmt->execute([$email]);
$existing = $stmt->fetch();

if ($existing) {
    echo "Found existing user with email '$email': " . $existing['username'] . "<br>";
    // Reset this user
    $hashed = password_hash($password, PASSWORD_DEFAULT);
    $upd = $pdo->prepare("UPDATE users SET password = ?, role = 'admin', status = 'active', username = ? WHERE email = ?");
    if ($upd->execute([$hashed, $username, $email])) {
        echo "UPDATED existing account to Admin.<br>Username: $username<br>Password: $password";
    } else {
        echo "Failed to update existing account.";
    }
} else {
    // Retry insert with unique username check handled
    $hashed = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT INTO users (username, password, full_name, role, email, status) VALUES (?, ?, 'System Administrator', ?, ?, 'active')");
    if ($stmt->execute([$username, $hashed, $role, $email])) {
        echo "CREATED new Admin account.<br>Username: $username<br>Password: $password";
    } else {
        echo "Failed to create account (Unknown Error).";
    }
}
?>
