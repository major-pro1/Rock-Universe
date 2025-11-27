<?php
class CoursePlanner {
    private $conn;
    private $table = 'planned_courses';

    public function __construct($db) {
        $this->conn = $db;
        $this->ensureTable();
    }

    private function ensureTable() {
        $sql = "CREATE TABLE IF NOT EXISTS `{$this->table}` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `semester` VARCHAR(255) DEFAULT NULL,
            `code` VARCHAR(100) NOT NULL,
            `credits` INT DEFAULT 0,
            `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8;";
        $this->conn->exec($sql);
    }

    public function addCourse($semester, $code, $credits) {
        $query = "INSERT INTO `{$this->table}` (semester, code, credits) VALUES (:semester, :code, :credits)";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':semester', $semester);
        $stmt->bindParam(':code', $code);
        $stmt->bindParam(':credits', $credits);
        return $stmt->execute();
    }

    public function listAll() {
        $stmt = $this->conn->prepare("SELECT id, semester, code, credits, created_at FROM `{$this->table}` ORDER BY created_at DESC");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

?>
