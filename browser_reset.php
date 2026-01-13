<?php
// browser_reset.php
require 'config/database.php';

$target = 'pustakar_sup';
$new_pass = '123456';
$hash = password_hash($new_pass, PASSWORD_DEFAULT);

echo "<h1>Password Reset Tool</h1>";

// 1. Check if user exists
$stmt = $pdo->prepare("SELECT id, username FROM users WHERE username = ?");
$stmt->execute([$target]);
$user = $stmt->fetch();

if ($user) {
    echo "<p>✅ User '$target' found (ID: {$user['id']}).</p>";
    
    // 2. Reset
    $update = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
    $update->execute([$hash, $user['id']]);
    
    echo "<h2>Password Changed!</h2>";
    echo "<p>Username: <strong>$target</strong></p>";
    echo "<p>New Password: <strong>$new_pass</strong></p>";
    echo "<a href='auth/login.php'>Go to Login</a>";
    
} else {
    echo "<h1>❌ User '$target' NOT FOUND</h1>";
    echo "<p>Available users:</p><ul>";
    
    $all = $pdo->query("SELECT username FROM users")->fetchAll(PDO::FETCH_COLUMN);
    foreach ($all as $u) {
        echo "<li>$u</li>";
    }
    echo "</ul>";
}
?>
