<?php
// seed_general_debt.php
require_once 'config/database.php';

try {
    echo "<h1>🔄 MASTER SEED: Debt Modules...</h1>";

    // Open Log File
    $logFile = fopen("seed.log", "w");
    function logMsg($msg) { global $logFile; fwrite($logFile, $msg . "\n"); echo $msg . "<br>"; }

    logMsg("STARTED SEEDING...");

    // 1. Factory Reset (Clear All Debt Related Tables)
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
    $tables = ['teachers', 'photostat_debts', 'debtors', 'general_debts'];
    foreach ($tables as $t) {
        $pdo->exec("DELETE FROM $t"); // Use DELETE for safety
        $pdo->exec("ALTER TABLE $t AUTO_INCREMENT = 1"); // Reset ID
        logMsg("🗑️ Cleared table: $t");
    }
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");

    // 2. Define Master Teacher List (Target: 128 Teachers)
    $base_teachers = [
        'Azman', 'Fatimah', 'Wong', 'Robert', 'Siti Aminah', 'Abdullah', 'Tan', 'Kumar', 
        'Hajah Rohana', 'Razak', 'Lee', 'Nurul', 'Aishah', 'Musa', 'David', 'Sarah',
        'Zainal', 'Rosnah', 'Lim', 'Gopal', 'Hasnah', 'Ibrahim', 'Chong', 'Anand',
        'Zubir', 'Mariam', 'Ng', 'Sivarajan', 'Shafiq', 'Norlia', 'Khoo', 'Devi'
    ];
    
    $titles = ['Cikgu', 'Ustaz', 'Ustazah', 'En.', 'Pn.', 'Sir', 'Madam'];
    $rooms = ['Bilik Guru Aster', 'Bilik Guru Lily'];
    
    $teachers_data = [];
    $count = 0;
    while ($count < 128) {
        $name_base = $base_teachers[$count % count($base_teachers)];
        $title = $titles[$count % count($titles)];
        // Add number suffix if creating duplicates (e.g. Cikgu Azman 2)
        $suffix = ($count >= count($base_teachers)) ? " " . (intval($count / count($base_teachers)) + 1) : "";
        
        $full_name = "$title $name_base$suffix";
        $room = $rooms[array_rand($rooms)];
        
        $teachers_data[] = [$full_name, $room];
        $count++;
    }

    // 3. Seed Teachers into BOTH tables
    $stmt_teacher = $pdo->prepare("INSERT INTO teachers (name, room_name) VALUES (?, ?)");
    $stmt_debtor = $pdo->prepare("INSERT INTO debtors (name, type, reference_info) VALUES (?, 'teacher', ?)");

    $teacher_ids_map = []; // Map name -> Teacher ID

    foreach ($teachers_data as $t) {
        $name = $t[0];
        $room = $t[1];

        // A. Insert into 'teachers' (Photostat Module)
        $stmt_teacher->execute([$name, $room]);
        $tid = $pdo->lastInsertId();
        
        // B. Insert into 'debtors' (General Debt Module)
        $stmt_debtor->execute([$name, $room]);
        $did = $pdo->lastInsertId();
        
        $teacher_ids_map[$name] = ['tid' => $tid, 'did' => $did];
    }
    logMsg("✅ Seeded " . count($teacher_ids_map) . " Teachers (Synced across both modules).");

    // 4. Seed Photostat Debts (Optional filler)
    $stmt_pdebt = $pdo->prepare("INSERT INTO photostat_debts (teacher_id, copies, amount, created_at) VALUES (?, ?, ?, NOW())");
    foreach ($teacher_ids_map as $ids) {
        if(rand(0,1)) {
            $stmt_pdebt->execute([$ids['tid'], 100, 5.00]);
        }
    }
    echo "✅ Seeded Photostat Debts.<br>";

    // 5. Seed Students (General Debt Only)
    $forms_lower = ['1', '2', '3'];
    $classes_lower = ['UM', 'UKM', 'USM', 'UTM', 'UPM', 'UIAM', 'UUM'];
    $forms_upper = ['4', '5'];
    $classes_upper = ['STA', 'STB', 'STC1', 'STC2', 'K1', 'K2', 'K3'];
    
    $student_names = [
        'Ali Bin Abu', 'Siti Aminah', 'Chong Wei', 'Muthusamy A/L Raju', 
        'Nurul Huda', 'Ahmad Albab', 'Sarah Lee', 'Jessica Tan', 
        'Ravi Kumar', 'Wan Aiman', 'Farah Nabilah', 'Kevin Khoo',
        'Tan Mei Ling', 'Mohd Hafiz', 'Nur Ain'
    ];

    $stmt_student = $pdo->prepare("INSERT INTO debtors (name, type, reference_info) VALUES (?, 'student', ?)");
    $added_students = 0;

    foreach ($student_names as $name) {
        if (rand(0, 1) == 0) {
            $form = $forms_lower[array_rand($forms_lower)];
            $class = $classes_lower[array_rand($classes_lower)];
        } else {
            $form = $forms_upper[array_rand($forms_upper)];
            $class = $classes_upper[array_rand($classes_upper)];
        }
        $full_class = "$form $class";
        
        $stmt_student->execute([$name, $full_class]);
        $added_students++;
    }
    echo "✅ Seeded $added_students Students with correct class names.<br>";

    // 6. Generate General Debts (Random)
    $stmt_gdebt = $pdo->prepare("INSERT INTO general_debts (debtor_id, description, amount, created_at) VALUES (?, ?, ?, NOW())");
    $items = [
        ['Pilot Pen', 3.50],
        ['Buku Log', 2.00]
    ];
    
    // Get all debtors IDs
    $all_debtors = $pdo->query("SELECT id FROM debtors")->fetchAll(PDO::FETCH_COLUMN);
    
    foreach ($all_debtors as $did) {
        if(rand(0,10) > 3) { // 70% chance to have debt
            $item = $items[array_rand($items)];
            $stmt_gdebt->execute([$did, $item[0], $item[1]]);
        }
    }

    logMsg("🎉 Done! Data is now perfectly clean and synced.");
    fclose($logFile);
    echo "<a href='general_debt/index.php'>Go to General Debt</a> | <a href='photostat/index.php'>Go to Photostat</a>";

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo "❌ Error: " . $e->getMessage();
}
?>
