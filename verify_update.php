<?php
require_once 'includes/db.php';
$econsave = $pdo->query("SELECT * FROM suppliers WHERE name LIKE '%Econsave Kluang%'")->fetchAll();
$mydin = $pdo->query("SELECT * FROM suppliers WHERE name LIKE '%Mydin%'")->fetchAll();

echo "Econsave Count: " . count($econsave) . "\n";
echo "Mydin Count: " . count($mydin) . "\n";

if (count($econsave) > 0 && count($mydin) === 0) {
    echo "SUCCESS_VERIFIED";
} else {
    echo "FAILURE_VERIFIED";
}
