<?php
// test_email.php
ini_set('display_errors', 1);
error_reporting(E_ALL);

echo "<h2>📧 Email Test Debugger</h2>";

// Check configuration
$smtp_port = ini_get('smtp_port');
$sendmail_path = ini_get('sendmail_path');

echo "<strong>Current Settings:</strong><br>";
echo "sendmail_path: " . ($sendmail_path ? htmlspecialchars($sendmail_path) : "<span style='color:red'>Not Set</span>") . "<br>";
echo "SMTP (Windows Default): " . ini_get('SMTP') . "<br>";
echo "smtp_port: $smtp_port<br><br>";

if (empty($sendmail_path)) {
    echo "<h3 style='color:red'>❌ Problem: 'sendmail_path' is NOT active.</h3>";
    echo "<p>Please <strong>RESTART APACHE</strong> in XAMPP Control Panel.</p>";
} else {
    echo "<h3>Attempting to send...</h3>";
    
    $to = 'iffahnajiha@gmail.com'; // Hardcoded based on user request
    $subject = 'Final Test from Ecoop';
    $message = 'If you see this, the connection via sendmail.exe is working!';
    $headers = 'From: ecoop@localhost' . "\r\n" .
        'X-Mailer: PHP/' . phpversion();

    if (mail($to, $subject, $message, $headers)) {
        echo "<h2 style='color:green'>✅ Sent to sendmail.exe!</h2>";
        echo "<p>Now check the log file at <code>C:/xampp2/sendmail/error.log</code> if it doesn't arrive.</p>";
        echo "<p>Possible log errors: <em>Auth failed</em> (Password wrong) or <em>Connection timed out</em>.</p>";
    } else {
        echo "<h2 style='color:red'>❌ Failed to hand over to sendmail.</h2>";
    }
}
?>
