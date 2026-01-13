<?php
// config/database.php

// Check environment
if ($_SERVER['HTTP_HOST'] == 'localhost') {
    // Localhost Credentials
    $host = 'localhost';
    $db   = 'ecoop_db';
    $user = 'root';
    $pass = '';
} else {
    // HOSTINGER / LIVE Credentials
    $host = 'localhost'; // Usually localhost on Hostinger too
    $db   = 'u715342185_ecoop_db';
    $user = 'u715342185_ecoop_user';
    $pass = 'Iffah1411#';
}

$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
    // Show generic error on production to hide sensitive info
    if ($_SERVER['HTTP_HOST'] == 'localhost') {
        throw new \PDOException($e->getMessage(), (int)$e->getCode());
    } else {
        die("Database Connection Error. Please verify configuration.");
    }
}
?>
