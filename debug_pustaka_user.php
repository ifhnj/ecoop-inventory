<?php
// debug_pustaka_user.php
require 'config/database.php';

echo "<h1>User Debug Info</h1>";

function checkUser($pdo, $u) {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->execute([$u]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    echo "<h3>Checking User: $u</h3>";
    if ($user) {
        echo "Found! Name: {$user['full_name']}, Role: {$user['role']}, Status: {$user['status']}<br>";
        return true;
    } else {
        echo "Not Found.<br>";
        return false;
    }
}

checkUser($pdo, 'pustakar_sup');
checkUser($pdo, 'sup_pustakarak');

echo "<h3>All Supplier Users:</h3>";
$stmt = $pdo->query("SELECT id, username, full_name FROM users WHERE role = 'supplier'");
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);
foreach ($users as $u) {
    echo "ID: {$u['id']} | User: <strong>{$u['username']}</strong> | Name: {$u['full_name']}<br>";
}

// Reset password for pustakar_sup if exists
$target = 'pustakar_sup';
$pass = 'Supplier123!';
$hashed = password_hash($pass, PASSWORD_DEFAULT);
$stmt = $pdo->prepare("UPDATE users SET password = ? WHERE username = ?");
$stmt->execute([$hashed, $target]);

if ($stmt->rowCount() > 0) {
    echo "<br><strong>Password successfully reset for '$target' to '$pass'</strong>";
} else {
    // If not found, maybe create it or reset the OTHER one?
    // Let's reset sup_pustakarak too if it exists
    $target2 = 'sup_pustakarak';
    $stmt2 = $pdo->prepare("UPDATE users SET password = ? WHERE username = ?");
    $stmt2->execute([$hashed, $target2]);
    if ($stmt2->rowCount() > 0) {
        echo "<br><strong>Password successfully reset for '$target2' to '$pass'</strong>";
    }
}
?>
