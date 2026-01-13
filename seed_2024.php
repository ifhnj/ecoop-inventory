<?php
// seed_2024.php
require_once 'config/database.php';

echo "<h2>📅 Seeding 2024 Transactions...</h2>";

try {
    $pdo->beginTransaction();

    // Get random user ID
    $users = $pdo->query("SELECT id FROM users LIMIT 5")->fetchAll(PDO::FETCH_COLUMN);
    if (empty($users)) $users = [1]; // Fallback to admin if empty

    $count = 0;
    
    // Generate dates throughout 2024
    // Start: 2024-01-01, End: 2024-12-31
    // Current date assumption: 2025-12-27.
    // 2024 is roughly 360 to 720 days ago.
    
    for ($i = 1; $i <= 12; $i++) {
        // One transaction per month of 2024
        $month = str_pad($i, 2, '0', STR_PAD_LEFT);
        $day = rand(1, 28);
        $date = "2024-$month-$day " . rand(9, 17) . ":" . rand(0, 59) . ":00";
        
        $user_id = $users[array_rand($users)];
        $ref = "REF-2024-" . $month . "-" . rand(100,999);
        $amount = rand(50, 300);
        $possible_notes = [
            'Pembelian Buku & Alat Tulis',
            'Set Kelengkapan Sekolah Sesi 2024',
            'Bayaran Yuran Keahlian',
            'Belian Barangan Runcit',
            'Pembelian Tshirt & Lencana'
        ];
        $note = $possible_notes[array_rand($possible_notes)];
        
        $stmt = $pdo->prepare("INSERT INTO transactions (user_id, reference_no, total_amount, type, notes, created_at) VALUES (?, ?, ?, 'out', ?, ?)");
        $stmt->execute([$user_id, $ref, $amount, $note, $date]);
        $count++;
    }

    $pdo->commit();
    echo "<h3>✅ Created $count Transactions for 2024!</h3>";
    echo "Inserted records from Jan 2024 to Dec 2024.<br>";
    echo "<strong>Note:</strong> To see these, make sure to select <strong>'All Time'</strong> filter and sort by <strong>'Oldest'</strong>.";
    echo "<br><br><a href='transactions/index.php'>View Transactions</a>";

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo "Error: " . $e->getMessage();
}
?>
