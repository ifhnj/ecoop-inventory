<?php
// inventory/force_create_http.php
$host = 'localhost';
$db   = 'ecoop_db';
$user = 'root';
$pass = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // 1. Get All Suppliers
    $stmt = $pdo->query("SELECT * FROM suppliers ORDER BY name");
    $suppliers = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $common_pass = 'Supplier123!';
    $hash = password_hash($common_pass, PASSWORD_DEFAULT);

    $log = [];

    // Prepared statements
    $checkUser = $pdo->prepare("SELECT id, username FROM users WHERE full_name = ?");
    $insertUser = $pdo->prepare("INSERT INTO users (username, password, full_name, email, role, status) VALUES (?, ?, ?, ?, 'supplier', 'active')");
    $chkColl = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = ?");

    foreach ($suppliers as $s) {
        $name = $s['name'];
        $email = $s['email'] ?? strtolower(str_replace(' ', '', $name)) . '@example.com';
        
        // Generate a simple username (sup_keyword)
        $keyword = '';
        if (stripos($name, 'Cangih') !== false) $keyword = 'cangih';
        elseif (stripos($name, 'Desa') !== false) $keyword = 'desa';
        elseif (stripos($name, 'Econsave') !== false) $keyword = 'econsave';
        elseif (stripos($name, 'Juara') !== false) $keyword = 'juara';
        elseif (stripos($name, 'Ali') !== false) $keyword = 'ali';
        elseif (stripos($name, 'Setia') !== false) $keyword = 'setia';
        elseif (stripos($name, 'Jaya') !== false) $keyword = 'jaya';
        elseif (stripos($name, 'Pelangi') !== false) $keyword = 'penerbit'; 
        elseif (stripos($name, 'Pustaka') !== false) $keyword = 'pustaka';
        elseif (stripos($name, 'Cemerlang') !== false) $keyword = 'cemerlang';
        else {
             $parts = explode(' ', $name);
             $keyword = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $parts[0]));
        }

        $target_username = "sup_$keyword";
        
        // Check if user exists by Full Name
        $checkUser->execute([$name]);
        $existing = $checkUser->fetch(PDO::FETCH_ASSOC);

        if ($existing) {
             // Existing
             $log[] = "{$name}|{$existing['username']}|Supplier123! (Use Existing)";
        } else {
            // New
            // Collision Check
            $final_user = $target_username;
            $chkColl->execute([$final_user]);
            if ($chkColl->fetchColumn() > 0) {
                 $final_user .= "_" . rand(1,9);
            }

            $insertUser->execute([$final_user, $hash, $name, $email]);
            $log[] = "{$name}|{$final_user}|Supplier123! (Created New)";
        }
    }

    echo "LIST_START\n";
    foreach($log as $l) echo $l . "\n";
    echo "LIST_END";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
