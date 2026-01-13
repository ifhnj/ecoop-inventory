<?php
$root = 'C:\xampp2_backup';
echo "Scanning $root...\n";

if (!is_dir($root)) {
    die("Root backup folder not found.\n");
}

$files = scandir($root);
foreach ($files as $f) {
    if ($f == '.' || $f == '..') continue;
    echo "- $f\n";
    if ($f == 'mysql' && is_dir("$root/$f")) {
        echo "  [Found mysql folder]\n";
        $sub = scandir("$root/$f");
        foreach ($sub as $s) {
            if ($s == '.' || $s == '..') continue;
            echo "  - $s\n";
            if ($s == 'data' && is_dir("$root/$f/$s")) {
                echo "    [Found data folder]\n";
                $deep = scandir("$root/$f/$s");
                foreach ($deep as $d) {
                    if ($d == '.' || $d == '..') continue;
                    echo "    - $d\n";
                }
            }
        }
    }
}
?>
