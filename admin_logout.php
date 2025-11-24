<?php
require_once 'config.php';

if (isAdminLoggedIn()) {
    logActivity("Admin logout: " . $_SESSION['admin_username']);
    adminLogout();
}

header('Location: admin_login.php');
exit;