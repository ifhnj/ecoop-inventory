<?php
require_once __DIR__ . '/config/database.php';

echo "Seeding Realistic Sales Data (Fixed v2)...\n";

try {
    // 1. Clear existing logs for a clean slate
    $pdo->exec("TRUNCATE TABLE daily_sales_log");
    echo "Cleared old data.\n";
    
    // 2. Get Valid User ID
    $stmt = $pdo->query("SELECT id FROM users LIMIT 1");
    $userId = $stmt->fetchColumn();
    
    if (!$userId) {
        echo "No user found. Creating dummy admin...\n";
        $pdo->exec("INSERT INTO users (username, password, role, full_name) VALUES ('admin', 'admin', 'admin', 'System Admin')");
        $userId = $pdo->lastInsertId();
    }
    echo "Using User ID: $userId\n";
    
    $startDate = new DateTime('-30 days');
    $endDate = new DateTime('yesterday');
    
    $period = new DatePeriod($startDate, new DateInterval('P1D'), $endDate);
    
    $sql = "INSERT INTO daily_sales_log (user_id, date, total_sales, sales_goods, sales_photostat, salary_taken, notes) VALUES (?, ?, ?, ?, ?, ?, ?)";
    $insertStmt = $pdo->prepare($sql);
    
    foreach ($period as $date) {
        // Skip Weekends
        if ($date->format('N') >= 6) continue;
    
        // Logic
        $isSpikeDay = (rand(1, 10) > 8);
        $dailyTotal = $isSpikeDay ? rand(300, 550) : rand(50, 250);
        $photoRatio = rand(60, 85) / 100;
        $salesPhotostat = round($dailyTotal * $photoRatio, 2);
        $salesGoods = round($dailyTotal - $salesPhotostat, 2);
        $salaryTaken = ($dailyTotal > 50) ? 30.00 : 0.00;
        
        $notes = "Jualan biasa.";
        if ($isSpikeDay) $notes = "Ramai cikgu bayar hutang hari ni.";
        elseif ($dailyTotal < 80) $notes = "Hujan, kedai lengang.";
    
        $insertStmt->execute([
            $userId,
            $date->format('Y-m-d'),
            $dailyTotal,
            $salesGoods,
            $salesPhotostat,
            $salaryTaken,
            $notes
        ]);
        
        // echo "."; // Progress dot
    }
    
    echo "\nSeeding Complete. 30 Days of History added.\n";

} catch (Exception $e) {
    echo "\nERROR: " . $e->getMessage() . "\n";
    die();
}
?>
