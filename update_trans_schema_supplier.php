<?php
// update_trans_schema_supplier.php
require_once 'config/database.php';

echo "<h2>⚙️ Updating Transactions Schema for Supplier Portal...</h2>";

try {
    // 1. Add supplier_id column
    try {
        $pdo->query("SELECT supplier_id FROM transactions LIMIT 1");
        echo "Column 'supplier_id' already exists.<br>";
    } catch (PDOException $e) {
        $pdo->exec("ALTER TABLE transactions ADD COLUMN supplier_id INT AFTER user_id");
        echo "✅ Added column 'supplier_id'.<br>";
    }

    // 2. Update ENUMs for status
    // Desired: 'pending', 'approved', 'rejected', 'processing', 'completed', 'cancelled'
    // Current: 'pending','completed','cancelled'
    // We strictly need to modify the column type.
    $sqlStatus = "ALTER TABLE transactions MODIFY COLUMN status ENUM('pending', 'approved', 'rejected', 'processing', 'completed', 'cancelled') DEFAULT 'pending'";
    $pdo->exec($sqlStatus);
    echo "✅ Updated 'status' ENUMs (added approved, rejected, processing).<br>";

    // 3. Update ENUMs for delivery_status
    // Desired: 'pending', 'processing', 'shipped', 'out_for_delivery', 'delivered', 'cancelled'
    $sqlDelivery = "ALTER TABLE transactions MODIFY COLUMN delivery_status ENUM('pending', 'processing', 'shipped', 'out_for_delivery', 'delivered', 'cancelled') DEFAULT 'pending'";
    $pdo->exec($sqlDelivery);
    echo "✅ Updated 'delivery_status' ENUMs.<br>";

    // 4. Backfill supplier_id for existing IN transactions
    // Assign a random supplier to existing POs so they aren't orphans
    $suppliers = $pdo->query("SELECT id FROM suppliers")->fetchAll(PDO::FETCH_COLUMN);
    
    if (!empty($suppliers)) {
        $txs = $pdo->query("SELECT id FROM transactions WHERE type='in' AND (supplier_id IS NULL OR supplier_id = 0)")->fetchAll(PDO::FETCH_COLUMN);
        
        $updated = 0;
        $updStmt = $pdo->prepare("UPDATE transactions SET supplier_id = ? WHERE id = ?");
        
        foreach ($txs as $tid) {
            $randSupp = $suppliers[array_rand($suppliers)];
            $updStmt->execute([$randSupp, $tid]);
            $updated++;
        }
        
        if ($updated > 0) {
            echo "✅ Backfilled 'supplier_id' for $updated existing purchase orders.<br>";
        }
    }

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
