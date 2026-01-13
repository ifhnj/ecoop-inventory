<?php
require_once 'includes/db.php';

try {
    echo "Starting Blind Fix...\n";

    // 1. Update Suppliers Table
    $stmt = $pdo->prepare("UPDATE suppliers SET name = 'Econsave Kluang' WHERE name LIKE ?");
    $stmt->execute(['%Mydin%']);
    $countSup = $stmt->rowCount();
    echo "Updated $countSup rows in 'suppliers' table.\n";

    // 2. Update Users Table (by Name Match)
    $stmt = $pdo->prepare("UPDATE users SET full_name = 'Econsave Kluang' WHERE full_name LIKE ?");
    $stmt->execute(['%Mydin%']);
    $countUser = $stmt->rowCount();
    echo "Updated $countUser rows in 'users' table (direct name match).\n";

    // 3. Update Users Table (by Linked Supplier) - Ensure Consistency
    // First, get the user_id from the supplier we just renamed (or already exists as Econsave)
    $stmt = $pdo->prepare("SELECT user_id FROM suppliers WHERE name = 'Econsave Kluang'");
    $stmt->execute();
    $supplier = $stmt->fetch();

    if ($supplier && $supplier['user_id']) {
        $stmt = $pdo->prepare("UPDATE users SET full_name = 'Econsave Kluang' WHERE id = ?");
        $stmt->execute([$supplier['user_id']]);
        echo "Ensured linked User ID " . $supplier['user_id'] . " is also 'Econsave Kluang'.\n";
    }

    echo "Fix Complete.\n";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
