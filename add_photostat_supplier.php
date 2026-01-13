<?php
// add_photostat_supplier.php
require 'config/database.php';

echo "<h1>Adding Photostat Supplier...</h1>";

$name = "Juara Salin Enterprise"; // Creative name
$username = "juara_sup";
$password = "Supplier123!";
$email = "sales@juarasalin.com";
$phone = "012-5558899";
$address = "No 12, Jalan Teknologi, Taman Perindustrian, 86000 Kluang, Johor";

try {
    $pdo->beginTransaction();

    // 1. Create User
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT INTO users (username, password, role, full_name, status, created_at) VALUES (?, ?, 'supplier', ?, 'active', NOW())");
    $stmt->execute([$username, $hash, $name]);
    $user_id = $pdo->lastInsertId();
    echo "User created (ID: $user_id, Username: $username)<br>";

    // 2. Create Supplier
    $stmt = $pdo->prepare("INSERT INTO suppliers (name, contact_person, email, phone, address, user_id, created_at) VALUES (?, 'Mr. Tan', ?, ?, ?, ?, NOW())");
    $stmt->execute([$name, $email, $phone, $address, $user_id]);
    $supp_id = $pdo->lastInsertId();
    echo "Supplier created (ID: $supp_id, Name: $name)<br>";

    $pdo->commit();
    echo "<h3 style='color:green'>Success! New supplier added.</h3>";
    echo "Username: <strong>$username</strong><br>";
    echo "Password: <strong>$password</strong>";

} catch (Exception $e) {
    $pdo->rollBack();
    echo "Error: " . $e->getMessage();
}
?>
