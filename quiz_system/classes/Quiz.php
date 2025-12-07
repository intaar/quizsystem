<?php
class Quiz {
    private $id;
    private $title;
    private $description;
    private $teacherId;
    private $timeLimit;
    private $totalQuestions;
    private $isPublished;
    
    public function __construct($id = null) {
        if ($id) {
            $this->loadQuiz($id);
        }
    }
    
    private function loadQuiz($id) {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT * FROM quizzes WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($row = $result->fetch_assoc()) {
            $this->id = $row['id'];
            $this->title = $row['title'];
            $this->description = $row['description'];
            $this->teacherId = $row['teacher_id'];
            $this->timeLimit = $row['time_limit'];
            $this->totalQuestions = $row['total_questions'];
            $this->isPublished = $row['is_published'];
        }
    }
    
    // Getters
    public function getId() { return $this->id; }
    public function getTitle() { return $this->title; }
    public function getDescription() { return $this->description; }
    public function getTeacherId() { return $this->teacherId; }
    public function getTimeLimit() { return $this->timeLimit; }
    public function getTotalQuestions() { return $this->totalQuestions; }
    public function isPublished() { return $this->isPublished; }
    
    // Setters with validation
    public function setTitle($title) { 
        if (strlen($title) > 0) $this->title = $title; 
    }
    
    public function setDescription($description) { 
        $this->description = $description; 
    }
    
    public function setTimeLimit($minutes) { 
        if ($minutes > 0) $this->timeLimit = $minutes; 
    }
    
    public function publish() {
        $this->isPublished = true;
        $this->save();
    }
    
    public function unpublish() {
        $this->isPublished = false;
        $this->save();
    }
    
    public function save() {
        $db = Database::getInstance()->getConnection();
        
        if ($this->id) {
            // Update existing quiz
            $stmt = $db->prepare("UPDATE quizzes SET title=?, description=?, time_limit=?, 
                                  total_questions=?, is_published=? WHERE id=?");
            $stmt->bind_param("ssiiii", $this->title, $this->description, $this->timeLimit, 
                             $this->totalQuestions, $this->isPublished, $this->id);
        } else {
            // Insert new quiz
            $stmt = $db->prepare("INSERT INTO quizzes (title, description, teacher_id, time_limit, total_questions, is_published) 
                                  VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssiiii", $this->title, $this->description, $this->teacherId, 
                             $this->timeLimit, $this->totalQuestions, $this->isPublished);
        }
        
        return $stmt->execute();
    }
    
    public function addQuestion($questionText, $questionType, $points, $options = []) {
        $db = Database::getInstance()->getConnection();
        
        // Insert question
        $stmt = $db->prepare("INSERT INTO questions (quiz_id, question_text, question_type, points) 
                              VALUES (?, ?, ?, ?)");
        $stmt->bind_param("issi", $this->id, $questionText, $questionType, $points);
        
        if ($stmt->execute()) {
            $questionId = $db->insert_id;
            
            // Insert options for multiple choice questions
            if ($questionType === 'multiple_choice' && !empty($options)) {
                foreach ($options as $option) {
                    $optionStmt = $db->prepare("INSERT INTO options (question_id, option_text, is_correct) 
                                                VALUES (?, ?, ?)");
                    $optionStmt->bind_param("isi", $questionId, $option['text'], $option['is_correct']);
                    $optionStmt->execute();
                }
            }
            
            return $questionId;
        }
        
        return false;
    }
    
    public function getQuestions() {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT * FROM questions WHERE quiz_id = ? ORDER BY id");
        $stmt->bind_param("i", $this->id);
        $stmt->execute();
        return $stmt->get_result();
    }
    
    public function getQuizResults() {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT qa.*, u.full_name FROM quiz_attempts qa 
                              JOIN users u ON qa.student_id = u.id 
                              WHERE qa.quiz_id = ? ORDER BY qa.score DESC");
        $stmt->bind_param("i", $this->id);
        $stmt->execute();
        return $stmt->get_result();
    }
}
?>