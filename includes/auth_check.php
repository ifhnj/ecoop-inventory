<?php
// includes/auth_check.php

// Ensure session is started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}



/**
 * Restrict access to specific roles.
 * Usage: requireRole(['admin', 'staff']);
 */
function requireRole($allowed_roles = []) {
    // If no roles specified, just being logged in is enough (which is checked above)
    if (empty($allowed_roles)) return;

    $current_role = $_SESSION['role'] ?? '';
    
    // If current role is NOT in the allowed list
    if (!in_array($current_role, $allowed_roles)) {
        // Redirect unauthorized users
        // If supplier tries to access staff pages, send to supplier dashboard
        if ($current_role == 'supplier') {
            header("Location: /ecoop-inventory/supplier/dashboard.php");
        } else {
            // General Fallback
            echo "Access Denied. Role: $current_role";
            exit;
        }
        exit;
    }
}

/**
 * Alias for admin check
 */
function requireAdmin() {
    requireRole(['admin']);
}
?>
