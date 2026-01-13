<?php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

if (isLoggedIn()) {
    redirect('../dashboard/index.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    if (empty($username) || empty($password)) {
        $error = "Please fill in all fields.";
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if (!$user) {
            $error = "Username not found. (Input: '$username')";
            // DEBUG
            echo "<!-- DEBUG: User not found query for '$username' returned empty. -->";
        } elseif (!password_verify($password, $user['password'])) {
            $error = "Incorrect password.";
            // DEBUG
            echo "<!-- DEBUG: Hash verification failed. \nInput Pass: '$password' \nStored Hash: '{$user['password']}' -->";
        } else {
            // Check Status (Only block if explicitly rejected)
            if ($user['status'] === 'rejected') {
                $error = "Account rejected. Contact Admin.";
            } else {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['role'] = $user['role'];
                
                // Redirect based on Role
                if ($user['role'] === 'supplier') {
                    redirect('../supplier/dashboard.php');
                } elseif ($user['role'] === 'admin') {
                    redirect('../admin/dashboard.php');
                } else {
                    redirect('../dashboard/index.php');
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - E-COOP</title>
    <link rel="stylesheet" href="../assets/css/main.css?v=<?php echo time(); ?>">
    <style>
        body {
            background-color: #1b4332;
            display: flex;
            align-items: center;
            justify-content: center;
            height: 100vh;
        }
        .login-card {
            background: white;
            padding: 40px;
            border-radius: 12px;
            width: 100%;
            max-width: 400px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.2);
            text-align: center;
        }
        .login-card h2 {
            margin-bottom: 20px;
            color: #1b4332;
        }
        .alert {
            background-color: #fee2e2;
            color: #ef4444;
            padding: 10px;
            border-radius: 6px;
            margin-bottom: 20px;
            font-size: 0.9rem;
        }
    </style>
</head>
<body>

<div class="login-card">
    <h2 style="font-weight: 800;">E-COOP</h2>
    <p style="margin-bottom: 30px; color: #666;">Sign in to your account</p>
    
    <?php if ($error): ?>
        <div class="alert"><?php echo $error; ?></div>
    <?php endif; ?>

    <form method="POST">
        <div class="form-group" style="text-align: left;">
            <label>Username</label>
            <input type="text" name="username" class="form-control" placeholder="Enter username" required>
        </div>
        <div class="form-group" style="text-align: left;">
            <label>Password</label>
            <input type="password" name="password" class="form-control" placeholder="Enter password" required>
            <small><a href="forgot_password.php" style="color: #666; float: right;">Forgot Password?</a></small>
        </div>
        <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 10px;">Sign In</button>
    </form>
    
    <div style="margin-top: 20px; font-size: 0.8rem; color: #888;">
        Don't have an account? <a href="register.php" style="color: #1b4332; font-weight: bold;">Sign Up</a>
        <br><br>
        Default Admin: <b>admin</b> / <b>admin123</b>
    </div>
</div>

</body>
</html>
