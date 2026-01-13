<?php
// auth/forgot_password.php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    
    // Check if email exists
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    
    if ($user) {
        // Generate Token
        $token = bin2hex(random_bytes(16));
        
        // Update User with Token (In real app, store in DB. Here using simple approach or just link)
        // ideally: UPDATE users SET reset_token = $token WHERE email = ...
        
        $reset_link = "http://localhost/ecoop-inventory/auth/reset_password.php?token=$token&email=" . urlencode($email);
        
        // Send REAL Email
        $subject = "Reset Password - E-COOP";
        $headers = "From: ecoop@localhost\r\n";
        $headers .= "MIME-Version: 1.0\r\n";
        $headers .= "Content-Type: text/html; charset=ISO-8859-1\r\n";
        
        $email_message = "
        <h3>Reset Password Request</h3>
        <p>Click the link below to set a new password:</p>
        <p><a href='$reset_link'>$reset_link</a></p>
        <p>If you did not request this, ignore this email.</p>
        ";
        
        // Try to send real email, but fallback to direct link if it fails (localhost issue)
        if (@mail($email, $subject, $email_message, $headers)) {
            $message = "✅ Reset link has been sent to <strong>$email</strong>. Check your Inbox/Spam.";
        } else {
            // Plan B: Show link directly if SMTP fails
            $error = "❌ Gagal hantar email (SMTP Error).<br>Tapi takpe, ini <strong>Link Reset (Debug):</strong> <a href='$reset_link'>KLIK SINI UNTUK RESET</a>";
        }
    } else {
        $error = "Email not found in our system.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - E-COOP</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/main.css?v=<?php echo time(); ?>">
    <style>
        body {
            background-color: #1b4332;
            display: flex;
            align-items: center;
            justify-content: center;
            height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .card {
            background: white;
            padding: 40px;
            border-radius: 12px;
            width: 100%;
            max-width: 400px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.2);
            text-align: center;
        }
        .card h2 {
            color: #1b4332;
            margin-bottom: 20px;
            font-weight: 800;
        }
        .btn-primary {
            background-color: #1b4332;
            border: none;
            padding: 10px;
            font-weight: bold;
        }
        .btn-primary:hover {
            background-color: #143225;
        }
        /* Fix Chrome Autofill Yellow Background */
        input:-webkit-autofill,
        input:-webkit-autofill:hover, 
        input:-webkit-autofill:focus, 
        input:-webkit-autofill:active{
            -webkit-box-shadow: 0 0 0 30px white inset !important;
        }
    </style>
</head>
<body>

<div class="card">
    <h2>Password Recovery</h2>
    <p class="text-muted">Enter your email to reset password.</p>
    
    <?php if ($message): ?>
        <div class="alert bg-success" style="color:green; padding:10px; margin-bottom:10px; border-radius:8px; background:#dcfce7;"><?php echo $message; ?></div>
    <?php endif; ?>
    
    <?php if ($error): ?>
        <div class="alert bg-danger" style="color:red; padding:10px; margin-bottom:10px; border-radius:8px; background:#fee2e2;"><?php echo $error; ?></div>
    <?php endif; ?>

    <form method="POST">
        <div class="form-group" style="text-align: left;">
            <!-- Label Removed as requested -->
            <input type="email" name="email" class="form-control" placeholder="Email Address" required>
        </div>
        <button type="submit" class="btn btn-primary" style="width: 100%;">Send Reset Link</button>
    </form>
    
    <div style="margin-top: 20px;">
        <a href="login.php" style="text-decoration: none; color: #666;">Back to Login</a>
    </div>
</div>

</body>
</html>
