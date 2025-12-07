<?php
abstract class User {
    protected $id;
    protected $username;
    protected $email;
    protected $fullName;
    protected $userType;
    
    public function __construct($id, $username, $email, $fullName, $userType) {
        $this->id = $id;
        $this->username = $username;
        $this->email = $email;
        $this->fullName = $fullName;
        $this->userType = $userType;
    }
    
    // Getters (Encapsulation) MAN AADI MAN UHO ENCAPSULATIOOONNNNNNNNNNN 
    public function getId() { return $this->id; }
    public function getUsername() { return $this->username; }
    public function getEmail() { return $this->email; }
    public function getFullName() { return $this->fullName; }
    public function getUserType() { return $this->userType; }
    
    // Abstract methods (Abstraction)
    abstract public function getDashboardUrl();
    abstract public function canCreateQuiz();
    abstract public function canTakeQuiz();
    
    public function getProfileInfo() {
        return [
            'id' => $this->id,
            'username' => $this->username,
            'email' => $this->email,
            'full_name' => $this->fullName,
            'user_type' => $this->userType
        ];
    }
}
?>