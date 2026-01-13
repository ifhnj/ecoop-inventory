<?php
require_once 'config/database.php';
$fp = fopen('debug_dump.txt', 'w');

try {
    fwrite($fp, "--- TEACHERS TABLE ---\n");
    $stmt = $pdo->query("SELECT id, name, room_name FROM teachers LIMIT 5");
    fwrite($fp, print_r($stmt->fetchAll(PDO::FETCH_ASSOC), true));

    fwrite($fp, "\n--- DEBTORS TABLE (TEACHERS) ---\n");
    $stmt = $pdo->query("SELECT id, name, reference_info FROM debtors WHERE type='teacher' LIMIT 5");
    fwrite($fp, print_r($stmt->fetchAll(PDO::FETCH_ASSOC), true));

    fwrite($fp, "\n--- DEBTORS TABLE (STUDENTS) ---\n");
    $stmt = $pdo->query("SELECT id, name, reference_info FROM debtors WHERE type='student' LIMIT 5");
    fwrite($fp, print_r($stmt->fetchAll(PDO::FETCH_ASSOC), true));
    
} catch (Exception $e) {
    fwrite($fp, "ERROR: " . $e->getMessage());
}
fclose($fp);
echo "Dump Complete.";
?>
