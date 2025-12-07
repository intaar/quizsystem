<?php
require_once 'User.php';

class Teacher extends User {
    public function __construct($id, $username, $email, $fullName) {
        parent::__construct($id, $username, $email, $fullName, 'teacher');
    }
    
    public function getDashboardUrl() {
        return "teacher_dashboard.php";
    }
    
    public function canCreateQuiz() {
        return true;
    }
    
    public function canTakeQuiz() {
        return false;
    }
    
    // Teacher-specific methods
    public function createQuiz($title, $description, $timeLimit, $totalQuestions) {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("INSERT INTO quizzes (title, description, teacher_id, time_limit, total_questions) 
                              VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("ssiii", $title, $description, $this->id, $timeLimit, $totalQuestions);
        return $stmt->execute() ? $db->insert_id : false;
    }
    
    public function getMyQuizzes() {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT * FROM quizzes WHERE teacher_id = ? ORDER BY created_at DESC");
        $stmt->bind_param("i", $this->id);
        $stmt->execute();
        return $stmt->get_result();
    }
}
?>