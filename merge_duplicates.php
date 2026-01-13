<?php
require_once 'config/database.php';

echo "<h2>🔄 Merging Duplicate Suppliers...</h2>";

function merge_users($pdo, $name) {
    echo "<h3>Checking '$name'...</h3>";
    $stmt = $pdo->prepare("SELECT id FROM users WHERE full_name = ? ORDER BY id ASC");
    $stmt->execute([$name]);
    $ids = $stmt->fetchAll(PDO::FETCH_COLUMN);

    if (count($ids) > 1) {
        $keeper_id = $ids[0]; // Keep the first/oldest one (likely has the seeded data)
        unset($ids[0]); // Remove keeper from list to delete
        $loser_ids = $ids; // Remaining IDs are losers

        echo "Found " . count($loser_ids) . " duplicates. Merging into ID: $keeper_id.<br>";

        foreach ($loser_ids as $loser_id) {
            echo " - Processing Loser ID: $loser_id... ";
            
            try {
                $pdo->beginTransaction();

                // 1. Move/Reassign Data
                // Transactions
                $pdo->exec("UPDATE transactions SET user_id = $keeper_id WHERE user_id = $loser_id");
                // Notifications
                $pdo->exec("UPDATE notifications SET user_id = $keeper_id WHERE user_id = $loser_id");
                // Photostat Debts (if any, unlikely for supplier but safe to check)
                // $pdo->exec("UPDATE photostat_debts SET teacher_id = ... wait this is linked to teachers table not users");
                
                // 2. Delete the Loser User
                $pdo->exec("DELETE FROM users WHERE id = $loser_id");
                
                $pdo->commit();
                echo "✅ Merged & Deleted.<br>";

            } catch (Exception $e) {
                $pdo->rollBack();
                echo "❌ Failed: " . $e->getMessage() . "<br>";
            }
        }
    } else {
        echo "✅ Clean (No duplicates).<br>";
    }
}

// List of suspected duplicates
$targets = [
    'Pembekal Tanda Nama Setia',
    'Desa Mineral Water Sdn Bhd',
    'Kluang Stationers Sdn Bhd'
];

foreach ($targets as $t) {
    merge_users($pdo, $t);
}

echo "<h3>DONE.</h3>";
?>
