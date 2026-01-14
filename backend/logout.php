<?php
include "config.php";

if (isset($_SESSION['user_id']) && isset($_SESSION['username'])) {
    log_activity($_SESSION['user_id'], $_SESSION['username'], 'Logout', null, null);
}

// Destroy session
session_unset();
session_destroy();

// Redirect to login
header("Location: ../frontend/login.html");
exit();
?>