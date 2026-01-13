<?php
// seed_supplier_data.php
require_once 'config/database.php';

try {
    echo "<h1>Seeding Supplier Data (Notifications & Transactions)</h1>";
    $pdo->beginTransaction();

    // 1. Get Supplier Users
    // We look for the users we just created
    $stmt = $pdo->prepare("SELECT id, username, full_name, email FROM users WHERE role='supplier' AND username LIKE 'sup_%'");
    $stmt->execute();
    $suppliers = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($suppliers)) {
        die("No 'sup_' users found. Did you run the account creator script?");
    }

    // 2. Sample Items for Context
    $items = ['Buku Tulis', 'Pen Biru', 'Kertas A4', 'Uniform Sekolah', 'Fail Putih'];

    // 3. Prepare Statements
    $ins_notif = $pdo->prepare("INSERT INTO notifications (user_id, message, is_read, created_by, created_at) VALUES (?, ?, 0, 1, NOW())");

    
    // Get a valid product ID (just one for safety)
    $pid = $pdo->query("SELECT id FROM products LIMIT 1")->fetchColumn();
    if (!$pid) $pid = 1; // Fallback

    foreach ($suppliers as $s) {
        $uid = $s['id'];
        $name = $s['full_name'];
        echo "<h3>Processing: $name ($uid)</h3>";

        // A. Seed Notifications (Requests from Staff)
        $msgs = [
            "Please restock 100 units of " . $items[array_rand($items)],
            "Urgent: Check delivery status for PO #".rand(1000,9999),
            "New Order: 50x Set Alat Tulis requested"
        ];
        
        foreach ($msgs as $msg) {
             $ins_notif->execute([$uid, $msg]);
             echo " - [Notif] Sent: '$msg'<br>";
        }

        // B. Seed Pending Transactions (Simulate Supplier responding)
        // Correct logic: Insert Header -> Get ID -> Insert Item
        $ins_trans_header = $pdo->prepare("INSERT INTO transactions (user_id, type, reference_no, total_amount, delivery_status, notes, created_at) VALUES (?, 'in', ?, 0, 'pending', ?, NOW())");
        $ins_trans_item   = $pdo->prepare("INSERT INTO transaction_items (transaction_id, product_id, quantity, unit_price, subtotal) VALUES (?, ?, ?, 0, 0)");

        for ($i=0; $i<2; $i++) {
            $qty = rand(50, 500);
            $ref = "PO-" . date('Ymd') . "-" . rand(1000,9999);
            $note = "Delivery Order #$ref - Created by Supplier ID: $uid";
            
            // 1. Header
            $ins_trans_header->execute([$uid, $ref, $note]);
            $trans_id = $pdo->lastInsertId();
            
            // 2. Item
            $ins_trans_item->execute([$trans_id, $pid, $qty]);
            
            echo " - [Trans] Created Pending Stock In: $qty units (Ref: $ref)<br>";
        }
    }

    $pdo->commit();
    echo "<h2 style='color:green'>✅ Data Seeding Complete!</h2>";
    echo "<p>Supplier dashboards should now show active notifications and transactions.</p>";

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo "Error: " . $e->getMessage();
}
?>
