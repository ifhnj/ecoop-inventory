<?php
// includes/header.php
ob_start(); // Start output buffering
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';

// Check login for all pages except login itself
if (!basename($_SERVER['PHP_SELF']) == 'login.php') {
    requireLogin();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E-COOP Inventory</title>
    <!-- Google Fonts: Poppins -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Main CSS (v=<?php echo time(); ?> New Green 0B6623) -->
    <?php
    $base_url = ($_SERVER['HTTP_HOST'] == 'localhost') ? '/ecoop-inventory' : '';
    ?>
    <link rel="stylesheet" href="<?php echo $base_url; ?>/assets/css/main.css?v=<?php echo time(); ?>">
</head>
<?php
$role = $_SESSION['role'] ?? 'guest';
$role_class = 'role-' . $role;

// Dynamic Title
$page_title = 'E-COOP SYSTEM';
if ($role == 'supplier') $page_title = 'SUPPLIER DASHBOARD';
if ($role == 'admin') $page_title = 'ADMIN DASHBOARD';
if ($role == 'staff') $page_title = 'STAFF DASHBOARD';
?>
<body class="<?php echo $role_class; ?>">

<?php if (isLoggedIn()): ?>
    <?php include __DIR__ . '/sidebar.php'; ?>
    
    <div class="main-content">
        <header>
            <div class="header-title">
                <h1><?php echo $page_title; ?></h1>
            </div>
            <div class="user-profile">
                <span>Welcome, <strong><a href="<?php echo $base_url; ?>/profile.php" style="color: inherit; text-decoration: none; border-bottom: 1px dashed #ccc;"><?php echo htmlspecialchars($_SESSION['full_name'] ?? 'User'); ?></a></strong></span>
                <div class="user-avatar">
                    <?php echo strtoupper(substr($_SESSION['username'] ?? 'U', 0, 1)); ?>
                </div>
            </div>
        </header>
        <main style="padding: 20px;">
<?php endif; ?>