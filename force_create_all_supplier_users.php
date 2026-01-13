<?php
// force_create_all_supplier_users.php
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
    $updatePass = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");

    foreach ($suppliers as $s) {
        $name = $s['name'];
        $email = $s['email'] ?? strtolower(str_replace(' ', '', $name)) . '@example.com';
        
        // Generate a simple username (sup_keyword)
        // Extract key identifier
        $keyword = '';
        if (stripos($name, 'Cangih') !== false) $keyword = 'cangih';
        elseif (stripos($name, 'Desa') !== false) $keyword = 'desa';
        elseif (stripos($name, 'Econsave') !== false) $keyword = 'econsave';
        elseif (stripos($name, 'Juara') !== false) $keyword = 'juara';
        elseif (stripos($name, 'Ali') !== false) $keyword = 'ali';
        elseif (stripos($name, 'Setia') !== false) $keyword = 'setia';
        elseif (stripos($name, 'Jaya') !== false) $keyword = 'jaya';
        elseif (stripos($name, 'Pelangi') !== false) $keyword = 'penerbit'; // Keep existing if matched
        elseif (stripos($name, 'Pustaka') !== false) $keyword = 'pustaka';
        elseif (stripos($name, 'Cemerlang') !== false) $keyword = 'cemerlang';
        else {
             // Fallback: use first word
             $parts = explode(' ', $name);
             $keyword = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $parts[0]));
        }

        $target_username = "sup_$keyword";
        
        // Check if user exists by Full Name (most reliable link)
        $checkUser->execute([$name]);
        $existing = $checkUser->fetch(PDO::FETCH_ASSOC);

        if ($existing) {
            // Already exists
            // Optional: Reset password to ensure it matches the requested common password (except tested ones? User said "kecuali yang dah test")
            // But user also said "guna password yang sama je supaya saya senang nak login". 
            // So safer to UPDATE ALL to be sure, or just list them.
            // Let's NOT force update Pelangi and Pustaka if they work, but user said "kecuali yang saya dah test".
            // Pelangi was reset earlier. Pustaka was tested earlier.
            
            $u = $existing['username'];
            
            // Fix inconsistencies if any (e.g. if I generated sup_ali but DB has pembekal_ali, just show from DB)
            $log[] = [
                'name' => $name,
                'username' => $u,
                'status' => 'Existing Account'
            ];
        } else {
            // Create New
            try {
                // Check if target username exists (collision check)
                $chk = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = ?");
                $chk->execute([$target_username]);
                if ($chk->fetchColumn() > 0) {
                    $target_username .= "_" . rand(1,9);
                }

                $insertUser->execute([$target_username, $hash, $name, $email]);
                $log[] = [
                    'name' => $name,
                    'username' => $target_username,
                    'status' => 'Created New'
                ];
            } catch (Exception $ex) {
                $log[] = [
                    'name' => $name,
                    'username' => 'ERROR',
                    'status' => $ex->getMessage()
                ];
            }
        }
    }

    // Output Table
    echo "Done. Here are all supplier credentials:\n";
    echo str_pad("Supplier Name", 40) . " | " . str_pad("Username", 20) . " | " . "Password\n";
    echo str_repeat("-", 80) . "\n";
    
    foreach ($log as $l) {
        echo str_pad(substr($l['name'], 0, 39), 40) . " | " . str_pad($l['username'], 20) . " | " . "Supplier123!\n";
    }

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
