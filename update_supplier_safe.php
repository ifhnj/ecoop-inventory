<?php
require_once 'includes/db.php';

// Search for Mydin
$stmt = $pdo->prepare("SELECT * FROM suppliers WHERE name LIKE ?");
$stmt->execute(['%Mydin%']);
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "Found " . count($results) . " matches.\n";

if (count($results) === 0) {
    echo "No supplier found matching 'Mydin'.\n";
    // List all to help debug
    $all = $pdo->query("SELECT id, name FROM suppliers")->fetchAll();
    echo "Existing Suppliers:\n";
    foreach($all as $s) echo "- " . $s['name'] . "\n";
    
} elseif (count($results) === 1) {
    $supplier = $results[0];
    echo "Updating Supplier ID " . $supplier['id'] . " (" . $supplier['name'] . ") to 'Econsave Kluang'...\n";
    
    // Update Supplier
    $pdo->prepare("UPDATE suppliers SET name = ? WHERE id = ?")->execute(['Econsave Kluang', $supplier['id']]);
    
    // Update User if exists
    $stmtUser = $pdo->prepare("SELECT * FROM users WHERE full_name LIKE ?");
    $stmtUser->execute(['%Mydin%']);
    $users = $stmtUser->fetchAll();
    
    foreach($users as $u) {
        echo "Updating User ID " . $u['id'] . " (" . $u['full_name'] . ") to 'Econsave Kluang'...\n";
        $pdo->prepare("UPDATE users SET full_name = ? WHERE id = ?")->execute(['Econsave Kluang', $u['id']]);
    }
    
    echo "Update Complete.\n";
} else {
    echo "Multiple matches found. Please be specific:\n";
    foreach ($results as $r) {
        echo $r['id'] . ": " . $r['name'] . "\n";
    }
}
