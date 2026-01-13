<?php
require_once 'includes/db.php';
$econsave = $pdo->query("SELECT * FROM suppliers WHERE name LIKE '%Econsave Kluang%'")->fetchAll();
$mydin = $pdo->query("SELECT * FROM suppliers WHERE name LIKE '%Mydin%'")->fetchAll();

if (count($econsave) > 0 && count($mydin) === 0) {
    file_put_contents('VERIFIED.txt', 'SUCCESS');
}
