<?php
// debug_pustaka_v2.php
header('Content-Type: text/plain');
ini_set('display_errors', 1);
require 'config/database.php';

echo "--- START DEBUG ---\n";

// List all supplier users to see what we have
echo "ALL SUPPLIERS IN DB:\n";
$stmt = $pdo->query("SELECT id, username, full_name, role FROM users WHERE role = 'supplier'");
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);
if (!$users) echo "No supplier users found.\n";
foreach ($users as $u) {
    echo "[{$u['id']}] User: {$u['username']} | Name: {$u['full_name']}\n";
}
echo "-------------------\n";

function resetPass($pdo, $u, $p) {
    if (!$u) return;
    $h = password_hash($p, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE username = ?");
    $stmt->execute([$h, $u]);
    if ($stmt->rowCount() > 0) echo "RESET SUCCESS: $u -> $p\n";
    else echo "RESET NO CHANGE (User not found or same pass): $u\n";
}

// Check requested user
$target = 'pustakar_sup';
$alt = 'sup_pustakarak';

echo "Checking $target...\n";
$stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
$stmt->execute([$target]);
if ($u = $stmt->fetch()) {
    echo "User $target EXISTS.\n";
    resetPass($pdo, $target, 'Supplier123!');
} else {
    echo "User $target NOT FOUND.\n";
}

echo "Checking $alt...\n";
$stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
$stmt->execute([$alt]);
if ($u = $stmt->fetch()) {
    echo "User $alt EXISTS.\n";
    resetPass($pdo, $alt, 'Supplier123!');
} else {
    echo "User $alt NOT FOUND.\n";
}

echo "--- END DEBUG ---\n";
?>
