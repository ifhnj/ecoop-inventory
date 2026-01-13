<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Embedded config to avoid include issues
$host = 'localhost';
$db   = 'ecoop_db';
$user = 'root';
$pass = '';
$charset = 'utf8mb4';
$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
    
    $stmt = $pdo->query("SELECT id, username, role, status, full_name FROM users WHERE role = 'supplier'");
    $users = $stmt->fetchAll();

    $log = "=== CURRENT SUPPLIER USERS ===\n";
    if (empty($users)) {
        $log .= "No supplier users found in database!\n";
    }
    foreach ($users as $u) {
        $log .= "[{$u['id']}] User: {$u['username']} | Status: {$u['status']} | Name: {$u['full_name']}\n";
    }

    file_put_contents(__DIR__ . '/users_dump_final.txt', $log);
    echo "Done. Check users_dump_final.txt";

} catch (Exception $e) {
    file_put_contents(__DIR__ . '/users_dump_error.txt', $e->getMessage());
}
?>
