<?php
// seed_heavy_transactions.php
require_once 'config/database.php';

// Allow longer execution time for heavy seeding
set_time_limit(300); 

echo "<h2>🚀 Seeding Heavy Realistic Transactions...</h2>";
echo "<p>Simulating daily school operations (Weekdays 7:00 AM - 2:30 PM)...</p>";

try {
    // 1. Get Users
    $users = $pdo->query("SELECT id FROM users LIMIT 10")->fetchAll(PDO::FETCH_COLUMN);
    if (empty($users)) $users = [1];

    // 2. Realistic Notes
    $notes_list = [
        'Pembelian Roti & Air Mineral',
        'Set Alat Tulis (Exam)',
        'Buku Latihan Matematik',
        'Kertas A4 & Fail',
        'Lencana & Tanda Nama',
        'Baju Sukan (Rumah Merah)',
        'Pembelian Koperasi (Runcit)',
        'Fotostat Bahan Edaran',
        'Bayaran Yuran Ahli',
        'Buku Tulis Garis Satu'
    ];

    // 3. Date Configuration
    $start_date = new DateTime('2024-01-01');
    $end_date   = new DateTime(); // Today
    
    $total_tx = 0;
    $batch_size = 50; // Commit every 50 days to avoid huge memory/transaction lock
    
    $pdo->beginTransaction();

    while ($start_date <= $end_date) {
        $day_name = $start_date->format('N'); // 1 (Mon) - 7 (Sun)
        $date_str = $start_date->format('Y-m-d');

        // Logic: Only Weekdays (Mon-Fri)
        if ($day_name <= 5) {
            
            // Random chance of "School Holiday" (Skip 5% of days randomly, simpler than coding full Academic Calendar)
            if (rand(1, 100) > 5) {
                
                // Transactions per day: 5 to 15 (Moderate realistic volume to usually avoid 10k+ rows slowing down dev machine too much, but enough to look "banyak")
                // User said "banyak gila", let's bump to 8-20.
                $daily_tx = rand(8, 20);
                
                for ($i = 0; $i < $daily_tx; $i++) {
                    // Random Time: 7:00 AM - 2:30 PM
                    $hour = rand(7, 14);
                    $minute = rand(0, 59);
                    if ($hour == 14 && $minute > 30) $minute = 30; // Cap at 2:30
                    
                    $time_str = str_pad($hour, 2, '0', STR_PAD_LEFT) . ':' . str_pad($minute, 2, '0', STR_PAD_LEFT) . ':00';
                    $created_at = "$date_str $time_str";
                    
                    $u_id = $users[array_rand($users)];
                    $ref = "REF-" . date('ymd', strtotime($date_str)) . "-" . rand(1000, 9999);
                    $amt = rand(2, 50) + (rand(0, 90) / 100);
                    $note = $notes_list[array_rand($notes_list)];
                    
                    $stmt = $pdo->prepare("INSERT INTO transactions (user_id, reference_no, total_amount, type, status, delivery_status, notes, created_at) VALUES (?, ?, ?, 'out', 'completed', 'delivered', ?, ?)");
                    $stmt->execute([$u_id, $ref, $amt, $note, $created_at]);
                    
                    $total_tx++;
                }
            }
        }

        $start_date->modify('+1 day');
    }

    $pdo->commit();
    
    echo "<h3>✅ SUCCESS! Generated $total_tx Transactions.</h3>";
    echo "<p>Covered period from Jan 2024 until Today.</p>";
    echo "<p>Skipped Weekends (Sat/Sun) automatically.</p>";
    echo "<br><a href='transactions/index.php'>View Full History</a>";

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo "Error: " . $e->getMessage();
}
?>
