<?php
require_once __DIR__ . '/includes/db.php';

echo "--- STARTING CLEANUP ---\n";

// 1. FIND IDs
$stmt = $pdo->prepare("SELECT id FROM suppliers WHERE name = ?");
$stmt->execute(['Pustaka Rakyat (M) Sdn Bhd']);
$keep_id = $stmt->fetchColumn();

$stmt->execute(['Pustaka Rakyat']);
$remove_id = $stmt->fetchColumn();

echo "Keep ID: " . ($keep_id ?: 'Not Found') . "\n";
echo "Remove ID: " . ($remove_id ?: 'Not Found') . "\n";

if ($keep_id && $remove_id) {
    // 2. MERGE DATA
    echo "Merging data from ID $remove_id to $keep_id...\n";
    
    // Transactions
    $t = $pdo->prepare("UPDATE transactions SET supplier_id = ? WHERE supplier_id = ?");
    $t->execute([$keep_id, $remove_id]);
    echo "Updated " . $t->rowCount() . " transactions.\n";
    
    // Products
    $p = $pdo->prepare("UPDATE products SET supplier_id = ? WHERE supplier_id = ?");
    $p->execute([$keep_id, $remove_id]);
    echo "Updated " . $p->rowCount() . " products.\n";
    
    // 3. HANDLE USERS (Suppliers might have linked users)
    // Check if duplicate has a user
    $u_old = $pdo->prepare("SELECT user_id FROM suppliers WHERE id = ?");
    $u_old->execute([$remove_id]);
    $old_user_id = $u_old->fetchColumn();
    
    $u_new = $pdo->prepare("SELECT user_id FROM suppliers WHERE id = ?");
    $u_new->execute([$keep_id]);
    $new_user_id = $u_new->fetchColumn();
    
    if ($old_user_id) {
        if ($new_user_id) {
            // Both have users. Delete the old one as it's a duplicate access.
            echo "Deleting duplicate user ID $old_user_id...\n";
            $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$old_user_id]);
        } else {
            // New active supplier has no user, but old one did. Link old user to new supplier.
            echo "Linking user ID $old_user_id to new supplier ID $keep_id...\n";
            $pdo->prepare("UPDATE suppliers SET user_id = ? WHERE id = ?")->execute([$old_user_id, $keep_id]);
        }
    }
    
    // 4. DELETE DUPLICATE SUPPLIER
    echo "Deleting supplier ID $remove_id...\n";
    $pdo->prepare("DELETE FROM suppliers WHERE id = ?")->execute([$remove_id]);
    echo "SUCCESS: Duplicate deleted.\n";

} else {
    echo "Skipping merge: One or both records not found.\n";
    if ($remove_id && !$keep_id) {
         echo "Only 'Pustaka Rakyat' found. Renaming it to 'Pustaka Rakyat (M) Sdn Bhd' instead.\n";
         $pdo->prepare("UPDATE suppliers SET name = 'Pustaka Rakyat (M) Sdn Bhd' WHERE id = ?")->execute([$remove_id]);
         echo "Renamrd ID $remove_id.\n";
    }
}

echo "--- CLEANUP COMPLETE ---\n";
