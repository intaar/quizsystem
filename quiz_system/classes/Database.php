<?php
class Database {
    private $host = "localhost";
    private $username = "root";
    private $password = "";
    private $database = "quiz_system";
    private $connection;
    
    private static $instance = null;
    
    // Private constructor to prevent direct instantiation
    private function __construct() {
        try {
            $this->connection = new mysqli($this->host, $this->username, $this->password, $this->database);
            
            if ($this->connection->connect_error) {
                throw new Exception("Connection failed: " . $this->connection->connect_error);
            }
            
            $this->connection->set_charset("utf8mb4");
        } catch (Exception $e) {
            die("Database connection error: " . $e->getMessage());
        }
    }
    
    // Singleton ENCAPSULATIOOONNNNNNNNNNN ITO YUN 
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new Database();
        }
        return self::$instance;
    }
    
    public function getConnection() {
        return $this->connection;
    }
    
    // Prevent cloning and unserializing
    private function __clone() {}
    public function __wakeup() {}
}
?>