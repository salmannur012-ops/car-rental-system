<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';

$auth = new Auth();

// Redirect based on login status
if ($auth->isLoggedIn()) {
    if ($auth->isStaff()) {
        header("Location: admin/dashboard.php");
    } else {
        header("Location: customer/dashboard.php");
    }
    exit;
} else {
    header("Location: home.php");
    exit;
}
?>