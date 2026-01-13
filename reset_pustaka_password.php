<?php
// reset_pustaka_password.php
require 'config/database.php';

$username = 'pustakar_sup';
$new_pass = 'Supplier123!';
$hashed = password_hash($new_pass, PASSWORD_DEFAULT);

try {
    $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE username = ?");
    $stmt->execute([$hashed, $username]);
    
    if ($stmt->rowCount() > 0) {
        echo "<h1>Password Reset Successful</h1>";
        echo "User: <strong>$username</strong><br>";
        echo "New Password: <strong>$new_pass</strong>";
    } else {
        echo "<h1>User Not Found</h1>";
        // Check if user exists at all
        $check = $pdo->prepare("SELECT * FROM users WHERE username = ?");
        $check->execute([$username]);
        if ($check->fetch()) {
             echo "User exists but password was same/not updated.";
        } else {
             echo "User '$username' does not exist in the database.";
        }
    }

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
