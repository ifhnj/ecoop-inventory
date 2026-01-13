<?php
$dir = "c:/ecoop-inventory/assets/img";
$src = "$dir/logo.jpeg";
$dst = "$dir/logo.jpg";

if (file_exists($src)) {
    if (copy($src, $dst)) {
        echo "SUCCESS: Copied jpeg to jpg\n";
    } else {
        echo "ERROR: Failed to copy\n";
    }
} else {
    echo "ERROR: Source $src not found\n";
    print_r(scandir($dir));
}
?>
