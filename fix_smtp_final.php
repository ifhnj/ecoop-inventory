<?php
// fix_smtp_final.php
$php_ini = 'C:/xampp2/php/php.ini';
$sendmail_ini = 'C:/xampp2/sendmail/sendmail.ini';

echo "<h2>🔧 FORCE Fixing PHP.ini</h2>";

if (file_exists($php_ini)) {
    $content = file_get_contents($php_ini);
    
    // We simply Append to the end to override everything else
    // This is "dirty" but effective if regex fails
    $config_append = "\n\n" . 
        "; --- ECOOP AUTO CONFIG ---\n" . 
        "[mail function]\n" . 
        "SMTP=smtp.gmail.com\n" . 
        "smtp_port=587\n" . 
        "sendmail_from=iffahnajiha@gmail.com\n" . 
        "sendmail_path = \"C:\xampp2\sendmail\sendmail.exe -t\"\n" . 
        "; ------------------------\n";
        
    // Check if we already appended it to avoid duplicates
    if (strpos($content, 'ECOOP AUTO CONFIG') === false) {
        if(file_put_contents($php_ini, $content . $config_append)){
            echo "<h3 style='color:green'>✅ Successfully APPENDED config to php.ini</h3>";
            echo "<p>Added sendmail_path to the bottom of the file.</p>";
        } else {
             echo "<h3 style='color:red'>❌ Failed to write to php.ini (Permission error?)</h3>";
        }
    } else {
        echo "<h3 style='color:orange'>ℹ️ Config already present. skipping append.</h3>";
    }
    
} else {
    echo "<h3 style='color:red'>❌ php.ini not found at $php_ini</h3>";
    echo "Is your XAMPP really at C:\\xampp2 ?";
}

echo "<h3>Next Steps:</h3>";
echo "<ol>";
echo "<li>Open <strong>XAMPP Control Panel</strong></li>";
echo "<li><strong>STOP</strong> Apache</li>";
echo "<li>Wait 5 seconds...</li>";
echo "<li><strong>START</strong> Apache</li>";
echo "<li><a href='test_email.php'>Try Email Test Again</a></li>";
echo "</ol>";
?>
