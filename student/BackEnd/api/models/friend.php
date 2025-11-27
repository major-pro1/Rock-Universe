<?php
class Friend {
    private $conn;
    private $table_name = "friends";

    public $id;
    public $user_id;
    public $friend_id;
    public $status;
    public $created_at;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function sendRequest() {
        // Check if request already exists
        $check_query = "SELECT id FROM " . $this->table_name . " 
                       WHERE user_id = :user_id AND friend_id = :friend_id 
                       OR user_id = :friend_id AND friend_id = :user_id";
        
        $check_stmt = $this->conn->prepare($check_query);
        $check_stmt->bindParam(":user_id", $this->user_id);
        $check_stmt->bindParam(":friend_id", $this->friend_id);
        $check_stmt->execute();

        if($check_stmt->rowCount() > 0) {
            return false; // Request already exists
        }

        $query = "INSERT INTO " . $this->table_name . " 
                 SET user_id=:user_id, friend_id=:friend_id, status='pending', created_at=NOW()";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $this->user_id);
        $stmt->bindParam(":friend_id", $this->friend_id);

        if($stmt->execute()) {
            return true;
        }
        return false;
    }

    public function getUserFriends() {
        $query = "SELECT u.id, u.first_name, u.last_name, u.program, u.year, u.profile_photo
                  FROM " . $this->table_name . " f
                  LEFT JOIN users u ON (f.friend_id = u.id OR f.user_id = u.id)
                  WHERE (f.user_id = :user_id OR f.friend_id = :user_id) 
                  AND f.status = 'accepted' 
                  AND u.id != :user_id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $this->user_id);
        $stmt->execute();

        return $stmt;
    }

    public function getPendingRequests() {
        $query = "SELECT f.*, u.first_name, u.last_name, u.profile_photo
                  FROM " . $this->table_name . " f
                  LEFT JOIN users u ON f.user_id = u.id
                  WHERE f.friend_id = :user_id AND f.status = 'pending'";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $this->user_id);
        $stmt->execute();

        return $stmt;
    }
}
?>