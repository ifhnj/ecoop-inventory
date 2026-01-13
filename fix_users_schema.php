<?php
require_once 'config/database.php';

try {
    echo "Checking 'users' table schema...\n";

    // 1. Add 'email' column
    $stmt = $pdo->query("SHOW COLUMNS FROM users LIKE 'email'");
    if ($stmt->fetchColumn() === false) {
        echo "[FIX] Adding 'email' column...\n";
        $pdo->exec("ALTER TABLE users ADD COLUMN email VARCHAR(100) AFTER full_name");
        $pdo->exec("ALTER TABLE users ADD UNIQUE (email)");
    } else {
        echo "[OK] 'email' column exists.\n";
    }

    // 2. Add 'status' column
    $stmt = $pdo->query("SHOW COLUMNS FROM users LIKE 'status'");
    if ($stmt->fetchColumn() === false) {
        echo "[FIX] Adding 'status' column...\n";
        $pdo->exec("ALTER TABLE users ADD COLUMN status ENUM('active', 'inactive', 'suspended') DEFAULT 'active' AFTER role");
    } else {
        echo "[OK] 'status' column exists.\n";
    }

    echo "\nSchema fixed successfully! You can now Register/Login.\n";

} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}
?>
