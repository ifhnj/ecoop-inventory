<?php
// fix_role_enum.php
require_once 'config/database.php';

try {
    echo "<h2>🛠️ Fixing Database Schema...</h2>";

    // 1. ALTER TABLE to remove ENUM restriction
    // We change it to VARCHAR to be safe and flexible
    $sql = "ALTER TABLE users MODIFY COLUMN role VARCHAR(50) NOT NULL DEFAULT 'staff'";
    $pdo->exec($sql);
    echo "✅ Converted 'role' column to VARCHAR(50).<br>";

    // 2. Now Force Update Logic Again
    echo "<h3>Re-applying Role Names...</h3>";
    
    // Suppliers
    $pdo->exec("UPDATE users SET role='supplier' WHERE username LIKE 'supplier_%'");
    $pdo->exec("UPDATE users SET role='supplier' WHERE username = 'kluang_stationers'"); // Catch this one too
    
    // Admins
    $pdo->exec("UPDATE users SET role='admin' WHERE username LIKE 'admin_%'");
    
    // Staff
    $pdo->exec("UPDATE users SET role='staff' WHERE username LIKE 'staff_%'");

    // 3. Verify
    echo "<h3>🎉 Final Verification:</h3>";
    $users = $pdo->query("SELECT username, role FROM users")->fetchAll(PDO::FETCH_ASSOC);
    echo "<table border='1'><tr><th>Username</th><th>Role</th></tr>";
    foreach($users as $u){
        $color = $u['role'] == 'supplier' ? 'orange' : ($u['role'] == 'admin' ? 'purple' : 'green');
        echo "<tr><td>{$u['username']}</td><td style='color:$color; font-weight:bold;'>{$u['role']}</td></tr>";
    }
    echo "</table>";

} catch (Exception $e) {
    echo "<h1>Error: " . $e->getMessage() . "</h1>";
}
?>
