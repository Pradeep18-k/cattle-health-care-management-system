<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/includes/routes.php';

session_unset();
session_destroy();
header('Location: ' . route_url());
exit;
?>
