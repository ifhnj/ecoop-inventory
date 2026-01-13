<?php
require_once 'config/database.php';
$stmt = $pdo->query("DESCRIBE transactions");
$cols = $stmt->fetchAll(PDO::FETCH_ASSOC);
foreach ($cols as $c) {
    echo $c['Field'] . " (" . $c['Type'] . ")<br>";
}
?>
