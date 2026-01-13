<?php
// Standalone script, no dependencies
$host = 'localhost';
$db   = 'ecoop_db';
$user = 'root';
$pass = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    echo "Searching for 'Pelangi' in `users` table...\n";
    
    $stmt = $pdo->query("SELECT * FROM users WHERE full_name LIKE '%Pelangi%' OR username LIKE '%Pelangi%'");
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($results) > 0) {
        foreach ($results as $r) {
            echo "Found: ID={$r['id']} | User={$r['username']} | Name={$r['full_name']} | Role={$r['role']}\n";
        }
    } else {
        echo "No match found for 'Pelangi'. List of all users:\n";
        $all = $pdo->query("SELECT username, full_name, role FROM users LIMIT 20")->fetchAll(PDO::FETCH_ASSOC);
        foreach($all as $a) {
             echo "- " . $a['username'] . " (" . $a['full_name'] . ")\n";
        }
    }

} catch (Exception $e) {
    echo "DB Error: " . $e->getMessage() . "\n";
}
?>
