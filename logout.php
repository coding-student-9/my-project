<?php
// logout.php
require_once __DIR__ . '/includes/functions.php';

// Unset all session variables
$_SESSION = [];

// Delete session cookie if active
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Destroy session
session_destroy();

// Start a new session just to show a flash message
session_start();
setFlashMessage('info', 'You have been logged out successfully.');

header("Location: login.php");
exit();
?>
