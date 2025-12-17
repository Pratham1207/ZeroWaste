<?php
session_start();
session_unset();
session_destroy();

// Start a new session to set the logout message
session_start();
$_SESSION['logout_message'] = 'logout_success';

header("Location: ../index.php");
exit();
?>