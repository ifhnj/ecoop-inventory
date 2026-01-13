<?php
session_start();
echo "Session is working<br>";

if (!isset($_SESSION["user_id"])) {
    echo "Belum login<br>";
} else {
    echo "User ID: " . $_SESSION["user_id"] . "<br>";
    echo "Role: " . $_SESSION["user_role"] . "<br>";
}
?>
