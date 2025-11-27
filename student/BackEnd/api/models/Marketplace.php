<?php
class Marketplace {
    private $conn;
    private $table_items = 'market_items';
    private $table_ads = 'ad_purchases';

    public function __construct($db) {
        $this->conn = $db;
        $this->ensureTables();
    }

    private function ensureTables() {
        $sql1 = "CREATE TABLE IF NOT EXISTS `{$this->table_items}` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `title` VARCHAR(255) NOT NULL,
            `price` INT DEFAULT 0,
            `description` TEXT,
            `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8;";

        $sql2 = "CREATE TABLE IF NOT EXISTS `{$this->table_ads}` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `item_id` INT DEFAULT NULL,
            `duration_days` INT DEFAULT 0,
            `amount` INT DEFAULT 0,
            `marketing_share` INT DEFAULT 0,
            `school_share` INT DEFAULT 0,
            `marketing_account` VARCHAR(100) DEFAULT NULL,
            `school_account` VARCHAR(100) DEFAULT NULL,
            `buyer_id` INT DEFAULT NULL,
            `paid` TINYINT(1) DEFAULT 0,
            `transaction_id` VARCHAR(100) DEFAULT NULL,
            `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8;";

        $this->conn->exec($sql1);
        $this->conn->exec($sql2);
        // If table existed prior to these changes, try to add new columns safely
        try {
            $this->conn->exec("ALTER TABLE `{$this->table_ads}` ADD COLUMN IF NOT EXISTS `buyer_id` INT DEFAULT NULL");
            $this->conn->exec("ALTER TABLE `{$this->table_ads}` ADD COLUMN IF NOT EXISTS `paid` TINYINT(1) DEFAULT 0");
            $this->conn->exec("ALTER TABLE `{$this->table_ads}` ADD COLUMN IF NOT EXISTS `transaction_id` VARCHAR(100) DEFAULT NULL");
        } catch (Exception $e) {
            // ignore - older MySQL may not support IF NOT EXISTS in ALTER; it's non-fatal for our prototype
        }
    }

    public function createItem($title, $price, $desc) {
        $q = "INSERT INTO `{$this->table_items}` (title, price, description) VALUES (:title, :price, :desc)";
        $s = $this->conn->prepare($q);
        $s->bindParam(':title', $title);
        $s->bindParam(':price', $price);
        $s->bindParam(':desc', $desc);
        if($s->execute()) return $this->conn->lastInsertId();
        return false;
    }

    public function listItems() {
        $s = $this->conn->prepare("SELECT id, title, price, description, created_at FROM `{$this->table_items}` ORDER BY created_at DESC");
        $s->execute();
        return $s->fetchAll(PDO::FETCH_ASSOC);
    }

    public function purchaseAd($itemId, $durationDays, $amount, $marketingAccount, $schoolAccount, $buyerId = null) {
        $marketingShare = (int) round($amount * 0.5);
        $schoolShare = $amount - $marketingShare;

        $q = "INSERT INTO `{$this->table_ads}` (item_id, duration_days, amount, marketing_share, school_share, marketing_account, school_account, buyer_id, paid) VALUES (:item, :dur, :amt, :mshare, :sshare, :macc, :sacc, :buyer, 0)";
        $s = $this->conn->prepare($q);
        $s->bindParam(':item', $itemId);
        $s->bindParam(':dur', $durationDays);
        $s->bindParam(':amt', $amount);
        $s->bindParam(':mshare', $marketingShare);
        $s->bindParam(':sshare', $schoolShare);
        $s->bindParam(':macc', $marketingAccount);
        $s->bindParam(':sacc', $schoolAccount);
        $s->bindParam(':buyer', $buyerId);
        if($s->execute()) {
            return [
                'id' => $this->conn->lastInsertId(),
                'marketingShare' => $marketingShare,
                'schoolShare' => $schoolShare
            ];
        }
        return false;
    }

    public function markPurchasePaid($purchaseId, $transactionId) {
        $q = "UPDATE `{$this->table_ads}` SET paid = 1, transaction_id = :tx WHERE id = :id";
        $s = $this->conn->prepare($q);
        $s->bindParam(':tx', $transactionId);
        $s->bindParam(':id', $purchaseId);
        return $s->execute();
    }
}

?>
