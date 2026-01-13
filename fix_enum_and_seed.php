<?php
require_once 'config/database.php';
echo "<h2>🔧 Fixing 'type' ENUM...</h2>";

try {
    // 1. Get Current Definition
    $row = $pdo->query("SHOW COLUMNS FROM transactions LIKE 'type'")->fetch(PDO::FETCH_ASSOC);
    $typeType = $row['Type'];
    echo "Current Type: $typeType<br>";

    // 2. Check if 'return_out' is missing
    if (strpos($typeType, "'return_out'") === false) {
        // Extract existing values
        preg_match("/^enum\((.*)\)$/", $typeType, $matches);
        $currentValues = $matches[1];
        
        // Append 'return_out'
        $newDefinition = "ENUM($currentValues, 'return_out')";
        
        $pdo->exec("ALTER TABLE transactions MODIFY COLUMN type $newDefinition DEFAULT 'in'");
        echo "✅ Updated ENUM to include 'return_out'.<br>";
    } else {
        echo "Type 'return_out' already exists in ENUM.<br>";
    }

    // 3. Now Force Seed AGAIN here immediately
    echo "<h3>🚀 Force Seeding Now...</h3>";
    $staffID = $pdo->query("SELECT id FROM users  WHERE role='staff' LIMIT 1")->fetchColumn();
    $suppID = $pdo->query("SELECT id FROM suppliers LIMIT 1")->fetchColumn();
    
    if($staffID && $suppID) {
        $ref = 'RET-FIX-' . time();
        $pdo->prepare("INSERT INTO transactions (type, reference_no, user_id, supplier_id, status, delivery_status, notes, total_amount, created_at) VALUES ('return_out', ?, ?, ?, 'pending', 'pending', 'Fixed Enum Test', 10.00, NOW())")->execute([$ref, $staffID, $suppID]);
        echo "✅ Created Test Return: $ref<br>";
    } else {
        echo "Still missing staff/supplier.<br>";
    }

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
