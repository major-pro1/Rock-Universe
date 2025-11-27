<?php
class VirtualClassroom {
    private $conn;
    private $table = 'virtual_classrooms';

    public $id;
    public $title;
    public $subject;
    public $schedule;
    public $created_by;
    public $created_at;

    public function __construct($db) {
        $this->conn = $db;
        $this->ensureTable();
    }

    private function ensureTable() {
        $sql = "CREATE TABLE IF NOT EXISTS `{$this->table}` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `title` VARCHAR(255) NOT NULL,
            `subject` VARCHAR(255) DEFAULT NULL,
            `schedule` VARCHAR(255) DEFAULT NULL,
            `created_by` VARCHAR(100) DEFAULT NULL,
            `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8;";
        $this->conn->exec($sql);
    }

    public function create() {
        $query = "INSERT INTO `{$this->table}` (title, subject, schedule, created_by) VALUES (:title, :subject, :schedule, :created_by)";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':title', $this->title);
        $stmt->bindParam(':subject', $this->subject);
        $stmt->bindParam(':schedule', $this->schedule);
        $stmt->bindParam(':created_by', $this->created_by);
        if($stmt->execute()) {
            $this->id = $this->conn->lastInsertId();
            return true;
        }
        return false;
    }

    public function listAll() {
        $query = "SELECT id, title, subject, schedule, created_by, created_at FROM `{$this->table}` ORDER BY created_at DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

?>
