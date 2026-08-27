<?php
session_start();

if (isset($_SESSION["user_id"])) {
    switch ($_SESSION["role"]) {
        case "admin":
            header("Location: admin/dashboard.php");
            break;
        case "doctor":
            header("Location: doctor/dashboard.php");
            break;
        case "student":
            header("Location: student/dashboard.php");
            break;
        default:
            header("Location: auth/login.php");
    }
} else {
    header("Location: auth/login.php");
}
exit();
