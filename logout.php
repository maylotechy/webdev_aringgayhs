<?php
// 1. Start the session
// This is necessary to access and modify the existing session.
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// 2. Unset all session variables
// This clears all data like 'user_id', 'role', 'name', etc.
$_SESSION = array();

// 3. Destroy the session
// This removes the session from the server.
session_destroy();

// 4. Redirect to the login page
// The user is now logged out and sent back to the login screen.
header("Location: /enrollment_system/login.php");
exit;
?>
