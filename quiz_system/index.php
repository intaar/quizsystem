<?php
session_start();
require_once 'classes/Auth.php';

$user = Auth::getCurrentUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LNU Quiz System - Home</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="logo">
                <h1>LNU <span>Quiz System</span></h1>
            </div>
            <div class="user-info">
                <?php if ($user): ?>
                    <span>Welcome, <?php echo htmlspecialchars($user->getFullName()); ?>!</span>
                    <a href="<?php echo $user->getDashboardUrl(); ?>" class="btn btn-primary">Dashboard</a>
                    <a href="logout.php" class="btn btn-secondary">Logout</a>
                <?php else: ?>
                    <a href="login.php" class="btn btn-primary">Login</a>
                    <a href="register.php" class="btn btn-secondary">Register</a>
                <?php endif; ?>
            </div>
        </div>

        <div class="card fade-in">
            <div class="card-header">
                <h2 class="card-title">Welcome to Leyte Normal University Quiz System</h2>
            </div>
            <div class="card-body">
                <p>A comprehensive online quiz platform for students and teachers.</p>
                
                <?php if (!$user): ?>
                    <div style="text-align: center; margin-top: 30px;">
                        <h3 style="color: var(--lnu-gold); margin-bottom: 20px;">Get Started</h3>
                        <div style="display: flex; gap: 20px; justify-content: center; flex-wrap: wrap;">
                            <div style="flex: 1; min-width: 250px;">
                                <div class="stat-card">
                                    <h4>For Students</h4>
                                    <p>Take quizzes, track progress, and improve your knowledge</p>
                                    <a href="register.php?type=student" class="btn btn-primary">Register as Student</a>
                                </div>
                            </div>
                            <div style="flex: 1; min-width: 250px;">
                                <div class="stat-card">
                                    <h4>For Teachers</h4>
                                    <p>Create quizzes, manage questions, and monitor student performance</p>
                                    <a href="register.php?type=teacher" class="btn btn-primary">Register as Teacher</a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="dashboard-stats">
                        <div class="stat-card">
                            <div class="stat-number">
                                <?php 
                                if ($user->getUserType() === 'student') {
                                    echo "📚";
                                } elseif ($user->getUserType() === 'teacher') {
                                    echo "👨‍🏫";
                                } else {
                                    echo "⚙️";
                                }
                                ?>
                            </div>
                            <div class="stat-label"><?php echo ucfirst($user->getUserType()); ?> Account</div>
                        </div>
                        
                        <?php if ($user->getUserType() === 'student'): ?>
                            <?php
                            $db = Database::getInstance()->getConnection();
                            $db = Database::getInstance()->getConnection();
                            $stmt = $db->prepare("SELECT COUNT(*) as total FROM quiz_attempts WHERE student_id = ?");
                            $userId = $user->getId();
                            $stmt->bind_param("i", $userId);
                            $stmt->execute();
                            $result = $stmt->get_result();
                            $attempts = $result->fetch_assoc()['total'];
                            ?>
                            <div class="stat-card">
                                <div class="stat-number"><?php echo $attempts; ?></div>
                                <div class="stat-label">Quizzes Completed</div>
                            </div>
                        <?php elseif ($user->getUserType() === 'teacher'): ?>
                            <?php
                            $db = Database::getInstance()->getConnection();
                            $stmt = $db->prepare("SELECT COUNT(*) as total FROM quizzes WHERE teacher_id = ?");
                            $userId = $user->getId();
                            $stmt->bind_param("i", $userId);
                            $stmt->execute();
                            $result = $stmt->get_result();
                            $quizzes = $result->fetch_assoc()['total'];
                            ?>
                            <div class="stat-card">
                                <div class="stat-number"><?php echo $quizzes; ?></div>
                                <div class="stat-label">Quizzes Created</div>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="card fade-in">
            <h3 style="color: var(--lnu-gold); margin-bottom: 15px;">Features</h3>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px;">
                <div>
                    <h4 style="color: var(--lnu-gold);">📝 Quiz Creation</h4>
                    <p>Teachers can create custom quizzes with multiple question types.</p>
                </div>
                <div>
                    <h4 style="color: var(--lnu-gold);">⏱️ Time Management</h4>
                    <p>Set time limits for quizzes to simulate exam conditions.</p>
                </div>
                <div>
                    <h4 style="color: var(--lnu-gold);">📊 Performance Tracking</h4>
                    <p>Students can track their progress and performance over time.</p>
                </div>
                <div>
                    <h4 style="color: var(--lnu-gold);">🎯 Instant Results</h4>
                    <p>Get immediate feedback and scores after completing quizzes.</p>
                </div>
            </div>
        </div>
    </div>
</body>
</html>