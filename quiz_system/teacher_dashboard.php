<?php
session_start();
require_once 'classes/Auth.php';
require_once 'classes/Teacher.php';
require_once 'classes/Database.php';

Auth::requireUserType(['teacher', 'admin']);
$user = Auth::getCurrentUser();
$db = Database::getInstance()->getConnection();

// Handle quiz creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_quiz'])) {
    $title = $_POST['title'];
    $description = $_POST['description'];
    $timeLimit = $_POST['time_limit'];
    
    $stmt = $db->prepare("INSERT INTO quizzes (teacher_id, title, description, time_limit) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("issi", $user->getId(), $title, $description, $timeLimit);
    if ($stmt->execute()) {
        $success = "Quiz created! <a href='edit_quiz.php?quiz_id=" . $db->insert_id . "'>Add questions</a>";
    } else {
        $error = "Failed to create quiz";
    }
}

// Handle publish/unpublish
if (isset($_GET['publish']) || isset($_GET['unpublish'])) {
    $quizId = $_GET['publish'] ?? $_GET['unpublish'];
    $status = isset($_GET['publish']) ? 1 : 0;
    $db->query("UPDATE quizzes SET is_published = $status WHERE id = $quizId AND teacher_id = " . $user->getId());
    $success = $status ? "Quiz published!" : "Quiz unpublished!";
}

// Get teacher's quizzes
$quizzes = $db->query("SELECT q.*, 
                      (SELECT COUNT(*) FROM quiz_attempts WHERE quiz_id = q.id) as attempts
                      FROM quizzes q WHERE teacher_id = " . $user->getId() . " ORDER BY created_at DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher Dashboard</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Teacher Dashboard</h1>
            <div>
                <span>Welcome, <?php echo htmlspecialchars($user->getFullName()); ?></span>
                <a href="index.php" class="btn btn-secondary">Home</a>
                <a href="logout.php" class="btn btn-secondary">Logout</a>
            </div>
        </div>

        <?php if (isset($success)): ?>
            <div class="alert alert-success">
                <?php echo $success; ?>
            </div>
        <?php endif; ?>

        <?php if (isset($error)): ?>
            <div class="alert alert-error">
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <!-- Quick Stats -->
        <?php 
        $stats = [
            'quizzes' => $quizzes->num_rows,
            'published' => $db->query("SELECT COUNT(*) FROM quizzes WHERE teacher_id = " . $user->getId() . " AND is_published = 1")->fetch_row()[0],
            'attempts' => $db->query("SELECT COUNT(*) FROM quiz_attempts WHERE quiz_id IN (SELECT id FROM quizzes WHERE teacher_id = " . $user->getId() . ")")->fetch_row()[0],
            'avg_score' => $db->query("SELECT AVG(score) FROM quiz_attempts WHERE quiz_id IN (SELECT id FROM quizzes WHERE teacher_id = " . $user->getId() . ")")->fetch_row()[0]
        ];
        ?>
        <div class="dashboard-stats">
            <?php foreach(['quizzes' => 'Quizzes', 'published' => 'Published', 'attempts' => 'Attempts', 'avg_score' => 'Avg Score'] as $key => $label): ?>
                <div class="stat-card">
                    <div class="stat-number">
                        <?php echo $key === 'avg_score' ? number_format($stats[$key], 1) . '%' : $stats[$key]; ?>
                    </div>
                    <div class="stat-label"><?php echo $label; ?></div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="tab-container">
            <div class="tabs">
                <div class="tab active" onclick="switchTab('quizzes')">My Quizzes</div>
                <div class="tab" onclick="switchTab('create')">Create Quiz</div>
                <div class="tab" onclick="switchTab('results')">Results</div>
            </div>

            <!-- Quizzes Tab -->
            <div id="quizzes" class="tab-content active">
                <table class="table">
                    <thead><tr><th>Title</th><th>Status</th><th>Attempts</th><th>Actions</th></tr></thead>
                    <tbody>
                        <?php while ($quiz = $quizzes->fetch_assoc()): ?>
                        <tr>
                            <td>
                                <strong><?php echo htmlspecialchars($quiz['title']); ?></strong><br>
                                <small><?php echo substr($quiz['description'], 0, 50); ?>...</small>
                            </td>
                            <td><?php echo $quiz['is_published'] ? 'Published' : 'Draft'; ?></td>
                            <td><?php echo $quiz['attempts']; ?></td>
                            <td>
                                <a href="edit_quiz.php?quiz_id=<?php echo $quiz['id']; ?>" class="btn btn-sm btn-secondary">Edit</a>
                                <a href="view_results.php?quiz_id=<?php echo $quiz['id']; ?>" class="btn btn-sm btn-secondary">Results</a>
                                <?php if ($quiz['is_published']): ?>
                                    <a href="?unpublish=<?php echo $quiz['id']; ?>" class="btn btn-sm btn-primary">Unpublish</a>
                                <?php else: ?>
                                    <a href="?publish=<?php echo $quiz['id']; ?>" class="btn btn-sm btn-primary">Publish</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>

            <!-- Create Quiz Tab -->
            <div id="create" class="tab-content">
                <form method="POST" action="">
                    <div class="form-group">
                        <label class="form-label">Quiz Title</label>
                        <input type="text" name="title" class="form-control" required placeholder="Enter quiz title">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="3" required></textarea>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Time Limit (minutes)</label>
                        <input type="number" name="time_limit" class="form-control" value="30" min="1" max="180" required>
                    </div>

                    <button type="submit" name="create_quiz" class="btn btn-primary btn-block">
                        Create Quiz
                    </button>
                </form>
            </div>

            <!-- Results Tab -->
            <div id="results" class="tab-content">
                <?php 
                $results = $db->query("SELECT qa.*, q.title, u.full_name FROM quiz_attempts qa 
                                      JOIN quizzes q ON qa.quiz_id = q.id 
                                      JOIN users u ON qa.student_id = u.id 
                                      WHERE q.teacher_id = " . $user->getId() . " 
                                      ORDER BY qa.completed_at DESC LIMIT 30");
                ?>
                
                <?php if ($results->num_rows > 0): ?>
                    <table class="table">
                        <thead><tr><th>Student</th><th>Quiz</th><th>Score</th><th>Date</th><th>Action</th></tr></thead>
                        <tbody>
                            <?php while ($row = $results->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['full_name']); ?></td>
                                <td><?php echo htmlspecialchars($row['title']); ?></td>
                                <td><?php echo number_format($row['score'], 1); ?>%</td>
                                <td><?php echo date('M d', strtotime($row['completed_at'])); ?></td>
                                <td><a href="quiz_result.php?attempt_id=<?php echo $row['id']; ?>" class="btn btn-sm btn-secondary">View</a></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p style="text-align:center; padding:30px;">No student attempts yet.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        function switchTab(tab) {
            document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
            document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
            event.target.classList.add('active');
            document.getElementById(tab).classList.add('active');
        }
    </script>
</body>
</html>