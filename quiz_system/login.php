<?php
session_start();
require_once 'classes/Auth.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'];
    $password = $_POST['password'];
    
    if (Auth::login($username, $password)) {
        $user = Auth::getCurrentUser();
        header("Location: " . $user->getDashboardUrl());
        exit();
    } else {
        $error = "Invalid username/email or password!";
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
    <title>Login - LNU Quiz System</title>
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
                <h2 class="card-title">Login</h2>
            </div>
            
            <?php if ($error): ?>
                <div class="alert alert-error">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($_GET['registered']) && $_GET['registered'] == 'true'): ?>
                <div class="alert alert-success">
                    Registration successful! Please login with your credentials.
                </div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="form-group">
                    <label class="form-label">Username or Email</label>
                    <input type="text" name="username" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Password</label>
                    <input type="password" name="password" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <button type="submit" class="btn btn-primary btn-block">Login</button>
                </div>
                
                <div style="text-align: center; margin-top: 20px;">
                    <p>Don't have an account? <a href="register.php" style="color: var(--lnu-gold);">Register here</a></p>
                    <p><a href="index.php" style="color: var(--lnu-gold);">← Back to Home</a></p>
                </div>
            </form>
        </div>
    </div>
</body>
</html>