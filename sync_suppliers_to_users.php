<?php
require_once __DIR__ . '/config/database.php';

echo "<h1>Syncing Supplier Names...</h1>";

try {
    // 1. Get current state
    echo "<h3>Before Fix (Duplicates Check)</h3>";
    $users = $pdo->query("SELECT id, full_name, email FROM users WHERE role='supplier'")->fetchAll(PDO::FETCH_ASSOC);
    foreach($users as $u) {
        if (strpos($u['full_name'], 'Ali Enterprise') !== false) {
            echo "ID: {$u['id']} | Name: {$u['full_name']} | Email: {$u['email']}<br>";
        }
    }

    // 2. Perform Sync
    // Update User.Full_Name = Supplier.Name where they are linked
    $sql = "UPDATE users u 
            JOIN suppliers s ON s.user_id = u.id 
            SET u.full_name = s.name 
            WHERE u.role = 'supplier'";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $count = $stmt->rowCount();

    echo "<h3>✅ Synced $count records.</h3>";

    // 3. Verify
    echo "<h3>After Fix</h3>";
    $users = $pdo->query("SELECT id, full_name, email FROM users WHERE role='supplier'")->fetchAll(PDO::FETCH_ASSOC);
    foreach($users as $u) {
        if (strpos($u['full_name'], 'Ali Enterprise') !== false || strpos($u['full_name'], 'Setia') !== false) {
            echo "ID: {$u['id']} | Name: <strong>{$u['full_name']}</strong> | Email: {$u['email']}<br>";
        }
    }

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
