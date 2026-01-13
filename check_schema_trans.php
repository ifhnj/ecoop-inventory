<?php
require_once 'config/database.php';

try {
    $stmt = $pdo->query("DESCRIBE transactions");
    $cols = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $log = "=== TRANSACTIONS SCHEMA ===\n";
    foreach ($cols as $c) {
        $log .= "{$c['Field']} | {$c['Type']} | {$c['Default']}\n";
    }

    file_put_contents('schema_trans_check.txt', $log);
    echo "Done.";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
