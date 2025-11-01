<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// If the session variable is not set, default to false (light mode)
$dark_mode = isset($_SESSION['dark_mode']) ? $_SESSION['dark_mode'] : false;
?>
