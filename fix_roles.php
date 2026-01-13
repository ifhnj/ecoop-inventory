<?php
// fix_roles.php
require_once 'config/database.php';

try {
    echo "<h2>Fixing User Roles...</h2>";
    
    // 1. Fix Supplier
    $stmt = $pdo->prepare("UPDATE users SET role='supplier' WHERE username LIKE 'supplier_%'");
    $stmt->execute();
    echo "Updated suppliers. Rows affected: " . $stmt->rowCount() . "<br>";

    // 2. Fix Admin
    $stmt = $pdo->prepare("UPDATE users SET role='admin' WHERE username LIKE 'admin_%'");
    $stmt->execute();
    echo "Updated admins. Rows affected: " . $stmt->rowCount() . "<br>";

    // 3. Fix Staff
    $stmt = $pdo->prepare("UPDATE users SET role='staff' WHERE username LIKE 'staff_%'");
    $stmt->execute();
    echo "Updated staff. Rows affected: " . $stmt->rowCount() . "<br>";
    
    // 4. Check results
    echo "<h3>Current Users & Roles:</h3>";
    $users = $pdo->query("SELECT username, role FROM users")->fetchAll(PDO::FETCH_ASSOC);
    echo "<table border='1'><tr><th>Username</th><th>Role</th></tr>";
    foreach($users as $u){
        echo "<tr><td>{$u['username']}</td><td>[{$u['role']}]</td></tr>";
    }
    echo "</table>";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
