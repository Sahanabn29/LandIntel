
<?php
session_start();

// Check login session
if (!isset($_SESSION['role'])) {
    header("Location: /login.php");
    exit();
}

// Get user role
$role = strtolower(trim((string) $_SESSION['role']));

// Redirect to the correct dashboard
switch ($role) {

    case 'user':
        header("Location: /user_dashboard.php");
        exit();

    case 'surveyor':
        header("Location: /surveyor_dashboard.php");
        exit();

    case 'official':
        header("Location: /official_dashboard.php");
        exit();

    case 'admin':
        header("Location: /admin_dashboard.php");
        exit();

    default:
        session_unset();
        session_destroy();
        header("Location: /login.php");
        exit();
}
