<?php
// debug_dump_append.php
$file = 'c:/ecoop-inventory/dump_suppliers.txt';
if (is_writable($file)) {
    file_put_contents($file, "\nPHP CAN WRITE TO THIS FILE", FILE_APPEND);
    echo "Success";
} else {
    echo "Fail: Not writable";
    // Try temp dir
    $tmp = sys_get_temp_dir() . '/dump.txt';
    file_put_contents($tmp, "Fallback write");
    echo " | Wrote to fallback: $tmp";
}
