<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

$host = 'localhost';
$db   = 'ecoop_db';
$user = 'root';
$pass = '';
$dsn = "mysql:host=$host;dbname=$db;charset=utf8mb4";
$options = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
    
    // Explicitly check if sup_pustaka exists
    $stmt = $pdo->query("SELECT id FROM users WHERE username = 'sup_pustaka'");
    $exists = $stmt->fetchColumn();
    
    if (!$exists) {
        $pass = password_hash('Supplier123!', PASSWORD_DEFAULT);
        $pdo->exec("INSERT INTO users (username, password, full_name, email, role, status) VALUES ('sup_pustaka', '$pass', 'Pustaka Rakyat Test', 'test@test.com', 'supplier', 'active')");
        echo "CREATED sup_pustaka";
    } else {
        echo "EXISTS sup_pustaka";
    }
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage();
}
?>
