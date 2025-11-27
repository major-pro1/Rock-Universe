<?php
class Tutor {
    private $conn;
    private $table = 'tutors';

    public function __construct($db) {
        $this->conn = $db;
        $this->ensureTable();
    }

    private function ensureTable() {
        $sql = "CREATE TABLE IF NOT EXISTS `{$this->table}` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `name` VARCHAR(255) NOT NULL,
            `subject` VARCHAR(255) DEFAULT NULL,
            `rate` INT DEFAULT 0,
            `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8;";
        $this->conn->exec($sql);
    }

    public function create($name, $subject, $rate) {
        $query = "INSERT INTO `{$this->table}` (name, subject, rate) VALUES (:name, :subject, :rate)";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':name', $name);
        $stmt->bindParam(':subject', $subject);
        $stmt->bindParam(':rate', $rate);
        return $stmt->execute();
    }

    public function listAll() {
        $stmt = $this->conn->prepare("SELECT id, name, subject, rate, created_at FROM `{$this->table}` ORDER BY created_at DESC");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

?>
