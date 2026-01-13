<?php
// force_reset_pelangi.php
$host = 'localhost';
$db   = 'ecoop_db';
$user = 'root';
$pass = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $username = 'penerbit_sup';
    $new_pass = 'Supplier123!';
    $hash = password_hash($new_pass, PASSWORD_DEFAULT);

    $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE username = ?");
    $stmt->execute([$hash, $username]);

    if ($stmt->rowCount() > 0) {
        echo "Password for '$username' manually reset to '$new_pass'.";
    } else {
        echo "User '$username' not found or password already matches.";
    }

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
