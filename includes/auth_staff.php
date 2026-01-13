<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ✅ Check if not logged in
if (!isset($_SESSION["user_id"])) {
    header("Location: ../auth/login.php");
    exit;
}

// ✅ Allow only staff
if ($_SESSION["user_role"] !== "staff") {
    if ($_SESSION["user_role"] === "admin") {
        header("Location: ../dashboard/admin_dashboard.php");
    } elseif ($_SESSION["user_role"] === "supplier") {
        header("Location: ../dashboard/supplier_dashboard.php");
    } else {
        header("Location: ../auth/logout.php");
    }
    exit;
}
