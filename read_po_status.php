<?php
require_once 'config/database.php';
try {
    $stmt = $pdo->query("SELECT id, reference_no, delivery_status, status FROM transactions ORDER BY id DESC LIMIT 5");
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $out = "";
    foreach ($rows as $r) {
        $out .= "Ref: {$r['reference_no']} | D_Status: [{$r['delivery_status']}] | Status: [{$r['status']}]\n";
    }
    file_put_contents('po_status_dump.txt', $out);
    echo "Dumped.";
} catch (Exception $e) {
    echo $e->getMessage();
}
?>
