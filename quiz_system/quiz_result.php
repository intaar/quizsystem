<?php
session_start();
require_once 'classes/Auth.php';
require_once 'classes/Database.php';

Auth::requireLogin();
$user = Auth::getCurrentUser();
$db = Database::getInstance()->getConnection();

// Get attempt ID
$attemptId = $_GET['attempt_id'] ?? 0;

// Get attempt details
$stmt = $db->prepare("SELECT qa.*, q.title as quiz_title, q.description as quiz_description, 
                      u.full_name as student_name 
                      FROM quiz_attempts qa 
                      JOIN quizzes q ON qa.quiz_id = q.id 
                      JOIN users u ON qa.student_id = u.id 
                      WHERE qa.id = ?");
$stmt->bind_param("i", $attemptId);
$stmt->execute();
$attempt = $stmt->get_result()->fetch_assoc();

// Check permissions
if (!$attempt) {
    header("Location: " . $user->getDashboardUrl() . "?error=Result not found");
    exit();
}

if ($user->getUserType() === 'student' && $attempt['student_id'] != $user->getId()) {
    header("Location: student_dashboard.php?error=Access denied");
    exit();
}

// Get answers with question details
$stmt = $db->prepare("SELECT a.*, q.question_text, q.question_type, q.points, 
                      o.option_text as selected_option_text,
                      co.option_text as correct_option_text
                      FROM answers a 
                      JOIN questions q ON a.question_id = q.id 
                      LEFT JOIN options o ON a.selected_option_id = o.id 
                      LEFT JOIN options co ON q.id = co.question_id AND co.is_correct = 1
                      WHERE a.attempt_id = ?
                      ORDER BY a.id");
$stmt->bind_param("i", $attemptId);
$stmt->execute();
$answers = $stmt->get_result();

// Calculate stats
$totalPoints = 0;
$earnedPoints = 0;
$correctAnswers = 0;
$totalQuestions = $answers->num_rows;

while ($answer = $answers->fetch_assoc()) {
    $totalPoints += $answer['points'];
    $earnedPoints += $answer['points_earned'];
    if ($answer['is_correct']) {
        $correctAnswers++;
    }
}
$answers->data_seek(0); // Reset pointer

// Determine grade and color
$percentage = $attempt['score'];
$grade = '';
$gradeColor = '';

if ($percentage >= 90) {
    $grade = 'A+';
    $gradeColor = '#28a745';
} elseif ($percentage >= 80) {
    $grade = 'A';
    $gradeColor = '#28a745';
} elseif ($percentage >= 70) {
    $grade = 'B';
    $gradeColor = '#17a2b8';
} elseif ($percentage >= 60) {
    $grade = 'C';
    $gradeColor = '#ffc107';
} elseif ($percentage >= 50) {
    $grade = 'D';
    $gradeColor = '#fd7e14';
} else {
    $grade = 'F';
    $gradeColor = '#dc3545';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quiz Results - <?php echo htmlspecialchars($attempt['quiz_title']); ?> | LNU Quiz System</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="logo">
                <h1>Quiz Results</h1>
            </div>
            <div class="user-info">
                <a href="<?php echo $user->getDashboardUrl(); ?>" class="btn btn-primary">← Dashboard</a>
                <a href="index.php" class="btn btn-secondary">Home</a>
            </div>
        </div>
        
        <div class="print-btn">
            <button onclick="window.print()" class="btn btn-primary">🖨️ Print Results</button>
        </div>
        
        <div class="result-header fade-in">
            <h1 style="color: var(--lnu-gold); margin-bottom: 10px;">
                <?php echo htmlspecialchars($attempt['quiz_title']); ?>
            </h1>
            <p style="color: #aaa; max-width: 800px; margin: 0 auto 30px;">
                <?php echo htmlspecialchars($attempt['quiz_description']); ?>
            </p>
            
            <div class="grade-circle" style="background: <?php echo $gradeColor; ?>; color: white;">
                <div class="grade-score"><?php echo number_format($percentage, 1); ?>%</div>
                <div class="grade-letter"><?php echo $grade; ?></div>
            </div>
            
            <div style="color: white; margin-top: 20px;">
                <strong>Student:</strong> <?php echo htmlspecialchars($attempt['student_name']); ?> |
                <strong>Completed:</strong> <?php echo date('F j, Y g:i A', strtotime($attempt['completed_at'])); ?> |
                <strong>Time Taken:</strong> <?php echo floor($attempt['time_taken'] / 60); ?>m <?php echo $attempt['time_taken'] % 60; ?>s
            </div>
        </div>
        
        <div class="stats-grid fade-in">
            <div class="stat-card">
                <div class="stat-value"><?php echo $correctAnswers; ?>/<?php echo $totalQuestions; ?></div>
                <div class="stat-label">Correct Answers</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?php echo $earnedPoints; ?>/<?php echo $totalPoints; ?></div>
                <div class="stat-label">Points Earned</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?php echo number_format($percentage, 1); ?>%</div>
                <div class="stat-label">Overall Score</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?php echo $grade; ?></div>
                <div class="stat-label">Grade</div>
            </div>
        </div>
        
        <div class="performance-chart fade-in" id="performance-chart">
            <!-- Chart will be generated by JavaScript -->
        </div>
        
        <?php if ($percentage >= 70): ?>
            <div class="feedback-section fade-in">
                <div class="feedback-title">🎉 Excellent Work!</div>
                <p>You've passed this quiz with flying colors! Keep up the good work and continue practicing to maintain your high performance.</p>
            </div>
        <?php elseif ($percentage >= 50): ?>
            <div class="feedback-section fade-in">
                <div class="feedback-title">📚 Good Effort!</div>
                <p>You're on the right track! Review the questions you missed and try to understand the concepts better for next time.</p>
            </div>
        <?php else: ?>
            <div class="feedback-section fade-in">
                <div class="feedback-title">💪 Room for Improvement</div>
                <p>Don't be discouraged! Use this as a learning opportunity. Review the material and try again. You can do better next time!</p>
            </div>
        <?php endif; ?>
        
        <div class="answer-review fade-in">
            <h2 style="color: var(--lnu-gold); margin-bottom: 30px; text-align: center;">
                Question Review
            </h2>
            
            <?php $questionNum = 1; while ($answer = $answers->fetch_assoc()): 
                $isCorrect = $answer['is_correct'];
                $questionType = $answer['question_type'];
                $answerClass = $isCorrect ? 'correct' : ($questionType === 'short_answer' && !$isCorrect ? 'pending' : 'incorrect');
            ?>
                <div class="answer-item <?php echo $answerClass; ?>">
                    <div class="question-header">
                        <h3 style="margin: 0; color: var(--lnu-blue);">
                            Question <?php echo $questionNum; ?>
                        </h3>
                        <div>
                            <span class="points-badge <?php echo $isCorrect ? 'points-earned' : 'points-lost'; ?>">
                                <?php echo $answer['points_earned']; ?>/<?php echo $answer['points']; ?> points
                            </span>
                        </div>
                    </div>
                    
                    <div class="question-text">
                        <?php echo htmlspecialchars($answer['question_text']); ?>
                    </div>
                    
                    <div class="answer-details">
                        <div class="answer-row">
                            <div class="answer-label">Your Answer:</div>
                            <div class="answer-value <?php echo $isCorrect ? 'correct' : 'incorrect'; ?>">
                                <?php if ($questionType === 'multiple_choice'): ?>
                                    <?php echo htmlspecialchars($answer['selected_option_text'] ?? 'Not answered'); ?>
                                <?php elseif ($questionType === 'true_false'): ?>
                                    <?php echo ucfirst(htmlspecialchars($answer['answer_text'] ?? 'Not answered')); ?>
                                <?php elseif ($questionType === 'short_answer'): ?>
                                    <?php echo nl2br(htmlspecialchars($answer['answer_text'] ?? 'Not answered')); ?>
                                    <?php if (!$isCorrect): ?>
                                        <div style="margin-top: 10px; font-style: italic; color: #666;">
                                            (Pending teacher review)
                                        </div>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <?php if (!$isCorrect && $questionType !== 'short_answer' && isset($answer['correct_option_text'])): ?>
                            <div class="answer-row">
                                <div class="answer-label">Correct Answer:</div>
                                <div class="answer-value correct">
                                    <?php echo htmlspecialchars($answer['correct_option_text']); ?>
                                </div>
                            </div>
                        <?php endif; ?>
                        
                        <div class="answer-row">
                            <div class="answer-label">Question Type:</div>
                            <div class="answer-value">
                                <?php 
                                switch($questionType) {
                                    case 'multiple_choice': echo 'Multiple Choice'; break;
                                    case 'true_false': echo 'True/False'; break;
                                    case 'short_answer': echo 'Short Answer'; break;
                                }
                                ?>
                            </div>
                        </div>
                        
                        <div class="answer-row">
                            <div class="answer-label">Status:</div>
                            <div class="answer-value">
                                <?php if ($isCorrect): ?>
                                    <span style="color: #28a745; font-weight: bold;">✓ Correct</span>
                                <?php elseif ($questionType === 'short_answer' && !$isCorrect): ?>
                                    <span style="color: #ffc107; font-weight: bold;">⏳ Pending Review</span>
                                <?php else: ?>
                                    <span style="color: #dc3545; font-weight: bold;">✗ Incorrect</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php $questionNum++; endwhile; ?>
        </div>
        
        <div class="share-results fade-in">
            <h3 style="color: var(--lnu-gold); margin-bottom: 15px;">Share Your Results</h3>
            <div class="share-buttons">
                <button onclick="shareResults()" class="btn btn-primary">📤 Share Score</button>
                <button onclick="downloadResults()" class="btn btn-secondary">📥 Download PDF</button>
                <a href="student_dashboard.php" class="btn btn-success">🏠 Back to Dashboard</a>
            </div>
        </div>
    </div>
    
    <script>
        // Create performance chart
        document.addEventListener('DOMContentLoaded', function() {
            createPerformanceChart();
            
            // Add animation to grade circle
            const gradeCircle = document.querySelector('.grade-circle');
            gradeCircle.style.transform = 'scale(0)';
            setTimeout(() => {
                gradeCircle.style.transition = 'transform 0.8s ease-out';
                gradeCircle.style.transform = 'scale(1)';
            }, 300);
        });
        
        function createPerformanceChart() {
            const chart = document.getElementById('performance-chart');
            const percentage = <?php echo $percentage; ?>;
            
            // Clear any existing content
            chart.innerHTML = '';
            
            // Create bars
            for (let i = 0; i <= 100; i += 20) {
                const barHeight = (i / 100) * 160; // Max height 160px
                const bar = document.createElement('div');
                bar.className = 'chart-bar';
                bar.style.left = `${(i / 100) * (chart.offsetWidth - 40)}px`;
                bar.style.height = '0px'; // Start at 0
                
                const label = document.createElement('div');
                label.className = 'chart-label';
                label.textContent = `${i}%`;
                label.style.left = bar.style.left;
                
                chart.appendChild(bar);
                chart.appendChild(label);
                
                // Animate bar growth
                setTimeout(() => {
                    bar.style.height = `${barHeight}px`;
                    bar.style.transition = 'height 1s ease';
                }, i * 20);
            }
            
            // Add current score marker
            const marker = document.createElement('div');
            marker.style.position = 'absolute';
            marker.style.left = `${(percentage / 100) * (chart.offsetWidth - 40)}px`;
            marker.style.bottom = '20px';
            marker.style.width = '10px';
            marker.style.height = '180px';
            marker.style.background = '#dc3545';
            marker.style.borderRadius = '5px';
            chart.appendChild(marker);
            
            // Add score label
            const scoreLabel = document.createElement('div');
            scoreLabel.style.position = 'absolute';
            scoreLabel.style.left = `${(percentage / 100) * (chart.offsetWidth - 40) - 30}px`;
            scoreLabel.style.bottom = '200px';
            scoreLabel.style.background = '#dc3545';
            scoreLabel.style.color = 'white';
            scoreLabel.style.padding = '5px 10px';
            scoreLabel.style.borderRadius = '5px';
            scoreLabel.style.fontWeight = 'bold';
            scoreLabel.textContent = `${percentage.toFixed(1)}%`;
            chart.appendChild(scoreLabel);
        }
        
        function shareResults() {
            const score = <?php echo $percentage; ?>;
            const quizTitle = "<?php echo addslashes($attempt['quiz_title']); ?>";
            const grade = "<?php echo $grade; ?>";
            
            const text = `I scored ${score.toFixed(1)}% (${grade}) on "${quizTitle}" in the LNU Quiz System!`;
            
            if (navigator.share) {
                navigator.share({
                    title: 'My Quiz Results',
                    text: text,
                    url: window.location.href
                });
            } else {
                // Fallback: Copy to clipboard
                navigator.clipboard.writeText(text).then(() => {
                    alert('Results copied to clipboard!');
                });
            }
        }
        
        function downloadResults() {
            // Create a printable version
            const printWindow = window.open('', '_blank');
            printWindow.document.write(`
                <html>
                <head>
                    <title>Quiz Results - <?php echo htmlspecialchars($attempt['quiz_title']); ?></title>
                    <style>
                        body { font-family: Arial, sans-serif; padding: 20px; }
                        .header { text-align: center; margin-bottom: 30px; }
                        .grade { font-size: 48px; font-weight: bold; color: ${<?php echo json_encode($gradeColor); ?>}; }
                        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
                        th, td { border: 1px solid #ddd; padding: 10px; text-align: left; }
                        th { background: #f8f9fa; }
                        .correct { background: #d4edda; }
                        .incorrect { background: #f8d7da; }
                    </style>
                </head>
                <body>
                    <div class="header">
                        <h1><?php echo htmlspecialchars($attempt['quiz_title']); ?></h1>
                        <h2>Quiz Results</h2>
                        <div class="grade"><?php echo number_format($percentage, 1); ?>% (<?php echo $grade; ?>)</div>
                        <p>Student: <?php echo htmlspecialchars($attempt['student_name']); ?></p>
                        <p>Date: <?php echo date('F j, Y g:i A', strtotime($attempt['completed_at'])); ?></p>
                    </div>
                    
                    <h3>Summary</h3>
                    <ul>
                        <li>Score: <?php echo number_format($percentage, 1); ?>%</li>
                        <li>Grade: <?php echo $grade; ?></li>
                        <li>Correct Answers: <?php echo $correctAnswers; ?>/<?php echo $totalQuestions; ?></li>
                        <li>Points: <?php echo $earnedPoints; ?>/<?php echo $totalPoints; ?></li>
                        <li>Time Taken: <?php echo floor($attempt['time_taken'] / 60); ?>m <?php echo $attempt['time_taken'] % 60; ?>s</li>
                    </ul>
                    
                    <h3>Question Review</h3>
                    <table>
                        <thead>
                            <tr>
                                <th>Question</th>
                                <th>Your Answer</th>
                                <th>Status</th>
                                <th>Points</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $answers->data_seek(0);
                            $qNum = 1;
                            while ($answer = $answers->fetch_assoc()): 
                                $isCorrect = $answer['is_correct'];
                            ?>
                            <tr class="<?php echo $isCorrect ? 'correct' : 'incorrect'; ?>">
                                <td><?php echo $qNum; ?>. <?php echo htmlspecialchars(substr($answer['question_text'], 0, 50)); ?>...</td>
                                <td>
                                    <?php 
                                    if ($answer['question_type'] === 'multiple_choice') {
                                        echo htmlspecialchars($answer['selected_option_text'] ?? 'Not answered');
                                    } elseif ($answer['question_type'] === 'true_false') {
                                        echo ucfirst(htmlspecialchars($answer['answer_text'] ?? 'Not answered'));
                                    } else {
                                        echo htmlspecialchars(substr($answer['answer_text'] ?? 'Not answered', 0, 30)) . '...';
                                    }
                                    ?>
                                </td>
                                <td><?php echo $isCorrect ? 'Correct' : 'Incorrect'; ?></td>
                                <td><?php echo $answer['points_earned']; ?>/<?php echo $answer['points']; ?></td>
                            </tr>
                            <?php $qNum++; endwhile; ?>
                        </tbody>
                    </table>
                    
                    <div style="margin-top: 40px; text-align: center; font-style: italic;">
                        Generated by LNU Quiz System on <?php echo date('F j, Y'); ?>
                    </div>
                </body>
                </html>
            `);
            
            printWindow.document.close();
            printWindow.focus();
            printWindow.print();
        }
        
        // Add animation to stat cards
        document.querySelectorAll('.stat-card').forEach((card, index) => {
            card.style.opacity = '0';
            card.style.transform = 'translateY(20px)';
            
            setTimeout(() => {
                card.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
                card.style.opacity = '1';
                card.style.transform = 'translateY(0)';
            }, index * 200);
        });
        
        // Add animation to answer items
        document.querySelectorAll('.answer-item').forEach((item, index) => {
            item.style.opacity = '0';
            item.style.transform = 'translateX(-20px)';
            
            setTimeout(() => {
                item.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
                item.style.opacity = '1';
                item.style.transform = 'translateX(0)';
            }, index * 100);
        });
    </script>
</body>
</html>