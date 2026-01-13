<?php
require_once 'config/database.php';

echo "<h2>🔧 Fixing User Roles...</h2>";

try {
    // 1. Fix Schema (Add 'supplier' to ENUM)
    echo "Updating 'users' table schema... ";
    // We add 'supplier' to the enum
    $pdo->exec("ALTER TABLE users MODIFY COLUMN role ENUM('admin', 'staff', 'supplier') DEFAULT 'staff'");
    echo "✅ Schema Updated.<br>";

    // 2. Fix Broken Data (Empty Roles)
    // All users starting with 'sup' or 'supplier' should be 'supplier'
    echo "Patching empty roles... ";
    $stmt = $pdo->prepare("UPDATE users SET role = 'supplier' WHERE (username LIKE 'sup_%' OR username LIKE 'supplier_%') AND (role = '' OR role IS NULL)");
    $stmt->execute();
    $count = $stmt->rowCount();
    echo "✅ Fixed $count user records.<br>";

    // 3. Verify
    $check = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'supplier'")->fetchColumn();
    echo "<h3>Current Valid Suppliers: $check</h3>";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
