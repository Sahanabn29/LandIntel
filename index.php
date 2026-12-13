<?php
session_start();

if (!isset($_SESSION['role'])) {
    header("Location: login.php");
    exit();
}

switch ($_SESSION['role']) {

    case 'admin':
        header("Location: official_dashboard.php");
        break;

    case 'user':
        header("Location: user_dashboard.php");
        break;

    case 'surveyor':
        header("Location: surveyor_dashboard.php");
        break;

    case 'official':
        header("Location: official_dashboard.php");
        break;

    default:
        header("Location: login.php");
        break;
}

exit();
?>
