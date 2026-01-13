<?php
// delete_user_iffah.php
require_once 'config/database.php';

try {
    echo "<h2>🗑️ Deleting Specific User Data...</h2>";
    
    $username = 'staff_iffah';
    $email = 'iffahnajiha@gmail.com';

    $stmt = $pdo->prepare("DELETE FROM users WHERE username = ? OR email = ?");
    $stmt->execute([$username, $email]);
    
    $count = $stmt->rowCount();
    
    if ($count > 0) {
        echo "<h3 style='color:green'>✅ Successfully deleted $count record(s).</h3>";
        echo "<p>User '$username' and/or email '$email' have been removed.</p>";
    } else {
        echo "<h3 style='color:orange'>ℹ️ No matching records found (Maybe already deleted).</h3>";
    }
    
    echo "<p>You can now <a href='auth/register.php'>Sign Up</a> again.</p>";

} catch (Exception $e) {
    echo "<h3 style='color:red'>Error: " . $e->getMessage() . "</h3>";
}
?>
