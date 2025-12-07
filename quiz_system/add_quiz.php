<?php
session_start();
require_once 'classes/Auth.php';
require_once 'classes/Database.php';

Auth::requireUserType(['admin', 'teacher']);
$user = Auth::getCurrentUser();
$db = Database::getInstance()->getConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = $_POST['title'];
    $description = $_POST['description'];
    $teacherId = $_POST['teacher_id'] ?? $user->getId();
    $timeLimit = $_POST['time_limit'];
    $totalQuestions = $_POST['total_questions'];
    
    // Create quiz
    $stmt = $db->prepare("INSERT INTO quizzes (title, description, teacher_id, time_limit, total_questions) 
                          VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("ssiii", $title, $description, $teacherId, $timeLimit, $totalQuestions);
    
    if ($stmt->execute()) {
        $redirectUrl = $user->getUserType() === 'admin' ? 'admin_dashboard.php' : 'teacher_dashboard.php';
        header("Location: $redirectUrl?success=Quiz created successfully!");
        exit();
    } else {
        $redirectUrl = $user->getUserType() === 'admin' ? 'admin_dashboard.php' : 'teacher_dashboard.php';
        header("Location: $redirectUrl?error=Failed to create quiz!");
        exit();
    }
}
?>