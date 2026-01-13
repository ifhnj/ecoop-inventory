<?php
// create_nametag_user.php
require_once 'config/database.php';

try {
    $username = 'supplier_nametag';
    $password = password_hash('nametag123', PASSWORD_DEFAULT);
    $full_name = 'Pembekal Tanda Nama Setia';
    $role = 'supplier';
    $status = 'active'; // Ensure active

    // Check if exists
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $uid = $stmt->fetchColumn();

    if (!$uid) {
        $sql = "INSERT INTO users (username, password, full_name, email, role, status) VALUES (?, ?, ?, 'nametag_setia@gmail.com', ?, ?)";
        $pdo->prepare($sql)->execute([$username, $password, $full_name, $role, $status]);
        echo "Created User: $full_name (ID: " . $pdo->lastInsertId() . ")";
    } else {
        echo "User already exists: $full_name (ID: $uid)";
    }

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
