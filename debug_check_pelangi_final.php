<?php
$host = 'localhost';
$db   = 'ecoop_db';
$user = 'root';
$pass = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $stmt = $pdo->query("SELECT * FROM users WHERE full_name LIKE '%Pelangi%' OR username LIKE '%penerbit%'");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $out = "Date: " . date('Y-m-d H:i:s') . "\n";
    if ($users) {
        foreach($users as $u) {
            $out .= "Username: " . $u['username'] . "\nFull Name: " . $u['full_name'] . "\nRole: " . $u['role'] . "\n\n";
        }
    } else {
        $out .= "No match found.";
    }
    
    file_put_contents('c:/ecoop-inventory/debug_pelangi_final.txt', $out);

} catch (Exception $e) {
    file_put_contents('c:/ecoop-inventory/debug_pelangi_final.txt', $e->getMessage());
}
?>
