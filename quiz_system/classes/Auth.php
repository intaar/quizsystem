<?php
require_once 'Database.php';
require_once 'Student.php';
require_once 'Teacher.php';
require_once 'Admin.php';

class Auth {
    private static $currentUser = null;
    
    public static function login($username, $password) {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT * FROM users WHERE username = ? OR email = ?");
        $stmt->bind_param("ss", $username, $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($row = $result->fetch_assoc()) {
            if (password_verify($password, $row['password'])) {
                self::createUserSession($row);
                return true;
            }
        }
        
        return false;
    }
    
    private static function createUserSession($userData) {
        $_SESSION['user_id'] = $userData['id'];
        $_SESSION['user_type'] = $userData['user_type'];
        
        // Create appropriate user object based on type (Polymorphism)
        switch ($userData['user_type']) {
            case 'admin':
                self::$currentUser = new Admin($userData['id'], $userData['username'], 
                                               $userData['email'], $userData['full_name']);
                break;
            case 'teacher':
                self::$currentUser = new Teacher($userData['id'], $userData['username'], 
                                                 $userData['email'], $userData['full_name']);
                break;
            case 'student':
                self::$currentUser = new Student($userData['id'], $userData['username'], 
                                                 $userData['email'], $userData['full_name']);
                break;
        }
    }
    
    public static function register($username, $password, $email, $fullName, $userType = 'student') {
        $db = Database::getInstance()->getConnection();
        
        // Check if user already exists
        $stmt = $db->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt->bind_param("ss", $username, $email);
        $stmt->execute();
        
        if ($stmt->get_result()->num_rows > 0) {
            return false; // User already exists
        }
        
        // Hash password and insert new user
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $db->prepare("INSERT INTO users (username, password, email, full_name, user_type) 
                              VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssss", $username, $hashedPassword, $email, $fullName, $userType);
        
        return $stmt->execute();
    }
    
    public static function getCurrentUser() {
        if (!isset($_SESSION['user_id'])) {
            return null;
        }
        
        if (self::$currentUser === null) {
            $db = Database::getInstance()->getConnection();
            $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
            $stmt->bind_param("i", $_SESSION['user_id']);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($row = $result->fetch_assoc()) {
                self::createUserSession($row);
            }
        }
        
        return self::$currentUser;
    }
    
    public static function logout() {
        session_destroy();
        self::$currentUser = null;
        header("Location: login.php");
        exit();
    }
    
    public static function isLoggedIn() {
        return isset($_SESSION['user_id']);
    }
    
    public static function requireLogin() {
        if (!self::isLoggedIn()) {
            header("Location: login.php");
            exit();
        }
    }
    
    public static function requireUserType($allowedTypes) {
        self::requireLogin();
        $user = self::getCurrentUser();
        
        if (!in_array($user->getUserType(), (array)$allowedTypes)) {
            header("Location: " . $user->getDashboardUrl());
            exit();
        }
    }
}
?>