<?php
class Reaction {
    private $conn;
    private $table_name = "reactions";

    public $id;
    public $post_id;
    public $user_id;
    public $reaction_type;
    public $created_at;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function react() {
        // Check if user already reacted to this post
        $check_query = "SELECT id FROM " . $this->table_name . " 
                       WHERE post_id = :post_id AND user_id = :user_id";
        
        $check_stmt = $this->conn->prepare($check_query);
        $check_stmt->bindParam(":post_id", $this->post_id);
        $check_stmt->bindParam(":user_id", $this->user_id);
        $check_stmt->execute();

        if($check_stmt->rowCount() > 0) {
            // Update existing reaction
            $query = "UPDATE " . $this->table_name . " 
                     SET reaction_type = :reaction_type 
                     WHERE post_id = :post_id AND user_id = :user_id";
        } else {
            // Insert new reaction
            $query = "INSERT INTO " . $this->table_name . " 
                     SET post_id=:post_id, user_id=:user_id, reaction_type=:reaction_type, created_at=NOW()";
        }

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":post_id", $this->post_id);
        $stmt->bindParam(":user_id", $this->user_id);
        $stmt->bindParam(":reaction_type", $this->reaction_type);

        if($stmt->execute()) {
            return true;
        }
        return false;
    }

    public function getPostReactions($post_id) {
        $query = "SELECT reaction_type, COUNT(*) as count 
                  FROM " . $this->table_name . " 
                  WHERE post_id = :post_id 
                  GROUP BY reaction_type";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":post_id", $post_id);
        $stmt->execute();

        $reactions = array();
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $reactions[$row['reaction_type']] = $row['count'];
        }

        return $reactions;
    }
}
?>