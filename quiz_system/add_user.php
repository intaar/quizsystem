<?php
session_start();
require_once 'classes/Auth.php';
require_once 'classes/Database.php';

Auth::requireUserType(['admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = $_POST['full_name'];
    $email = $_POST['email'];
    $username = $_POST['username'];
    $password = $_POST['password'];
    $userType = $_POST['user_type'];
    
    // Admin can create any type of user
    if (Auth::register($username, $password, $email, $fullName, $userType)) {
        header("Location: admin_dashboard.php?success=User created successfully!");
        exit();
    } else {
        header("Location: admin_dashboard.php?error=Username or email already exists!");
        exit();
    }
}
?>