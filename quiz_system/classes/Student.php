<?php
require_once 'User.php';

class Student extends User {
    public function __construct($id, $username, $email, $fullName) {
        parent::__construct($id, $username, $email, $fullName, 'student');
    }
    
    public function getDashboardUrl() {
        return "student_dashboard.php";
    }
    
    public function canCreateQuiz() {
        return false;
    }
    
    public function canTakeQuiz() {
        return true;
    }
    
    // Student-specific methods
    public function getQuizAttempts() {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT qa.*, q.title FROM quiz_attempts qa 
                              JOIN quizzes q ON qa.quiz_id = q.id 
                              WHERE qa.student_id = ? ORDER BY qa.completed_at DESC");
        $stmt->bind_param("i", $this->id);
        $stmt->execute();
        return $stmt->get_result();
    }
    
    public function getAvailableQuizzes() {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT * FROM quizzes WHERE is_published = TRUE 
                              AND id NOT IN (SELECT quiz_id FROM quiz_attempts WHERE student_id = ?)");
        $stmt->bind_param("i", $this->id);
        $stmt->execute();
        return $stmt->get_result();
    }
}
?>