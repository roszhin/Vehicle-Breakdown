<?php
session_start();
require_once '../config/database.php';
require_once '../config/constants.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== USER_TYPE_ADMIN) {
    header('Location: ../auth/login.php');
    exit();
}

// Redirect to dashboard
header('Location: dashboard.php');
exit();
?>