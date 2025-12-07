<?php
session_start();
require_once 'classes/Auth.php';
require_once 'classes/Database.php';

Auth::requireUserType(['student']);
$user = Auth::getCurrentUser();
$db = Database::getInstance()->getConnection();

// Get available quizzes
$availableQuizzes = $user->getAvailableQuizzes();
// Get quiz attempts
$quizAttempts = $user->getQuizAttempts();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard - LNU Quiz System</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="logo">
                <h1>LNU <span>Student Dashboard</span></h1>
            </div>
            <div class="user-info">
                <span>Welcome, <?php echo htmlspecialchars($user->getFullName()); ?>!</span>
                <a href="index.php" class="btn btn-primary">Home</a>
                <a href="logout.php" class="btn btn-secondary">Logout</a>
            </div>
        </div>

        <div class="dashboard-stats fade-in">
            <?php
            // Calculate average score
            $stmt = $db->prepare("SELECT AVG(score) as avg_score, COUNT(*) as total FROM quiz_attempts WHERE student_id = ?");
            $studentId = $user->getId();
            $stmt->bind_param("i", $studentId);
            $stmt->execute();
            $result = $stmt->get_result();
            $stats = $result->fetch_assoc();
            ?>
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['total'] ?? 0; ?></div>
                <div class="stat-label">Quizzes Taken</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo number_format($stats['avg_score'] ?? 0, 1); ?>%</div>
                <div class="stat-label">Average Score</div>
            </div>
            <div class="stat-card">
                <div class="stat-number">
                    <?php echo $availableQuizzes->num_rows; ?>
                </div>
                <div class="stat-label">Available Quizzes</div>
            </div>
        </div>

        <!-- Available Quizzes -->
        <div class="card fade-in">
            <div class="card-header">
                <h2 class="card-title">Available Quizzes</h2>
            </div>
            <div class="card-body">
                <?php if ($availableQuizzes->num_rows > 0): ?>
                    <div class="quiz-grid">
                        <?php while ($quiz = $availableQuizzes->fetch_assoc()): ?>
                            <div class="quiz-card">
                                <h3 class="quiz-card-title"><?php echo htmlspecialchars($quiz['title']); ?></h3>
                                <p><?php echo htmlspecialchars($quiz['description']); ?></p>
                                <div class="quiz-card-meta">
                                    <span>⏱️ <?php echo $quiz['time_limit']; ?> mins</span>
                                    <span>❓ <?php echo $quiz['total_questions']; ?> questions</span>
                                </div>
                                <a href="take_quiz.php?quiz_id=<?php echo $quiz['id']; ?>" 
                                   class="btn btn-primary" style="margin-top: 15px;">
                                    Start Quiz
                                </a>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <p style="text-align: center; color: var(--lnu-gold); padding: 20px;">
                        No quizzes available at the moment. Please check back later.
                    </p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Quiz History -->
        <div class="card fade-in">
            <div class="card-header">
                <h2 class="card-title">Quiz History</h2>
            </div>
            <div class="card-body">
                <?php if ($quizAttempts->num_rows > 0): ?>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Quiz Title</th>
                                <th>Score</th>
                                <th>Time Taken</th>
                                <th>Completed At</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                          <!-- In the available quizzes card -->
<?php if ($availableQuizzes->num_rows > 0): ?>
    <div class="quiz-grid">
        <?php while ($quiz = $availableQuizzes->fetch_assoc()): ?>
            <div class="quiz-card">
                <h3 class="quiz-card-title"><?php echo htmlspecialchars($quiz['title']); ?></h3>
                <p><?php echo htmlspecialchars($quiz['description']); ?></p>
                <div class="quiz-card-meta">
                    <span>⏱️ <?php echo $quiz['time_limit']; ?> mins</span>
                    <span>❓ <?php echo $quiz['total_questions']; ?> questions</span>
                </div>
                <!-- Add Start Quiz Button -->
                <a href="take_quiz.php?quiz_id=<?php echo $quiz['id']; ?>" 
                   class="btn btn-primary" 
                   style="margin-top: 15px; width: 100%;"
                   onclick="return confirm('Ready to start the quiz? You will have <?php echo $quiz['time_limit']; ?> minutes to complete it.')">
                    🚀 Start Quiz
                </a>
            </div>
        <?php endwhile; ?>
    </div>
<?php else: ?>
    <p style="text-align: center; color: var(--lnu-gold); padding: 20px;">
        No quizzes available at the moment. Please check back later.
    </p>
<?php endif; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p style="text-align: center; color: var(--lnu-gold); padding: 20px;">
                        You haven't taken any quizzes yet.
                    </p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>