<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database connection manually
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
    
    // Get all users
    $stmt = $pdo->query("SELECT id, username, password, role, status FROM users WHERE role = 'supplier'");
    $users = $stmt->fetchAll();
    
    $output = "DEBUG CREDENTIALS LIST:\n";
    $output .= "Date: " . date('Y-m-d H:i:s') . "\n";
    $output .= "-------------------------\n";
    
    if (empty($users)) {
        $output .= "NO SUPPLIER USERS FOUND.\n";
    } else {
        foreach ($users as $u) {
            $output .= "User: {$u['username']} | Status: {$u['status']} | Role: {$u['role']}\n";
        }
    }
    
    file_put_contents('debug_results.txt', $output);
    echo "Wrote to debug_results.txt";
    
} catch (Exception $e) {
    file_put_contents('debug_error.txt', $e->getMessage());
    echo "Error: " . $e->getMessage();
}
?>
