<?php
session_start();
require_once 'classes/Auth.php';

$error = '';
$success = '';
$userType = isset($_GET['type']) ? $_GET['type'] : 'student';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'];
    $password = $_POST['password'];
    $confirmPassword = $_POST['confirm_password'];
    $email = $_POST['email'];
    $fullName = $_POST['full_name'];
    $userType = $_POST['user_type'];
    
    // Validation
    if ($password !== $confirmPassword) {
        $error = "Passwords do not match!";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters long!";
    } else {
        if (Auth::register($username, $password, $email, $fullName, $userType)) {
            header("Location: login.php?registered=true");
            exit();
        } else {
            $error = "Username or email already exists!";
        }
    }
}

// Redirect if already logged in
if (Auth::isLoggedIn()) {
    $user = Auth::getCurrentUser();
    header("Location: " . $user->getDashboardUrl());
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - LNU Quiz System</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="container auth-container">
        <div class="header" style="text-align: center;">
            <div class="logo">
                <h1>LNU <span>Quiz System</span></h1>
            </div>
        </div>

        <div class="card fade-in">
            <div class="card-header">
                <h2 class="card-title">Create Account</h2>
            </div>
            
            <?php if ($error): ?>
                <div class="alert alert-error">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="form-group">
                    <label class="form-label">Full Name</label>
                    <input type="text" name="full_name" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Username</label>
                    <input type="text" name="username" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Password</label>
                    <input type="password" name="password" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Confirm Password</label>
                    <input type="password" name="confirm_password" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Account Type</label>
                    <select name="user_type" class="form-control" required>
                        <option value="student" <?php echo $userType == 'student' ? 'selected' : ''; ?>>Student</option>
                        <option value="teacher" <?php echo $userType == 'teacher' ? 'selected' : ''; ?>>Teacher</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <button type="submit" class="btn btn-primary btn-block">Register</button>
                </div>
                
                <div style="text-align: center; margin-top: 20px;">
                    <p>Already have an account? <a href="login.php" style="color: var(--lnu-gold);">Login here</a></p>
                    <p><a href="index.php" style="color: var(--lnu-gold);">← Back to Home</a></p>
                </div>
            </form>
        </div>
    </div>
</body>
</html>