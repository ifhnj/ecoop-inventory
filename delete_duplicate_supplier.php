<?php
// delete_duplicate_supplier.php
require_once 'config/database.php';

echo "<h2>Searching for Duplicate Supplier...</h2>";

$target_name = "Pustaka Rakyat (DUPLICATE - DO NOT USE) (DUPLICATE - DO NOT USE)";
$target_email = "orders@pustaka.com";

// 1. Find the supplier
$stmt = $pdo->prepare("SELECT * FROM suppliers WHERE name = ? OR (name LIKE '%DUPLICATE%' AND contact_email = ?)");
$stmt->execute([$target_name, $target_email]);
$suppliers = $stmt->fetchAll();

if (count($suppliers) > 0) {
    echo "Found " . count($suppliers) . " matching supplier(s):<br>";
    foreach ($suppliers as $s) {
        echo "ID: " . $s['id'] . " | Name: " . $s['name'] . " | Email: " . $s['contact_email'] . "<br>";
        
        // 2. Delete the supplier
        $del = $pdo->prepare("DELETE FROM suppliers WHERE id = ?");
        $del->execute([$s['id']]);
        echo "<strong style='color:red'>[DELETED]</strong> Supplier ID " . $s['id'] . " removed.<br>";

        // 3. Check for associated user account (if any linked by email usually)
        // Note: Supplier logic usually links via supplier_id or email. Let's check by email first.
        $user_check = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $user_check->execute([$target_email]);
        $users = $user_check->fetchAll();
        
        foreach ($users as $u) {
            echo "Found linked User account: " . $u['username'] . " (ID: " . $u['id'] . ")<br>";
            $del_u = $pdo->prepare("DELETE FROM users WHERE id = ?");
            if ($del_u->execute([$u['id']])) {
                echo "<strong style='color:red'>[DELETED]</strong> User account ID " . $u['id'] . " removed.<br>";
            }
        }
    }
} else {
    echo "No exact duplicate supplier found with name: '$target_name'.<br>";
    // Broad search
    echo "Checking broadly for 'DUPLICATE' term...<br>";
    $broad = $pdo->query("SELECT * FROM suppliers WHERE name LIKE '%DUPLICATE%'")->fetchAll();
    if ($broad) {
        echo "Found distinct duplicates:<br>";
        foreach($broad as $b) {
            echo "- ID: {$b['id']} Name: {$b['name']}<br>";
        }
    } else {
        echo "No 'DUPLICATE' records found at all. Maybe already deleted?";
    }
}
?>
