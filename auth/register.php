<?php
// auth/register.php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

if (isLoggedIn()) {
    redirect('../dashboard/index.php');
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name']);
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);
    $confirm_password = trim($_POST['confirm_password']);
    $role = $_POST['role'];

    // Validation
    if (empty($full_name) || empty($username) || empty($email) || empty($password)) {
        $error = "Please fill in all fields.";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format.";
    } elseif (strlen($password) < 8) {
        $error = "Password must be AT LEAST 8 characters.";
    } elseif (strlen($password) > 20) {
        $error = "Password must be MAX 20 characters.";
    } elseif (!preg_match('/[A-Z]/', $password)) {
        $error = "Password must contain at least one Uppercase letter.";
    } elseif (!preg_match('/[0-9]/', $password)) {
        $error = "Password must contain at least one Number.";
    } elseif (!preg_match('/[#*]/', $password)) {
        $error = "Password must contain at least one special character (# or *).";
    } elseif (preg_match('/[^A-Za-z0-9#*]/', $password)) {
        $error = "Password can ONLY contain letters, numbers, # and *.";
    } else {
        // Check Username or Email
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$username, $email]);
        if ($stmt->fetch()) {
            $error = "Username or Email already exists.";
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (full_name, username, email, password, role, status) VALUES (?, ?, ?, ?, ?, 'active')");
            if ($stmt->execute([$full_name, $username, $email, $hashed_password, $role])) {
                $success = "Registration successful! <a href='login.php'>Login here</a>";
            } else {
                $error = "Registration failed.";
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
    <title>Sign Up - E-COOP</title>
    <link rel="stylesheet" href="../assets/css/main.css?v=<?php echo time(); ?>">
    <style>
        body {
            background-color: #1b4332;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            padding: 20px 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .register-card {
            background: white;
            padding: 40px;
            border-radius: 12px;
            width: 100%;
            max-width: 450px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.2);
        }
        .register-card h2 {
            margin-bottom: 20px;
            color: #1b4332;
            text-align: center;
        }
        .alert {
            padding: 10px;
            border-radius: 6px;
            margin-bottom: 20px;
            font-size: 0.9rem;
        }
        .alert-error { background-color: #fee2e2; color: #ef4444; }
        .alert-success { background-color: #dcfce7; color: #166534; }
    </style>
</head>
<body>

<div class="register-card">
    <h2 style="font-weight: 800;">E-COOP Sign Up</h2>
    
    <?php if ($error): ?>
        <div class="alert alert-error"><?php echo $error; ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>

    <form method="POST">
        <div class="form-group" style="text-align: left;">
            <label>Full Name</label>
            <input type="text" name="full_name" class="form-control" required>
        </div>
        <div class="form-group" style="text-align: left;">
            <label>Email Address</label>
            <input type="email" name="email" class="form-control" required>
        </div>
        <div class="form-group" style="text-align: left;">
            <label>Username</label>
            <input type="text" name="username" class="form-control" required>
        </div>
        <input type="hidden" name="role" value="supplier">
        <div class="form-group">
            <label>Account Type</label>
            <input type="text" class="form-control" value="Supplier (Pembekal)" disabled style="background-color: #e9ecef;">
        </div>
        <div class="form-group">
            <label>Password (8-20 Chars, Must have A-Z, 0-9 & #/*)</label>
            <input type="password" name="password" class="form-control" minlength="8" maxlength="20" required>
        </div>
        <div class="form-group">
            <label>Confirm Password</label>
            <input type="password" name="confirm_password" class="form-control" minlength="8" maxlength="20" required>
        </div>
        <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 10px;">Register</button>
    </form>
    
    <div style="margin-top: 20px; text-align: center; font-size: 0.9rem;">
        Already have an account? <a href="login.php" style="color: #1b4332; font-weight: bold;">Login here</a>
    </div>
</div>

</body>
</html>
