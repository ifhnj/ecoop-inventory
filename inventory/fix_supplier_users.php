<?php
// inventory/fix_supplier_users.php
$host = 'localhost';
$db   = 'ecoop_db';
$user = 'root';
$pass = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $common_pass = 'Supplier123!';
    $hash = password_hash($common_pass, PASSWORD_DEFAULT);

    // Map: Full Name Keyword -> Desired Username
    $map = [
        'Cangih' => 'sup_cangih',
        'Desa' => 'sup_desa',
        'Econsave' => 'sup_econsave',
        'Juara' => 'sup_juara',
        'Ali' => 'sup_ali',
        'Setia' => 'sup_setia',
        'Jaya' => 'sup_jaya',
        'Cemerlang' => 'sup_cemerlang'
    ];

    echo "START_FIX\n";

    foreach ($map as $key => $new_user) {
        // Find user by match
        $stmt = $pdo->prepare("SELECT id, username FROM users WHERE full_name LIKE ? AND role = 'supplier'");
        $stmt->execute(["%$key%"]);
        $u = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($u) {
            // Update Username and Password
            if ($u['username'] !== $new_user) {
                // Check if target exists
                $chk = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = ?");
                $chk->execute([$new_user]);
                if ($chk->fetchColumn() == 0) {
                    $upd = $pdo->prepare("UPDATE users SET username = ?, password = ? WHERE id = ?");
                    $upd->execute([$new_user, $hash, $u['id']]);
                    echo "Updated {$u['username']} -> {$new_user} (Pass Reset)\n";
                } else {
                    // Target exists, just update password of current
                    $upd = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                    $upd->execute([$hash, $u['id']]);
                    echo "Reset Pass for {$u['username']} (Target $new_user taken)\n";
                }
            } else {
                 // Correct username, just reset pass
                $upd = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                $upd->execute([$hash, $u['id']]);
                echo "Reset Pass for {$u['username']}\n";
            }
        } else {
            echo "User for '$key' NOT FOUND.\n";
            // Create if missing? (Covered by previous script, but let's be safe)
        }
    }
    
    // Also reset Pelangi and Pustaka just in case (optional, but requested "all except tested", but sticking to consistency is safer? No, leave them as they are correct).

    echo "END_FIX";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
