<?php
session_start();
require_once 'classes/Auth.php';
require_once 'classes/Quiz.php';
require_once 'classes/Database.php';

Auth::requireUserType(['teacher', 'admin']);
$user = Auth::getCurrentUser();
$db = Database::getInstance()->getConnection();

// Get quiz ID
$quizId = $_GET['quiz_id'] ?? 0;
$quiz = new Quiz($quizId);

// Check if quiz exists and belongs to teacher
if (!$quiz->getId() || ($quiz->getTeacherId() != $user->getId() && $user->getUserType() != 'admin')) {
    header("Location: teacher_dashboard.php");
    exit();
}

// Handle adding question
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_question'])) {
    $questionText = $_POST['question_text'];
    $questionType = $_POST['question_type'];
    $points = $_POST['points'];
    $options = [];
    
    if ($questionType === 'multiple_choice') {
        for ($i = 1; $i <= 4; $i++) {
            if (!empty($_POST["option_$i"])) {
                $options[] = [
                    'text' => $_POST["option_$i"],
                    'is_correct' => ($_POST['correct_option'] == $i) ? 1 : 0
                ];
            }
        }
    }
    
    if ($quiz->addQuestion($questionText, $questionType, $points, $options)) {
        $success = "Question added successfully!";
    } else {
        $error = "Failed to add question!";
    }
}

// Get existing questions
$questions = $quiz->getQuestions();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Quiz - LNU Quiz System</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .question-list {
            margin-top: 30px;
        }
        .question-item {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 15px;
            color: var(--lnu-dark-gray);
            border-left: 5px solid var(--lnu-gold);
        }
        .question-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }
        .question-points {
            background: var(--lnu-gold);
            color: var(--lnu-dark-blue);
            padding: 5px 10px;
            border-radius: 5px;
            font-weight: bold;
        }
        .options-list {
            margin-left: 20px;
            margin-top: 10px;
        }
        .option-item {
            padding: 5px 10px;
            margin-bottom: 5px;
            border-radius: 5px;
            background: rgba(0, 0, 0, 0.05);
        }
        .option-item.correct {
            background: rgba(40, 167, 69, 0.2);
            border-left: 3px solid #28a745;
        }
        .option-form {
            background: rgba(0, 0, 0, 0.2);
            padding: 20px;
            border-radius: 10px;
            margin-top: 20px;
        }
        .option-row {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 10px;
        }
        .option-row input[type="text"] {
            flex: 1;
            padding: 10px;
            border-radius: 5px;
            border: 1px solid #ddd;
        }
        .quiz-info {
            background: rgba(212, 175, 55, 0.1);
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            border: 2px solid var(--lnu-gold);
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="logo">
                <h1>LNU <span>Edit Quiz</span></h1>
            </div>
            <div class="user-info">
                <a href="teacher_dashboard.php" class="btn btn-primary">← Back to Dashboard</a>
                <a href="index.php" class="btn btn-secondary">Home</a>
            </div>
        </div>

        <?php if (isset($success)): ?>
            <div class="alert alert-success fade-in">
                <?php echo $success; ?>
                <button onclick="this.parentElement.style.display='none'">×</button>
            </div>
        <?php endif; ?>

        <?php if (isset($error)): ?>
            <div class="alert alert-error fade-in">
                <?php echo $error; ?>
                <button onclick="this.parentElement.style.display='none'">×</button>
            </div>
        <?php endif; ?>

        <div class="quiz-info fade-in">
            <h2 style="color: var(--lnu-gold); margin-bottom: 10px;"><?php echo htmlspecialchars($quiz->getTitle()); ?></h2>
            <p><?php echo htmlspecialchars($quiz->getDescription()); ?></p>
            <div style="display: flex; gap: 20px; margin-top: 10px;">
                <span>⏱️ <?php echo $quiz->getTimeLimit(); ?> minutes</span>
                <span>❓ <?php echo $quiz->getTotalQuestions(); ?> questions</span>
                <span>📊 <?php echo $quiz->isPublished() ? 'Published' : 'Draft'; ?></span>
            </div>
        </div>

        <!-- Add Question Form -->
        <div class="card fade-in">
            <div class="card-header">
                <h2 class="card-title">Add New Question</h2>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <div class="form-group">
                        <label class="form-label">Question Text</label>
                        <textarea name="question_text" class="form-control" rows="3" required
                                  placeholder="Enter your question here..."></textarea>
                    </div>
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                        <div class="form-group">
                            <label class="form-label">Question Type</label>
                            <select name="question_type" id="question-type" class="form-control" required>
                                <option value="multiple_choice">Multiple Choice</option>
                                <option value="true_false">True/False</option>
                                <option value="short_answer">Short Answer</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Points</label>
                            <input type="number" name="points" class="form-control" min="1" max="10" value="1" required>
                        </div>
                    </div>
                    
                    <!-- Multiple Choice Options -->
                    <div id="options-container" class="form-group">
                        <label class="form-label">Options (Select correct answer)</label>
                        
                        <div class="option-row">
                            <input type="radio" name="correct_option" value="1" checked>
                            <input type="text" name="option_1" class="form-control" placeholder="Option 1" required>
                        </div>
                        
                        <div class="option-row">
                            <input type="radio" name="correct_option" value="2">
                            <input type="text" name="option_2" class="form-control" placeholder="Option 2" required>
                        </div>
                        
                        <div class="option-row">
                            <input type="radio" name="correct_option" value="3">
                            <input type="text" name="option_3" class="form-control" placeholder="Option 3" required>
                        </div>
                        
                        <div class="option-row">
                            <input type="radio" name="correct_option" value="4">
                            <input type="text" name="option_4" class="form-control" placeholder="Option 4" required>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <button type="submit" name="add_question" class="btn btn-primary btn-block">
                            Add Question
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Existing Questions -->
        <div class="card fade-in">
            <div class="card-header">
                <h2 class="card-title">Existing Questions (<?php echo $questions->num_rows; ?>/<?php echo $quiz->getTotalQuestions(); ?>)</h2>
            </div>
            <div class="card-body">
                <?php if ($questions->num_rows > 0): ?>
                    <div class="question-list">
                        <?php while ($question = $questions->fetch_assoc()): 
                            // Get options for multiple choice questions
                            $options = [];
                            if ($question['question_type'] === 'multiple_choice') {
                                $stmt = $db->prepare("SELECT * FROM options WHERE question_id = ?");
                                $stmt->bind_param("i", $question['id']);
                                $stmt->execute();
                                $options = $stmt->get_result();
                            }
                        ?>
                            <div class="question-item">
                                <div class="question-header">
                                    <h3 style="color: var(--lnu-blue); margin: 0;">
                                        Question #<?php echo $question['id']; ?>
                                    </h3>
                                    <span class="question-points"><?php echo $question['points']; ?> pts</span>
                                </div>
                                
                                <p><strong><?php echo htmlspecialchars($question['question_text']); ?></strong></p>
                                <small style="color: #666;">
                                    Type: <?php echo ucfirst(str_replace('_', ' ', $question['question_type'])); ?>
                                </small>
                                
                                <?php if ($question['question_type'] === 'multiple_choice' && $options->num_rows > 0): ?>
                                    <div class="options-list">
                                        <?php while ($option = $options->fetch_assoc()): ?>
                                            <div class="option-item <?php echo $option['is_correct'] ? 'correct' : ''; ?>">
                                                <?php echo htmlspecialchars($option['option_text']); ?>
                                                <?php if ($option['is_correct']): ?>
                                                    <span style="color: #28a745; margin-left: 10px;">✓ Correct</span>
                                                <?php endif; ?>
                                            </div>
                                        <?php endwhile; ?>
                                    </div>
                                <?php endif; ?>
                                
                                <div style="margin-top: 15px; text-align: right;">
                                    <a href="edit_question.php?question_id=<?php echo $question['id']; ?>" 
                                       class="btn btn-sm btn-primary">Edit</a>
                                    <a href="delete_question.php?question_id=<?php echo $question['id']; ?>" 
                                       class="btn btn-sm btn-danger"
                                       onclick="return confirm('Are you sure you want to delete this question?');">
                                        Delete
                                    </a>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <p style="text-align: center; color: var(--lnu-gold); padding: 30px;">
                        No questions added yet. Add your first question above!
                    </p>
                <?php endif; ?>
                
                <?php if ($questions->num_rows >= $quiz->getTotalQuestions()): ?>
                    <div class="alert alert-success" style="margin-top: 20px;">
                        ✅ Quiz is complete! All <?php echo $quiz->getTotalQuestions(); ?> questions have been added.
                        <?php if (!$quiz->isPublished()): ?>
                            <a href="teacher_dashboard.php?publish=<?php echo $quiz->getId(); ?>" 
                               class="btn btn-success" style="margin-left: 10px;">
                                Publish Quiz Now
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        // Update options visibility based on question type
        document.getElementById('question-type').addEventListener('change', function() {
            const optionsContainer = document.getElementById('options-container');
            if (this.value === 'multiple_choice') {
                optionsContainer.style.display = 'block';
                // Make all options required
                document.querySelectorAll('#options-container input[type="text"]').forEach(input => {
                    input.required = true;
                });
            } else {
                optionsContainer.style.display = 'none';
                // Remove required attribute
                document.querySelectorAll('#options-container input[type="text"]').forEach(input => {
                    input.required = false;
                });
            }
        });
    </script>
</body>
</html>