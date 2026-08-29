<?php
require_once 'csrf.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

csrf_verify();

if (isset($_POST['dark_mode'])) {
    $_SESSION['dark_mode'] = ($_POST['dark_mode'] == '1');
}

http_response_code(204); // No content (success)
exit;
