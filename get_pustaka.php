<?php
require_once 'includes/db.php';
$stmt = $pdo->query("SELECT id, name FROM suppliers WHERE name LIKE 'Pustaka%'");
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
foreach($rows as $r) {
    echo "ID: " . $r['id'] . " | Name: " . $r['name'] . "\n";
}
