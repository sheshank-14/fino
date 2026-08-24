<?php
// Include config – it handles session_start() conditionally
require_once 'config.php';
require_once 'auth.php';

// Only log if user is logged in
if (isset($_SESSION['user_id'])) {
    logActivity($_SESSION['user_id'], 'Logout', 'User logged out');
}

// Destroy session and clear session data
$_SESSION = array();
session_destroy();

// Redirect to login page
header('Location: index.php');
exit;
?>