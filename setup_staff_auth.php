<?php
// setup_staff_auth.php (Updated)
require_once 'config/database.php';

echo "<h2>🔐 Updating Staff Credentials...</h2>";

try {
    $old_user = 'staff_koop';
    $new_user = 'staff_koperasi';
    $new_pass = 'KoperasiSSAJ123#';
    $hash = password_hash($new_pass, PASSWORD_DEFAULT);

    // 1. Check if OLD user exists
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->execute([$old_user]);
    $oldID = $stmt->fetchColumn();

    if ($oldID) {
        // Rename and update password
        $sql = "UPDATE users SET username = ?, password = ? WHERE id = ?";
        $pdo->prepare($sql)->execute([$new_user, $hash, $oldID]);
        echo "✅ Renamed '$old_user' to '<strong>$new_user</strong>' and updated password.<br>";
    } else {
        // Check if NEW user exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->execute([$new_user]);
        $newID = $stmt->fetchColumn();

        if ($newID) {
            // Just update password to be sure
            $pdo->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([$hash, $newID]);
             echo "✅ Account '<strong>$new_user</strong>' exists. Password updated to fixed value.<br>";
        } else {
            // Create new
            $full_name = 'Koperasi Staff (General)';
            $email = 'staff@ecoop.com';
            $sql = "INSERT INTO users (username, password, full_name, email, role, status) VALUES (?, ?, ?, ?, 'staff', 'active')";
            $pdo->prepare($sql)->execute([$new_user, $hash, $full_name, $email]);
            echo "✅ Created new account: <strong>$new_user</strong>.<br>";
        }
    }
    
    // Ensure columns exist (Just in case valid re-run)
    try {
        $pdo->query("SELECT phone FROM users LIMIT 1");
    } catch (PDOException $e) {
        $pdo->exec("ALTER TABLE users ADD COLUMN phone VARCHAR(20) AFTER email");
    }
    try {
        $pdo->query("SELECT address FROM users LIMIT 1");
    } catch (PDOException $e) {
        $pdo->exec("ALTER TABLE users ADD COLUMN address TEXT AFTER phone");
    }

    echo "<h3>Credentials Updated!</h3>";
    echo "<p>Username: <strong>$new_user</strong><br>Password: <strong>$new_pass</strong></p>";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
