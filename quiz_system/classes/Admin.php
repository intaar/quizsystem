<?php
require_once 'User.php';

class Admin extends User {
    public function __construct($id, $username, $email, $fullName) {
        parent::__construct($id, $username, $email, $fullName, 'admin');
    }
    
    public function getDashboardUrl() {
        return "admin_dashboard.php";
    }
    
    public function canCreateQuiz() {
        return true;
    }
    
    public function canTakeQuiz() {
        return false;
    }
    
    // Admin-specific methods
    public function getAllUsers() {
        $db = Database::getInstance()->getConnection();
        $result = $db->query("SELECT * FROM users ORDER BY created_at DESC");
        return $result;
    }
    
    public function deleteUser($userId) {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("DELETE FROM users WHERE id = ? AND id != ?");
        $stmt->bind_param("ii", $userId, $this->id);
        return $stmt->execute();
    }
}
?>