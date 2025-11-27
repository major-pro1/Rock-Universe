<?php
class AdminSettings {
    private $conn;
    private $table = 'admin_settings';

    public function __construct($db) {
        $this->conn = $db;
        $this->ensureTable();
    }

    private function ensureTable() {
        $sql = "CREATE TABLE IF NOT EXISTS `{$this->table}` (
            `id` INT PRIMARY KEY DEFAULT 1,
            `school_account` VARCHAR(100) DEFAULT NULL,
            `marketing_account` VARCHAR(100) DEFAULT NULL,
            `airtel_secret` VARCHAR(255) DEFAULT NULL,
            `mtn_secret` VARCHAR(255) DEFAULT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8;";
        $this->conn->exec($sql);

        // ensure a row exists
        $this->conn->exec("INSERT IGNORE INTO `{$this->table}` (id) VALUES (1)");
        // attempt to add new columns if running against an older schema
        try {
            $this->conn->exec("ALTER TABLE `{$this->table}` ADD COLUMN IF NOT EXISTS `airtel_secret` VARCHAR(255) DEFAULT NULL");
            $this->conn->exec("ALTER TABLE `{$this->table}` ADD COLUMN IF NOT EXISTS `mtn_secret` VARCHAR(255) DEFAULT NULL");
        } catch (Exception $e) {
            // ignore - IF NOT EXISTS may not be supported on some MySQL versions
        }
    }

    public function save($school, $marketing, $airtel = null, $mtn = null) {
        $q = "UPDATE `{$this->table}` SET school_account = :school, marketing_account = :marketing, airtel_secret = :airtel, mtn_secret = :mtn WHERE id = 1";
        $s = $this->conn->prepare($q);
        $s->bindParam(':school', $school);
        $s->bindParam(':marketing', $marketing);
        $s->bindParam(':airtel', $airtel);
        $s->bindParam(':mtn', $mtn);
        return $s->execute();
    }

    public function get() {
        $s = $this->conn->prepare("SELECT school_account, marketing_account, airtel_secret, mtn_secret FROM `{$this->table}` WHERE id = 1");
        $s->execute();
        return $s->fetch(PDO::FETCH_ASSOC);
    }
}

?>
