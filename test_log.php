<?php
$file = 'pos_debug.log';
if (file_put_contents($file, "Test Log Write\n")) {
    echo "Write Success to $file";
} else {
    echo "Write Failed";
}
?>
