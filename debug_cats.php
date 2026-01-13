<?php
require 'config/database.php'; 
$s=$pdo->query('SELECT id, name FROM categories'); 
echo "<pre>";
print_r($s->fetchAll(PDO::FETCH_ASSOC));
echo "</pre>";
?>
