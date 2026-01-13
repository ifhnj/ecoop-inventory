<?php
require_once 'config/database.php';

echo "<h2>🧹 Removing Duplicate Suppliers...</h2>";

try {
    // 1. Find duplicates by name in USERS table
    $sql = "SELECT full_name, COUNT(*) as c, GROUP_CONCAT(id) as ids 
            FROM users 
            WHERE role = 'supplier' 
            GROUP BY full_name 
            HAVING c > 1";
    
    $duplicates = $pdo->query($sql)->fetchAll();

    if (empty($duplicates)) {
        echo "✅ No duplicates found in Users.<br>";
    } else {
        foreach ($duplicates as $d) {
            echo "Found duplicate: <strong>{$d['full_name']}</strong> (IDs: {$d['ids']})<br>";
            
            $ids = explode(',', $d['ids']);
            // Keep the last one (latest), delete the rest
            $keep = array_pop($ids); 
            
            foreach ($ids as $del_id) {
                $pdo->exec("DELETE FROM users WHERE id = $del_id");
                echo " - Deleted User ID: $del_id<br>";
            }
        }
    }

    // 2. Find duplicates by name in SUPPLIERS table
    $sql_s = "SELECT name, COUNT(*) as c, GROUP_CONCAT(id) as ids 
              FROM suppliers 
              GROUP BY name 
              HAVING c > 1";

    $dup_sup = $pdo->query($sql_s)->fetchAll();

    if (empty($dup_sup)) {
        echo "✅ No duplicates found in Suppliers Profile.<br>";
    } else {
        foreach ($dup_sup as $d) {
            echo "Found duplicate profile: <strong>{$d['name']}</strong> (IDs: {$d['ids']})<br>";
            
            $ids = explode(',', $d['ids']);
            $keep = array_pop($ids);
            
            foreach ($ids as $del_id) {
                // Delete supplier profile
                $pdo->exec("DELETE FROM suppliers WHERE id = $del_id");
                echo " - Deleted Supplier Profile ID: $del_id<br>";
            }
        }
    }

    echo "<h3>🎉 Cleanup Done. Duplicates Removed.</h3>";
    echo "<a href='admin/notify_supplier.php?context=nametag'>Check List Again</a>";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
