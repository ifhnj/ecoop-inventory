<?php
// seed_nametag_data.php
require_once 'config/database.php';

try {
    echo "<h2>📛 Seeding Nametag Orders...</h2>";
    
    // Clear existing orders to avoid mess
    $pdo->exec("TRUNCATE TABLE nametag_orders");
    echo "Deleted existing nametag orders.<br>";

    // Class Config
    $classes_lower = ['UM', 'UKM', 'USM', 'UTM', 'UIAM', 'UPM', 'UUM']; // Form 1-3
    $classes_upper = ['STA', 'STB', 'STC1', 'STC2', 'K1', 'K2', 'K3'];   // Form 4-5
    
    // Sample Student Names
    $names = [
        'AHMAD IDHAM BIN RAZAK', 'SITI NURHALIZA BINTI TARUDIN', 'CHONG WEI FENG', 'DEIVAN A/L MUTHU', 
        'NUR AMIRA BINTI AZMAN', 'MUHAMMAD HAFIZ BIN ROSLI', 'LEE ZII JIA', 'TAN WEE KIONG',
        'FARAH ANN ABDUL HADI', 'PANDELELA RINONG', 'AZIZULHASNI AWANG', 'NICOL DAVID',
        'KHOLOOD BINTI AMIR', 'JASON LOO', 'SARAH HILDEBRAND', 'ZUL ARIFFIN'
    ];

    $pdo->beginTransaction();

    // Generate ~25 orders
    for ($i = 0; $i < 25; $i++) {
        $form = rand(1, 5);
        $name = $names[array_rand($names)];
        
        // Select Class based on Form
        if ($form <= 3) {
            $class = $classes_lower[array_rand($classes_lower)];
        } else {
            $class = $classes_upper[array_rand($classes_upper)];
        }
        
        // Full Class String e.g. "1 UM" or "4 STA"
        $full_class = "$form $class";
        
        // Insert
        $stmt = $pdo->prepare("INSERT INTO nametag_orders (student_name, student_class, form_level, status, created_at) VALUES (?, ?, ?, 'pending', NOW() - INTERVAL ? DAY)");
        $stmt->execute([
            $name, 
            $full_class, 
            $form, 
            rand(0, 5) // Spread creation dates
        ]);
    }

    $pdo->commit();
    echo "✅ Successfully seeded 25 Nametag Orders.<br>";
    echo "<h3>🎉 Data Populated!</h3>";
    echo "<a href='nametag/index.php'>Go to Nametag Dashboard</a>";

} catch (Exception $e) {
    if($pdo->inTransaction()) $pdo->rollBack();
    die("Error: " . $e->getMessage());
}
?>
