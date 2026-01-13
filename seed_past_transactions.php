<?php
// seed_past_transactions.php
require_once 'config/database.php';

echo "<h2>🕰️ Seeding Past Transactions...</h2>";

try {
    $pdo->beginTransaction();

    // 1. Get random User IDs (Staff/Admin) to assign sales to
    $users = $pdo->query("SELECT id FROM users")->fetchAll(PDO::FETCH_COLUMN);
    if (empty($users)) die("No users found.");

    // 2. Define Time Periods to seed
    // We want to test: 7 days, Month, 6 Months, Year
    $periods = [
        ['desc' => 'Last Week', 'min_days' => 2, 'max_days' => 6],
        ['desc' => 'Last Month', 'min_days' => 10, 'max_days' => 28],
        ['desc' => '3 Months Ago', 'min_days' => 40, 'max_days' => 80],
        ['desc' => '6 Months Ago', 'min_days' => 100, 'max_days' => 170],
        ['desc' => 'Last Year', 'min_days' => 200, 'max_days' => 360],
        ['desc' => 'Over a Year Ago', 'min_days' => 380, 'max_days' => 500]
    ];

    $count = 0;

    foreach ($periods as $p) {
        // Create 3-5 transactions per period
        $num_tx = rand(3, 5);
        
        for ($i = 0; $i < $num_tx; $i++) {
            $days_ago = rand($p['min_days'], $p['max_days']);
            $date = date('Y-m-d H:i:s', strtotime("-$days_ago days"));
            
            $user_id = $users[array_rand($users)];
            $ref_no = 'REF-PAST-' . time() . '-' . rand(100, 999);
            $amount = rand(10, 200) + (rand(0, 99) / 100);
            $type = 'out'; // Mostly sales
            $possible_notes = [
                'Pembelian Buku Latihan',
                'Set Alat Tulis Peperiksaan',
                'Pembelian Fail & Kertas',
                'Barangan Keperluan Diri',
                'Bayaran Fotostat'
            ];
            $notes = $possible_notes[array_rand($possible_notes)];

            $stmt = $pdo->prepare("INSERT INTO transactions (user_id, reference_no, total_amount, type, notes, created_at) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$user_id, $ref_no, $amount, $type, $notes, $date]);
            
            $count++;
        }
    }

    $pdo->commit();
    echo "<h3>✅ Created $count Past Transactions!</h3>";
    echo "This includes data from: <ul>";
    foreach ($periods as $p) echo "<li>" . $p['desc'] . "</li>";
    echo "</ul>";
    echo "<br><a href='transactions/index.php'>View History</a>";

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo "Error: " . $e->getMessage();
}
?>
