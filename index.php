<?php
session_start();

if (!isset($_SESSION['role'])) {
    header('Location: ../auth/login.php');
    exit;
}

$role = strtolower((string) ($_SESSION['role'] ?? ''));

switch ($role) {
    case 'user':
        header('Location: user_dashboard.php');
        exit;
    case 'surveyor':
        header('Location: surveyor_dashboard.php');
        exit;
    case 'official':
        header('Location: official_dashboard.php');
        exit;
    case 'admin':
        header('Location: admin_dashboard.php');
        exit;
    default:
        header('Location: ../auth/login.php');
        exit;
}


