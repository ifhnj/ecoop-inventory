<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ✅ Check if not logged in
if (!isset($_SESSION["user_id"])) {
    header("Location: ../auth/login.php");
    exit;
}

// ✅ Check role — only allow admin
if ($_SESSION["user_role"] !== "admin") {
    // Redirect staff or supplier to their dashboards
    if ($_SESSION["user_role"] === "staff") {
        header("Location: ../dashboard/staff_dashboard.php");
    } elseif ($_SESSION["user_role"] === "supplier") {
        header("Location: ../dashboard/supplier_dashboard.php");
    } else {
        // Invalid role, force logout
        header("Location: ../auth/logout.php");
    }
    exit;
}
