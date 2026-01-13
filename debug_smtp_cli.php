<?php
// debug_smtp_cli.php
$log_file = 'C:/xampp2/sendmail/error.log';
$debug_file = 'C:/xampp2/sendmail/debug.log';

echo "--- SMTP DEBUGGER CLI ---\n";

if (!file_exists($log_file)) {
    echo "ERROR: Log file not found at $log_file\n";
} else {
    echo "reading $log_file...\n";
    $lines = file($log_file);
    $last = array_slice($lines, -5);
    foreach($last as $l) echo trim($l) . "\n";
}

echo "\n--- DEBUG LOG ---\n";
if (!file_exists($debug_file)) {
    echo "No debug file found.\n";
} else {
    echo "reading $debug_file...\n";
    $lines = file($debug_file);
    $last = array_slice($lines, -5);
    foreach($last as $l) echo trim($l) . "\n";
}
?>
