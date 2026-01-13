<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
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
    $pdo->beginTransaction();

    $suppliers_to_create = [
        ['name' => 'Pustaka Rakyat (M) Sdn Bhd', 'email' => 'pustaka@example.com'],
        ['name' => 'Penerbitan Pelangi Sdn Bhd', 'email' => 'pelangi@example.com'],
        ['name' => 'Cangih Apparels (Uniforms)', 'email' => 'cangih@example.com'],
        ['name' => 'Syarikat Alat Tulis Cemerlang', 'email' => 'cemerlang@example.com'],
        ['name' => 'Desa Mineral Water Sdn Bhd', 'email' => 'desa@example.com'],
        ['name' => 'Pembekal Tanda Nama Setia', 'email' => 'setia@example.com'],
        ['name' => 'Pembekal Tanda Nama Ali Enterprise', 'email' => 'ali@example.com']
    ];

    $log = "GENERATED CREDENTIALS:\n-----------------------\n";
    $stm_sup = $pdo->prepare("INSERT IGNORE INTO suppliers (name, email) VALUES (?, ?)");
    $stm_u = $pdo->prepare("INSERT IGNORE INTO users (username, password, full_name, email, role, status) VALUES (?, ?, ?, ?, 'supplier', 'active')");
    
    foreach ($suppliers_to_create as $s) {
        // Create Supplier
        $stm_sup->execute([$s['name'], $s['email']]);
        
        // Create User
        $clean = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $s['name']));
        $username = "sup_" . substr($clean, 0, 10);
        $pass = "Supplier123!";
        $hash = password_hash($pass, PASSWORD_DEFAULT);
        
        $stm_u->execute([$username, $hash, $s['name'], $s['email']]);
        
        $log .= "Supplier: {$s['name']}\nUser: $username\nPass: $pass\n\n";
    }
    
    $pdo->commit();
    file_put_contents('creds_final.txt', $log);
    echo "Done. Check creds_final.txt";
    
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    file_put_contents('creds_final_error.txt', $e->getMessage());
}
?>
