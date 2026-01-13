<?php
require_once __DIR__ . '/includes/header.php';
// We don't need auth checking for this debug script if running from CLI or if just checking output directly, 
// but header usually enforces session. Better to just use raw PDO for CLI/direct check.

$host = 'localhost';
$db   = 'ecoop_db';
$user = 'root';
$pass = '';
$charset = 'utf8mb4';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=$charset", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    echo "Searching for 'Pelangi'...\n\n";
    
    $stmt = $pdo->prepare("SELECT id, username, full_name, role, status FROM users WHERE full_name LIKE ? OR username LIKE ?");
    $stmt->execute(['%Pelangi%', '%Pelangi%']);
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if ($users) {
        foreach ($users as $u) {
            echo "ID: " . $u['id'] . "\n";
            echo "Username: " . $u['username'] . "\n";
            echo "Name: " . $u['full_name'] . "\n";
            echo "Role: " . $u['role'] . "\n";
            echo "Status: " . $u['status'] . "\n";
            echo "-------------------\n";
        }
    } else {
        echo "No users found matching 'Pelangi'.\n";
    }

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
