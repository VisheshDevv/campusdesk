<?php
/**
 * Auth guard — include at the top of every protected page.
 * Replaces the broken strlen() check used everywhere.
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['sturecmsaid'])) {
    header('Location: index.php');
    exit;
}
