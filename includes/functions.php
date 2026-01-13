<?php
// includes/functions.php

function redirect($url) {
    header("Location: $url");
    exit();
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        $base = ($_SERVER['HTTP_HOST'] == 'localhost') ? '/ecoop-inventory' : '';
        redirect($base . '/auth/login.php');
    }
}



function formatPrice($amount) {
    return 'RM ' . number_format($amount, 2);
}

function sanitize($data) {
    return htmlspecialchars(strip_tags($data));
}
?>
