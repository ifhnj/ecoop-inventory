<?php
// seed_teachers_debt.php
require_once 'config/database.php';

echo "<h2>🏫 Seeding Teachers & Debt...</h2>";

try {
    $pdo->beginTransaction();

    // 1. Realistic Teacher List
    // Mix of Cikgu, Ustaz, Ustazah
    $teachers_data = [
        ['Cikgu Azman', 'Bilik Guru Aster'],
        ['Ustazah Fatimah', 'Bilik Guru Lily'],
        ['Cikgu Wong', 'Bilik Guru Aster'],
        ['Sir Robert', 'Bilik Guru Lily'],
        ['Cikgu Siti Aminah', 'Bilik Guru Aster'],
        ['Ustaz Abdullah', 'Bilik Guru Lily'],
        ['Cikgu Tan', 'Bilik Guru Aster'],
        ['Cikgu Kumar', 'Bilik Guru Lily'],
        ['Pn. Hajah Rohana', 'Bilik Guru Aster'],
        ['En. Razak', 'Bilik Guru Lily'],
        ['Cikgu Lee', 'Bilik Guru Aster'],
        ['Ustazah Nurul', 'Bilik Guru Lily']
    ];

    $teacher_ids = [];

    // Insert or Get ID
    $check_stmt = $pdo->prepare("SELECT id FROM teachers WHERE name = ?");
    $insert_stmt = $pdo->prepare("INSERT INTO teachers (name, room_name) VALUES (?, ?)");

    foreach ($teachers_data as $t) {
        $name = $t[0];
        $room = $t[1];
        
        $check_stmt->execute([$name]);
        $id = $check_stmt->fetchColumn();
        
        if (!$id) {
            $insert_stmt->execute([$name, $room]);
            $id = $pdo->lastInsertId();
            echo "Added Teacher: $name ($room)<br>";
        }
        $teacher_ids[] = $id;
    }

    // 2. Clear existing debts to avoid clutter? No, let's append.
    
    // 3. Generate Debts
    // Generate 30-50 random debts
    $stmt_debt = $pdo->prepare("INSERT INTO photostat_debts (teacher_id, copies, amount, amount_paid, is_paid, created_at) VALUES (?, ?, ?, ?, ?, ?)");
    
    $count = 0;
    for ($i = 0; $i < 40; $i++) {
        $t_id = $teacher_ids[array_rand($teacher_ids)];
        
        // Random Date (Last 3 months)
        $days_ago = rand(0, 90);
        $date = date('Y-m-d H:i:s', strtotime("-$days_ago days"));
        
        // Debt Details
        $copies = rand(10, 200);
        $rate = 0.05; // 5 sen per copy
        $amount = $copies * $rate;
        
        // Logical Random Payment Status
        // If > RM5, maybe 50% chance unpaid
        // If < RM2, maybe 80% chance unpaid (malas bayar)
        // Adjust logic closely
        
        $is_paid = rand(0, 10) > 4 ? 1 : 0; // 60% paid
        $paid_amt = $is_paid ? $amount : 0;
        
        // Partial payment scenario (rare)
        if (!$is_paid && rand(0,10) > 8) {
            $paid_amt = $amount / 2; // Paid half
        }
        
        // If fully paid, mark is_paid=1
        if ($paid_amt >= $amount) $is_paid = 1;

        $stmt_debt->execute([$t_id, $copies, $amount, $paid_amt, $is_paid, $date]);
        $count++;
    }

    $pdo->commit();
    echo "<h3>✅ Seeded $count Debt Records for Teachers!</h3>";
    echo "<br><a href='photostat/index.php'>View Debt Dashboard</a>";

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo "Error: " . $e->getMessage();
}
?>
