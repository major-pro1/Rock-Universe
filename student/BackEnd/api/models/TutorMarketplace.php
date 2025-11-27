<?php
class TutorMarketplace {
    private $conn;
    private $sessionsTable = 'tutor_sessions';
    private $ratingsTable = 'tutor_ratings';

    public function __construct($db){
        $this->conn = $db;
        $this->ensureTables();
    }

    private function ensureTables(){
        $sql = "CREATE TABLE IF NOT EXISTS `{$this->sessionsTable}` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `tutor_id` INT NOT NULL,
            `student_id` INT NOT NULL,
            `start_time` DATETIME NOT NULL,
            `end_time` DATETIME DEFAULT NULL,
            `status` ENUM('scheduled','completed','cancelled') DEFAULT 'scheduled',
            `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8;";
        $this->conn->exec($sql);

        $sql2 = "CREATE TABLE IF NOT EXISTS `{$this->ratingsTable}` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `tutor_id` INT NOT NULL,
            `student_id` INT NOT NULL,
            `rating` TINYINT NOT NULL,
            `comment` TEXT,
            `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8;";
        $this->conn->exec($sql2);
    }

    public function bookSession($tutorId, $studentId, $startTime, $endTime=null){
        $query = "INSERT INTO `{$this->sessionsTable}` (tutor_id, student_id, start_time, end_time) VALUES (:tutor, :student, :start, :end)";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':tutor', $tutorId);
        $stmt->bindParam(':student', $studentId);
        $stmt->bindParam(':start', $startTime);
        $stmt->bindParam(':end', $endTime);
        if($stmt->execute()) return $this->conn->lastInsertId();
        return false;
    }

    public function listSessionsForUser($userId){
        $stmt = $this->conn->prepare("SELECT * FROM `{$this->sessionsTable}` WHERE tutor_id = :u OR student_id = :u ORDER BY start_time DESC");
        $stmt->bindParam(':u', $userId);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function markSessionStatus($sessionId, $status){
        $stmt = $this->conn->prepare("UPDATE `{$this->sessionsTable}` SET status = :s WHERE id = :id");
        $stmt->bindParam(':s', $status);
        $stmt->bindParam(':id', $sessionId);
        return $stmt->execute();
    }

    public function addRating($tutorId, $studentId, $rating, $comment=''){
        $stmt = $this->conn->prepare("INSERT INTO `{$this->ratingsTable}` (tutor_id, student_id, rating, comment) VALUES (:tutor,:student,:rating,:comment)");
        $stmt->bindParam(':tutor', $tutorId);
        $stmt->bindParam(':student', $studentId);
        $stmt->bindParam(':rating', $rating);
        $stmt->bindParam(':comment', $comment);
        return $stmt->execute();
    }

    public function getRatingsForTutor($tutorId){
        $stmt = $this->conn->prepare("SELECT student_id, rating, comment, created_at FROM `{$this->ratingsTable}` WHERE tutor_id = :tutor ORDER BY created_at DESC");
        $stmt->bindParam(':tutor', $tutorId);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getAverageRating($tutorId){
        $stmt = $this->conn->prepare("SELECT AVG(rating) as avg_rating, COUNT(*) as count FROM `{$this->ratingsTable}` WHERE tutor_id = :tutor");
        $stmt->bindParam(':tutor', $tutorId);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
?>
