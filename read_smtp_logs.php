<?php
// read_smtp_logs.php
$log_file = 'C:/xampp2/sendmail/error.log';
$debug_file = 'C:/xampp2/sendmail/debug.log';

echo "<h2>🕵️ SMTP Log Viewer</h2>";

function read_tail($file, $lines = 15) {
    if (!file_exists($file)) return "File not found.";
    $data = file($file);
    return implode("<br>", array_slice($data, -$lines));
}

echo "<h3>Error Log (Last 15 lines):</h3>";
echo "<div style='background:#f8d7da; padding:10px; border:1px solid red;'>";
echo read_tail($log_file);
echo "</div>";

echo "<h3>Debug Log (Last 15 lines):</h3>";
echo "<div style='background:#e2e3e5; padding:10px; border:1px solid #ccc;'>";
echo read_tail($debug_file);
echo "</div>";
?>
