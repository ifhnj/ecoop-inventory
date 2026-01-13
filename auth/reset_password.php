<?php
// auth/reset_password.php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

$email = $_GET['email'] ?? '';
$token = $_GET['token'] ?? '';
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'];
    $new_password = $_POST['password'];
    
    // Validation matches Registration
    if (strlen($new_password) < 8) {
        $error = "Password must be AT LEAST 8 characters.";
    } elseif (strlen($new_password) > 20) {
        $error = "Password must be MAX 20 characters.";
    } elseif (!preg_match('/[A-Z]/', $new_password)) {
        $error = "Password must contain at least one Uppercase letter.";
    } elseif (!preg_match('/[0-9]/', $new_password)) {
        $error = "Password must contain at least one Number.";
    } elseif (!preg_match('/[#*]/', $new_password)) {
        $error = "Password must contain at least one special character (# or *).";
    } elseif (preg_match('/[^A-Za-z0-9#*]/', $new_password)) {
        $error = "Password can ONLY contain letters, numbers, # and *.";
    } else {
        $hashed = password_hash($new_password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE email = ?");
        if ($stmt->execute([$hashed, $email])) {
            $message = "Password reset successful! <a href='login.php'>Login now</a>";
        } else {
            $error = "Failed to update password.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - E-COOP</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/ecoop-inventory/assets/css/main.css?v=<?php echo time(); ?>">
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
    </style>
</head>
<body>

<div class="card">
    <h2>Reset Password</h2>
    <p class="text-muted">Create a new password for <?php echo htmlspecialchars($email); ?></p>
    
    <?php if ($message): ?>
        <div class="alert bg-success" style="color:green; padding:10px; margin-bottom:10px; border-radius:8px; background:#dcfce7;"><?php echo $message; ?></div>
    <?php else: ?>
    
        <?php if ($error): ?>
            <div class="alert bg-danger" style="color:red; padding:10px; margin-bottom:10px; border-radius:8px; background:#fee2e2;"><?php echo $error; ?></div>
        <?php endif; ?>

        <form method="POST">
            <input type="hidden" name="email" value="<?php echo htmlspecialchars($email); ?>">
            <div class="form-group" style="text-align: left;">
                <label>New Password (8-20 Chars, Must have A-Z, 0-9 & #/*)</label>
                <input type="password" name="password" class="form-control" minlength="8" maxlength="20" required>
            </div>
            <button type="submit" class="btn btn-primary" style="width: 100%;">Set New Password</button>
        </form>
    
    <?php endif; ?>
</div>

</body>
</html>
