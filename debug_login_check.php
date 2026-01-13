<?php
// debug_login_check.php
// Run this in the browser to see what the server sees.

error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>🔍 Login Debug Diagnostic</h1>";

// 1. Check Configuration
if (file_exists('config/database.php')) {
    echo "✅ config/database.php found.<br>";
    require 'config/database.php';
} else {
    die("❌ config/database.php NOT found!");
}

if (!isset($pdo)) {
    die("❌ \$pdo variable not set after including config.");
}

// 2. Check Database Connection
try {
    $attributes = [
        "DRIVER_NAME" => $pdo->getAttribute(PDO::ATTR_DRIVER_NAME),
        "SERVER_VERSION" => $pdo->getAttribute(PDO::ATTR_SERVER_VERSION),
        "CONNECTION_STATUS" => $pdo->getAttribute(PDO::ATTR_CONNECTION_STATUS),
    ];
    echo "<h3>Database Connection Info:</h3><pre>";
    print_r($attributes);
    echo "</pre>";
} catch (Exception $e) {
    die("❌ Connection Error: " . $e->getMessage());
}

// 3. Check Users Table
echo "<h3>Checking 'users' table...</h3>";
try {
    $stmt = $pdo->query("SELECT id, username, role, status FROM users");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "Found " . count($users) . " users:<br>";
    echo "<table border='1' cellpadding='5'><tr><th>ID</th><th>Username</th><th>Role</th><th>Status</th><th>Hex(Username)</th></tr>";
    
    foreach ($users as $u) {
        $hex = bin2hex($u['username']);
        echo "<tr>";
        echo "<td>{$u['id']}</td>";
        echo "<td>'{$u['username']}'</td>";
        echo "<td>{$u['role']}</td>";
        echo "<td>{$u['status']}</td>";
        echo "<td>$hex</td>"; // Check for hidden characters
        echo "</tr>";
    }
    echo "</table>";

} catch (Exception $e) {
    echo "❌ Error querying users: " . $e->getMessage();
}

// 4. Test Specific Lookup
echo "<h3>Testing Lookup Logic</h3>";
$test_user = 'pustaka_test';
$stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
$stmt->execute([$test_user]);
$result = $stmt->fetch();

if ($result) {
    echo "✅ LOGIN QUERY SUCCESS: Found '$test_user'<br>";
} else {
    echo "❌ LOGIN QUERY FAILED: Could not find '$test_user' using prepare/execute.<br>";
    // Try trim?
    $stmt = $pdo->prepare("SELECT * FROM users WHERE TRIM(username) = ?");
    $stmt->execute([$test_user]);
    if ($stmt->fetch()) {
        echo "⚠️ Found it using TRIM(). There is whitespace in the DB!<br>";
    }
}
?>
