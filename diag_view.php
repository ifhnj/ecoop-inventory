<?php
// diag_view.php
require_once __DIR__ . '/includes/db.php';

$stmt = $pdo->query("SELECT id, name FROM suppliers");
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

$output = "--- DB DUMP ---\n";
if (empty($rows)) {
    $output .= "No suppliers found.\n";
} else {
    foreach ($rows as $r) {
        $output .= "[ID: " . $r['id'] . "] " . $r['name'] . "\n";
    }
}

// Write to file so agent can read it
file_put_contents('c:/ecoop-inventory/diag_output.txt', $output);
echo "Done. Written to c:/ecoop-inventory/diag_output.txt";
