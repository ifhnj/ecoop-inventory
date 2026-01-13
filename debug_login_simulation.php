<?php
// debug_login_simulation.php
require 'config/database.php';

$username = 'pustakar_sup';
$password = 'Supplier123!';

echo "--- LOGIN SIMULATION ---\n";
echo "Attempting login for: $username / $password\n\n";

// 1. Check Schema
echo "1. Checking Schema...\n";
$stmt = $pdo->query("DESCRIBE users");
$columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
foreach ($columns as $c) {
    if ($c['Field'] === 'password') {
        echo "   Password Column Type: " . $c['Type'] . "\n";
        if (strpos($c['Type'], 'varchar') !== false) {
            preg_match('/\d+/', $c['Type'], $matches);
            if ($matches[0] < 60) {
                echo "   [CRITICAL WARNING] Column too short for Bcrypt hash! Needs 60+, has " . $matches[0] . "\n";
            } else {
                echo "   [OK] Column length sufficient.\n";
            }
        }
    }
}
echo "\n";

// 2. Fetch User
echo "2. Fetching User...\n";
$stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
$stmt->execute([$username]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    die("[FAIL] User '$username' not found in database.\n");
}

echo "   User ID: " . $user['id'] . "\n";
echo "   Stored Hash: " . $user['password'] . "\n";
echo "   Hash Length: " . strlen($user['password']) . "\n";

// 3. Verify Password
echo "\n3. Testing password_verify()...\n";
$verification = password_verify($password, $user['password']);

if ($verification) {
    echo "   [SUCCESS] password_verify returned TRUE.\n";
    echo "   Login SHOULD work.\n";
} else {
    echo "   [FAIL] password_verify returned FALSE.\n";
    echo "   The password stored does not match 'Supplier123!'.\n";
    
    // Attempt re-hash and update to confirm fix
    echo "\n4. Attempting Re-Correction...\n";
    $new_hash = password_hash($password, PASSWORD_DEFAULT);
    echo "   New Hash: $new_hash\n";
    echo "   New Len: " . strlen($new_hash) . "\n";
    
    $upd = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
    $upd->execute([$new_hash, $user['id']]);
    echo "   Database updated.\n";
    
    // Re-verify
    if (password_verify($password, $new_hash)) {
        echo "   [SUCCESS] Re-verification passed.\n";
    }
}
?>
