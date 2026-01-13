<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Embedded config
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
    
    $stmt = $pdo->query("SELECT name FROM suppliers ORDER BY name");
    $suppliers = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    $content = "LIST:\n" . implode("\n", $suppliers);
    
    file_put_contents(__DIR__ . '/suppliers_final.txt', $content);
    echo "Done writing to suppliers_final.txt";

} catch (Exception $e) {
    file_put_contents(__DIR__ . '/suppliers_final_error.txt', $e->getMessage());
}
?>
