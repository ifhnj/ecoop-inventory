<?php
require_once __DIR__ . '/../includes/db.php';
echo "DIAGNOSTIC START\n";
$stmt = $pdo->query("SELECT id, name FROM suppliers");
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
foreach ($rows as $r) {
    echo "[ID: " . $r['id'] . "] " . $r['name'] . "\n";
}
echo "DIAGNOSTIC END";
