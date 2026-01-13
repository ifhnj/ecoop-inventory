<?php
echo "Checking directories...\n";

$dirs = [
    'C:\xampp2_backup',
    'C:\xampp2_backup\mysql\data',
    'C:\xampp2_backup\mysql\data\ecoop_db',
    'C:\xampp2\mysql\data',
    'C:\xampp2\mysql\data\ecoop_db'
];

foreach ($dirs as $dir) {
    if (is_dir($dir)) {
        echo "[OK] Found: $dir\n";
    } else {
        echo "[MISSING] Not Found: $dir\n";
    }
}
?>
