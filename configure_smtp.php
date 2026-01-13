<?php
// configure_smtp.php
$sendmail_ini = 'C:/xampp2/sendmail/sendmail.ini';
$php_ini = 'C:/xampp2/php/php.ini';

$user_email = 'iffahnajiha@gmail.com';
$user_pass = 'b8.g8RmUYQTnJig';

echo "<h2>⚙️ Configuring SMTP...</h2>";

// 1. Configure sendmail.ini
if (file_exists($sendmail_ini)) {
    $content = file_get_contents($sendmail_ini);
    // basic replacement logic (finding defaults and replacing)
    // We'll just append/overwrite the critical section for Gmail
    
    // Create new clean config for Gmail
    $new_config = "[sendmail]
smtp_server=smtp.gmail.com
smtp_port=587
error_logfile=error.log
debug_logfile=debug.log
auth_username=$user_email
auth_password=$user_pass
force_sender=$user_email
";
    file_put_contents($sendmail_ini, $new_config);
    echo "✅ Updated sendmail.ini<br>";
} else {
    echo "❌ sendmail.ini not found at $sendmail_ini<br>";
}

// 2. Configure php.ini
if (file_exists($php_ini)) {
    $content = file_get_contents($php_ini);
    
    // Ensure sendmail_path is set correctly
    // Regex replace to uncomment or set path
    // This is tricky with simple replace, so we'll check if it's already set
    // For XAMPP, usually: sendmail_path = "\"C:\xampp\sendmail\sendmail.exe\" -t"
    
    $path_str = 'sendmail_path = "C:\xampp2\sendmail\sendmail.exe -t"';
    
    // Check if commented out
    if (strpos($content, ';sendmail_path') !== false) {
        $content = str_replace(';sendmail_path', 'sendmail_path', $content);
        // We might need to be more aggressive and replace the line
        // But let's try to just append if not sure, though duplication is bad.
    }
    
    // Basic approach: Replace ANY sendmail_path line with our target
    $content = preg_replace('/^;?sendmail_path\s*=.*$/m', $path_str, $content);
    
    file_put_contents($php_ini, $content);
    echo "✅ Updated php.ini<br>";
} else {
    echo "❌ php.ini not found at $php_ini<br>";
}

echo "<h3>3. Sending Test Email...</h3>";

$to = 'iffahnajiha@gmail.com';
$subject = 'Test Email from Ecoop Localhost';
$message = 'If you receive this, the SMTP setup works!';
$headers = 'From: ' . $user_email . "\r\n" .
    'Reply-To: ' . $user_email . "\r\n" .
    'X-Mailer: PHP/' . phpversion();

if (mail($to, $subject, $message, $headers)) {
    echo "<h2 style='color:green'>🎉 SUCCESS: Email sent! Check your inbox/spam.</h2>";
} else {
    echo "<h2 style='color:red'>❌ FAILED to send email.</h2>";
    echo "Check C:/xampp2/sendmail/error.log for details.";
}
?>
