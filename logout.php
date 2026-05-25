<?php
session_start();
// Regenerate ID then destroy to prevent session fixation on logout
session_regenerate_id(true);
session_unset();
session_destroy();
// Clear remember-me cookie if present
if (isset($_COOKIE['user_login'])) {
    setcookie('user_login', '', time() - 3600, '/');
}
header('Location: index.php');
exit;
