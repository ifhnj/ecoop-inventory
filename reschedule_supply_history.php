<?php
// reschedule_supply_history.php
require_once 'config/database.php';

echo "<h2>📅 Rescheduling Supply History (Monthly Logic)...</h2>";

try {
    $pdo->beginTransaction();

    // 1. Get all completed Supply Orders
    $sql = "SELECT id, reference_no FROM transactions WHERE type = 'in' AND status = 'completed' ORDER BY id ASC";
    $txs = $pdo->query($sql)->fetchAll();
    
    if (empty($txs)) die("No supply history found.");

    // 2. Logic: One per month starting Jan 2024
    $start_year = 2024;
    $start_month = 1;
    
    $update_stmt = $pdo->prepare("UPDATE transactions SET created_at = ? WHERE id = ?");
    
    $current_month = $start_month;
    $current_year = $start_year;
    
    $months_covered = 0;

    foreach ($txs as $index => $tx) {
        // Prepare Date
        // Early month restock (Day 2-10)
        $day = rand(2, 10);
        
        // If we have MANY transactions, maybe some are "Emergency Restock" mid-month?
        // Let's say every 3rd transaction is an emergency top-up in the SAME month.
        $is_emergency = ($index % 4 == 3); 
        
        if ($is_emergency) {
            // Same month, later date (Day 15-25)
            $day = rand(15, 25);
            // Don't advance month yet
            $notes = "Emergency/Top-up Restock";
        } else {
            // Normal Monthly Restock
            // Advance month Logic happens AFTER assignment usually, 
            // but here we just use current and increment for NEXT loop if not emergency
        }

        // Validate date
        $date_str = "$current_year-$current_month-$day " . rand(8,16) . ":" . rand(0,59) . ":00";
        
        // Verify not future
        if (strtotime($date_str) > time()) {
            $date_str = date('Y-m-d H:i:s', strtotime('-1 day')); // Cap at yesterday
        }

        $update_stmt->execute([$date_str, $tx['id']]);
        
        echo "Rescheduled Order #{$tx['id']} ({$tx['reference_no']}) to <strong>" . date('d M Y', strtotime($date_str)) . "</strong> " . ($is_emergency ? "(Emergency)" : "(Monthly)") . "<br>";

        // Advance Month (unless emergency)
        if (!$is_emergency) {
            $current_month++;
            if ($current_month > 12) {
                $current_month = 1;
                $current_year++;
            }
        }
    }

    $pdo->commit();
    echo "<h3>✅ Supply History is now Monthly!</h3>";
    echo "<p>Restocking now happens roughly once a month, with occasional mid-month top-ups.</p>";
    echo "<br><a href='transactions/orders.php'>View Supply History</a>";

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo "Error: " . $e->getMessage();
}
?>
