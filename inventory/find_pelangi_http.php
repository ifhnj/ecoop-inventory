<?php
// inventory/find_pelangi_http.php
$host = 'localhost';
$db   = 'ecoop_db';
$user = 'root';
$pass = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass);
    $stmt = $pdo->query("SELECT * FROM users WHERE full_name LIKE '%Pelangi%'");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if ($users) {
        foreach($users as $u) {
            echo "USERNAME_IS:" . $u['username'] . ":END_USERNAME";
        }
    } else {
        echo "NO_USER_FOUND";
    }
} catch (Exception $e) {
    echo "ERROR:" . $e->getMessage();
}
?>
