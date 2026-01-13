<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ✅ Check if not logged in
if (!isset($_SESSION["user_id"])) {
    header("Location: ../auth/login.php");
    exit;
}

// ✅ Allow only supplier
if ($_SESSION["user_role"] !== "supplier") {
    if ($_SESSION["user_role"] === "admin") {
        header("Location: ../dashboard/admin_dashboard.php");
    } elseif ($_SESSION["user_role"] === "staff") {
        header("Location: ../dashboard/staff_dashboard.php");
    } else {
        // Invalid role, logout
        header("Location: ../auth/logout.php");
    }
    exit;
}
