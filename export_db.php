<?php
// export_db.php
$host = 'localhost';
$db   = 'ecoop_db';
$user = 'root';
$pass = '';

$date = date('Y-m-d_H-i-s');
$filename = "ecoop_db_backup_$date.sql";

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    
    $sqlScript = "-- E-COOP Database Backup\n";
    $sqlScript .= "-- Generated: $date\n\n";
    $sqlScript .= "SET FOREIGN_KEY_CHECKS=0;\n\n";

    foreach ($tables as $table) {
        // Structure
        $row = $pdo->query("SHOW CREATE TABLE $table")->fetch(PDO::FETCH_NUM);
        $sqlScript .= "\n\n" . $row[1] . ";\n\n";

        // Data
        $rows = $pdo->query("SELECT * FROM $table")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $row) {
            $cols = array_keys($row);
            $vals = array_map(function($val) use ($pdo) {
                if ($val === null) return "NULL";
                return $pdo->quote($val);
            }, array_values($row));
            
            $sqlScript .= "INSERT INTO $table (`" . implode("`, `", $cols) . "`) VALUES (" . implode(", ", $vals) . ");\n";
        }
    }
    
    $sqlScript .= "\n\nSET FOREIGN_KEY_CHECKS=1;\n";

    file_put_contents($filename, $sqlScript);
    echo "Database exported successfully to <strong>$filename</strong>";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
