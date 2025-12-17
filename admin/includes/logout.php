<?php
session_start();

// Only unset admin-specific session variables
unset($_SESSION['admin_user_id']);
unset($_SESSION['admin_user_email']);
unset($_SESSION['admin_user_name']);
unset($_SESSION['admin_role']);
unset($_SESSION['admin_logged_in']);

// If no other session data exists, destroy the session
if (empty($_SESSION)) {
    session_unset();
    session_destroy();
}

header("Location: ../login.php");
exit();
?>