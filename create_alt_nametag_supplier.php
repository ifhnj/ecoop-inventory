<?php
// create_alt_nametag_supplier.php
require_once 'config/database.php';

try {
    // A second supplier option
    $username = 'sup_nametag_ali';
    $password = password_hash('password123', PASSWORD_DEFAULT);
    $full_name = 'Pembekal Tanda Nama Ali Enterprise'; // Contains "Tanda Nama"
    $role = 'supplier';
    
    // Check/Create
    $check = $pdo->prepare("SELECT id FROM users WHERE username = ?");
    $check->execute([$username]);
    if (!$check->fetchColumn()) {
        $sql = "INSERT INTO users (username, password, full_name, email, role, status) VALUES (?, ?, ?, 'ali_nametag@gmail.com', ?, 'active')";
        $pdo->prepare($sql)->execute([$username, $password, $full_name, $role]);
        echo "✅ Created alternative: $full_name";
    } else {
        echo "ℹ️ Supplier $full_name already exists.";
    }

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
