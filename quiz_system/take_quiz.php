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
$stmt = $db->prepare("SELECT qa.*, q.title as quiz_title, u.full_name as student_name 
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

// Get answers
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
    if ($answer['is_correct']) $correctAnswers++;
}
$answers->data_seek(0);

// Determine grade and color
$percentage = $attempt['score'];
$grade = '';
$gradeColor = '';

if ($percentage >= 90) list($grade, $gradeColor) = ['A+', '#28a745'];
elseif ($percentage >= 80) list($grade, $gradeColor) = ['A', '#28a745'];
elseif ($percentage >= 70) list($grade, $gradeColor) = ['B', '#17a2b8'];
elseif ($percentage >= 60) list($grade, $gradeColor) = ['C', '#ffc107'];
elseif ($percentage >= 50) list($grade, $gradeColor) = ['D', '#fd7e14'];
else list($grade, $gradeColor) = ['F', '#dc3545'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quiz Results - <?php echo htmlspecialchars($attempt['quiz_title']); ?></title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .grade-circle {width: 120px; height: 120px; border-radius: 50%; margin: 20px auto; display: flex; flex-direction: column; align-items: center; justify-content: center;}
        .stat-card {background: white; border-radius: 8px; padding: 20px; text-align: center; box-shadow: 0 2px 5px rgba(0,0,0,0.1);}
        .stat-value {font-size: 24px; font-weight: bold; margin-bottom: 5px;}
        .answer-item {background: white; border-radius: 8px; padding: 20px; margin-bottom: 15px; box-shadow: 0 2px 5px rgba(0,0,0,0.1);}
        .answer-item.correct {border-left: 5px solid #28a745;}
        .answer-item.incorrect {border-left: 5px solid #dc3545;}
        .question-header {display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;}
        .answer-row {display: flex; margin: 8px 0;}
        .answer-label {font-weight: bold; width: 150px;}
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Quiz Results</h1>
            <div>
                <a href="<?php echo $user->getDashboardUrl(); ?>" class="btn">← Dashboard</a>
                <button onclick="window.print()" class="btn">🖨️ Print</button>
            </div>
        </div>
        
        <div class="result-summary">
            <h2><?php echo htmlspecialchars($attempt['quiz_title']); ?></h2>
            <p><strong>Student:</strong> <?php echo htmlspecialchars($attempt['student_name']); ?> | 
               <strong>Date:</strong> <?php echo date('M j, Y', strtotime($attempt['completed_at'])); ?></p>
            
            <div class="grade-circle" style="background: <?php echo $gradeColor; ?>; color: white;">
                <div style="font-size: 28px;"><?php echo number_format($percentage, 1); ?>%</div>
                <div style="font-size: 20px;"><?php echo $grade; ?></div>
            </div>
        </div>
        
        <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 15px; margin: 30px 0;">
            <div class="stat-card">
                <div class="stat-value"><?php echo $correctAnswers; ?>/<?php echo $totalQuestions; ?></div>
                <div>Correct Answers</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?php echo $earnedPoints; ?>/<?php echo $totalPoints; ?></div>
                <div>Points Earned</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?php echo number_format($percentage, 1); ?>%</div>
                <div>Overall Score</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?php echo $grade; ?></div>
                <div>Grade</div>
            </div>
        </div>
        
        <?php if ($percentage >= 70): ?>
            <div style="background: #d4edda; padding: 15px; border-radius: 8px; margin: 20px 0;">
                <strong>🎉 Excellent Work!</strong> You've passed this quiz with flying colors!
            </div>
        <?php elseif ($percentage >= 50): ?>
            <div style="background: #fff3cd; padding: 15px; border-radius: 8px; margin: 20px 0;">
                <strong>📚 Good Effort!</strong> Review the questions you missed.
            </div>
        <?php else: ?>
            <div style="background: #f8d7da; padding: 15px; border-radius: 8px; margin: 20px 0;">
                <strong>💪 Keep Trying!</strong> Use this as a learning opportunity.
            </div>
        <?php endif; ?>
        
        <h2 style="margin: 30px 0 20px;">Question Review</h2>
        
        <?php $questionNum = 1; while ($answer = $answers->fetch_assoc()): 
            $isCorrect = $answer['is_correct'];
            $questionType = $answer['question_type'];
        ?>
            <div class="answer-item <?php echo $isCorrect ? 'correct' : 'incorrect'; ?>">
                <div class="question-header">
                    <h3 style="margin: 0;">Question <?php echo $questionNum; ?></h3>
                    <span style="background: <?php echo $isCorrect ? '#28a745' : '#dc3545'; ?>; color: white; padding: 5px 10px; border-radius: 4px;">
                        <?php echo $answer['points_earned']; ?>/<?php echo $answer['points']; ?> pts
                    </span>
                </div>
                
                <div style="margin: 15px 0;"><?php echo htmlspecialchars($answer['question_text']); ?></div>
                
                <div class="answer-row">
                    <div class="answer-label">Your Answer:</div>
                    <div style="color: <?php echo $isCorrect ? '#28a745' : '#dc3545'; ?>; font-weight: bold;">
                        <?php if ($questionType === 'multiple_choice'): ?>
                            <?php echo htmlspecialchars($answer['selected_option_text'] ?? 'Not answered'); ?>
                        <?php elseif ($questionType === 'true_false'): ?>
                            <?php echo ucfirst(htmlspecialchars($answer['answer_text'] ?? 'Not answered')); ?>
                        <?php else: ?>
                            <?php echo nl2br(htmlspecialchars($answer['answer_text'] ?? 'Not answered')); ?>
                        <?php endif; ?>
                    </div>
                </div>
                
                <?php if (!$isCorrect && $questionType !== 'short_answer' && isset($answer['correct_option_text'])): ?>
                    <div class="answer-row">
                        <div class="answer-label">Correct Answer:</div>
                        <div style="color: #28a745; font-weight: bold;">
                            <?php echo htmlspecialchars($answer['correct_option_text']); ?>
                        </div>
                    </div>
                <?php endif; ?>
                
                <div class="answer-row">
                    <div class="answer-label">Status:</div>
                    <div>
                        <?php if ($isCorrect): ?>
                            <span style="color: #28a745;">✓ Correct</span>
                        <?php elseif ($questionType === 'short_answer'): ?>
                            <span style="color: #ffc107;">⏳ Pending Review</span>
                        <?php else: ?>
                            <span style="color: #dc3545;">✗ Incorrect</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php $questionNum++; endwhile; ?>
        
        <div style="margin: 40px 0; text-align: center;">
            <button onclick="shareResults()" class="btn" style="background: #28a745; color: white;">📤 Share</button>
            <button onclick="downloadResults()" class="btn" style="background: #6c757d; color: white;">📥 PDF</button>
            <a href="<?php echo $user->getDashboardUrl(); ?>" class="btn" style="background: #007bff; color: white;">🏠 Dashboard</a>
        </div>
    </div>
    
    <script>
        function shareResults() {
            const score = <?php echo $percentage; ?>;
            const quizTitle = "<?php echo addslashes($attempt['quiz_title']); ?>";
            const grade = "<?php echo $grade; ?>";
            const text = `I scored ${score.toFixed(1)}% (${grade}) on "${quizTitle}"`;
            
            if (navigator.share) {
                navigator.share({
                    title: 'Quiz Results',
                    text: text,
                    url: window.location.href
                });
            } else {
                navigator.clipboard.writeText(text).then(() => {
                    alert('Results copied to clipboard!');
                });
            }
        }
        
        function downloadResults() {
            const printWindow = window.open('', '_blank');
            printWindow.document.write(`
                <html><head><title>Quiz Results</title>
                <style>body{font-family:Arial;padding:20px}table{width:100%;border-collapse:collapse}
                th,td{border:1px solid #ddd;padding:10px}</style></head><body>
                <h2><?php echo htmlspecialchars($attempt['quiz_title']); ?></h2>
                <p><strong>Score:</strong> <?php echo number_format($percentage, 1); ?>% (<?php echo $grade; ?>)</p>
                <p><strong>Student:</strong> <?php echo htmlspecialchars($attempt['student_name']); ?></p>
                <p><strong>Date:</strong> <?php echo date('F j, Y', strtotime($attempt['completed_at'])); ?></p>
                <table>
                    <tr><th>Question</th><th>Your Answer</th><th>Status</th><th>Points</th></tr>
                    <?php $answers->data_seek(0); $qNum=1; while($answer=$answers->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo $qNum; ?>. <?php echo htmlspecialchars(substr($answer['question_text'],0,50)); ?>...</td>
                        <td><?php 
                            if($answer['question_type']==='multiple_choice') echo htmlspecialchars($answer['selected_option_text']??'N/A');
                            elseif($answer['question_type']==='true_false') echo ucfirst(htmlspecialchars($answer['answer_text']??'N/A'));
                            else echo htmlspecialchars(substr($answer['answer_text']??'N/A',0,30)).'...';
                        ?></td>
                        <td><?php echo $answer['is_correct']?'Correct':'Incorrect'; ?></td>
                        <td><?php echo $answer['points_earned']; ?>/<?php echo $answer['points']; ?></td>
                    </tr>
                    <?php $qNum++; endwhile; ?>
                </table>
                </body></html>
            `);
            printWindow.document.close();
            printWindow.print();
        }
    </script>
</body>
</html>