<?php
// fix_password.php
require_once 'config/database.php';

try {
    $pass = password_hash('admin123', PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE username = 'admin'");
    $stmt->execute([$pass]);
    echo "Password for 'admin' successfuly reset to 'admin123'.\n";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>
