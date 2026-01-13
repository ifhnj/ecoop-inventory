<?php
$host = 'localhost';
$db   = 'ecoop_db';
$user = 'root';
$pass = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass);
    
    $stmt = $pdo->query("SELECT id, username, full_name, role FROM users");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $output = "Total Users: " . count($users) . "\n----------------\n";
    foreach ($users as $u) {
        $output .= "User: {$u['username']} | Name: {$u['full_name']} | Role: {$u['role']}\n";
    }
    
    file_put_contents('c:/ecoop-inventory/debug_users_dump.txt', $output);
    echo "Dumped to debug_users_dump.txt";

} catch (Exception $e) {
    file_put_contents('c:/ecoop-inventory/debug_users_dump.txt', "Error: " . $e->getMessage());
}
?>
