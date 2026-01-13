<?php
// debug_dump_suppliers.php
require_once __DIR__ . '/includes/db.php';

$output = "--- START TIMESTAMP " . date('Y-m-d H:i:s') . " ---\n\n";

// 1. DUMP SUPPLIERS TABLE
$output .= "=== TABLE: SUPPLIERS ===\n";
$stmt = $pdo->query("SELECT * FROM suppliers");
$suppliers = $stmt->fetchAll(PDO::FETCH_ASSOC);
if (empty($suppliers)) {
    $output .= "No suppliers found.\n";
} else {
    foreach ($suppliers as $s) {
        $output .= "[ID: {$s['id']}] Name: '{$s['name']}' | Email: '{$s['email']}' | Phone: '{$s['phone']}'\n";
    }
}

// 2. DUMP USERS WITH 'SUPPLIER' ROLE OR SIMILAR NAME
$output .= "\n=== TABLE: USERS (Role: Supplier OR Name like %Mydin% OR Name like %Econsave%) ===\n";
$stmt = $pdo->query("SELECT * FROM users WHERE role = 'supplier' OR full_name LIKE '%Mydin%' OR full_name LIKE '%Econsave%'");
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);
if (empty($users)) {
    $output .= "No matching users found.\n";
} else {
    foreach ($users as $u) {
        $output .= "[ID: {$u['id']}] User: '{$u['username']}' | FullName: '{$u['full_name']}' | Role: '{$u['role']}'\n";
    }
}

// FORCE LOCAL PATH
$file = 'c:/ecoop-inventory/dump_suppliers.txt';
$result = file_put_contents($file, $output);

if ($result === false) {
    echo "FAILED to write to $file";
} else {
    echo "SUCCESS wrote " . strlen($output) . " bytes to $file";
}
