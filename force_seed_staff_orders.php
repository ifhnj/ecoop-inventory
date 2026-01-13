<?php
require_once 'config/database.php';

echo "<h2>🚀 Forcing Staff Orders Data...</h2>";

try {
    $pdo->beginTransaction();

    // 1. Get Staff & Supplier
    $staff = $pdo->query("SELECT id FROM users WHERE username='staff_koperasi'")->fetch();
    if (!$staff) {
        // Fallback to first available staff if specific one missing
        $staff = $pdo->query("SELECT id FROM users WHERE role='staff' LIMIT 1")->fetch();
    }
    
    if (!$staff) die("❌ Staff user not found. Run Setup Staff.bat first.");
    $staff_id = $staff['id'];

    $supp = $pdo->query("SELECT id FROM suppliers LIMIT 1")->fetch();
    if (!$supp) die("❌ No suppliers found.");
    $supp_id = $supp['id'];

    // 2. Insert specific scenarios
    
    // Scenario A: PENDING (Waiting for Supplier)
    $ref1 = 'PO-TEST-PENDING-' . rand(100,999);
    $pdo->prepare("INSERT INTO transactions (type, reference_no, user_id, supplier_id, status, delivery_status, payment_method, total_amount, created_at) VALUES ('in', ?, ?, ?, 'pending', 'pending', 'Credit', 150.00, NOW())")
        ->execute([$ref1, $staff_id, $supp_id]);
    echo "✅ Added Pending Order: $ref1 (Waiting for Supplier)<br>";

    // Scenario B: SHIPPED (Ready to Receive)
    // Supplier has approved and shipped it
    $ref2 = 'PO-TEST-SHIPPED-' . rand(100,999);
    $pdo->prepare("INSERT INTO transactions (type, reference_no, user_id, supplier_id, status, delivery_status, payment_method, total_amount, created_at) VALUES ('in', ?, ?, ?, 'processing', 'shipped', 'Bank Transfer', 500.00, NOW())")
        ->execute([$ref2, $staff_id, $supp_id]);
    echo "✅ Added Shipped Order: $ref2 (Ready to Receive)<br>";

    // Scenario C: COMPLETED (History)
    $ref3 = 'PO-TEST-DONE-' . rand(100,999);
    $pdo->prepare("INSERT INTO transactions (type, reference_no, user_id, supplier_id, status, delivery_status, payment_method, total_amount, created_at) VALUES ('in', ?, ?, ?, 'completed', 'delivered', 'Cash', 75.50, DATE_SUB(NOW(), INTERVAL 2 DAY))")
        ->execute([$ref3, $staff_id, $supp_id]);
    echo "✅ Added Completed Order: $ref3 (History)<br>";

    $pdo->commit();
    echo "<h3>Done! Login as 'staff_koperasi' and check Order Management now.</h3>";

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo "Error: " . $e->getMessage();
}
?>
