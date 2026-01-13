<?php
require_once 'config/database.php';
echo "<h2>🔗 Linking Supplier to User Account...</h2>";

try {
    // 1. Add user_id column to suppliers if missing
    $col = $pdo->query("SHOW COLUMNS FROM suppliers LIKE 'user_id'")->fetch();
    if (!$col) {
        $pdo->exec("ALTER TABLE suppliers ADD COLUMN user_id INT NULL DEFAULT NULL AFTER id");
        echo "✅ Added 'user_id' column to 'suppliers'.<br>";
    } else {
        echo "Column 'user_id' already exists.<br>";
    }

    // 2. Create/Find Supplier User
    $username = 'supplier_demo';
    $password = 'password123'; // Simple for demo
    
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $userId = $stmt->fetchColumn();

    if (!$userId) {
        $pdo->prepare("INSERT INTO users (username, password, role, full_name, created_at) VALUES (?, ?, 'supplier', 'Demo Supplier', NOW())")
            ->execute([$username, $password]);
        $userId = $pdo->lastInsertId();
        echo "✅ Created user '$username' (ID: $userId).<br>";
    } else {
        echo "User '$username' exists (ID: $userId).<br>";
    }

    // 3. Link this user to the FIRST Supplier
    $suppId = $pdo->query("SELECT id FROM suppliers LIMIT 1")->fetchColumn();
    if ($suppId) {
        $pdo->prepare("UPDATE suppliers SET user_id = ? WHERE id = ?")->execute([$userId, $suppId]);
        echo "✅ Linked User ID $userId to Supplier ID $suppId.<br>";
    } else {
        echo "⚠️ No suppliers found to link!<br>";
    }

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
