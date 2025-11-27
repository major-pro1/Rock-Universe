<?php
class Post {
    private $conn;
    private $table_name = "posts";

    public $id;
    public $user_id;
    public $content;
    public $media;
    public $media_type;
    public $type;
    public $created_at;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function create() {
        $query = "INSERT INTO " . $this->table_name . " 
                 SET user_id=:user_id, content=:content, media=:media, 
                     media_type=:media_type, type=:type, created_at=NOW()";

        $stmt = $this->conn->prepare($query);

        $stmt->bindParam(":user_id", $this->user_id);
        $stmt->bindParam(":content", $this->content);
        $stmt->bindParam(":media", $this->media);
        $stmt->bindParam(":media_type", $this->media_type);
        $stmt->bindParam(":type", $this->type);

        if($stmt->execute()) {
            $this->id = $this->conn->lastInsertId();
            return true;
        }
        return false;
    }

    public function getAllPosts() {
        $query = "SELECT p.*, u.first_name, u.last_name, u.profile_photo, u.program, u.year
                  FROM " . $this->table_name . " p
                  LEFT JOIN users u ON p.user_id = u.id
                  ORDER BY p.created_at DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->execute();

        return $stmt;
    }

    public function getUserPosts() {
        $query = "SELECT p.*, u.first_name, u.last_name, u.profile_photo, u.program, u.year
                  FROM " . $this->table_name . " p
                  LEFT JOIN users u ON p.user_id = u.id
                  WHERE p.user_id = :user_id
                  ORDER BY p.created_at DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $this->user_id);
        $stmt->execute();

        return $stmt;
    }

    public function update() {
        $query = "UPDATE " . $this->table_name . " 
                 SET content=:content, media=:media, media_type=:media_type, type=:type
                 WHERE id=:id AND user_id=:user_id";

        $stmt = $this->conn->prepare($query);

        $stmt->bindParam(":content", $this->content);
        $stmt->bindParam(":media", $this->media);
        $stmt->bindParam(":media_type", $this->media_type);
        $stmt->bindParam(":type", $this->type);
        $stmt->bindParam(":id", $this->id);
        $stmt->bindParam(":user_id", $this->user_id);

        if($stmt->execute()) {
            return true;
        }
        return false;
    }

    public function delete() {
        $query = "DELETE FROM " . $this->table_name . " 
                  WHERE id=:id AND user_id=:user_id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $this->id);
        $stmt->bindParam(":user_id", $this->user_id);

        if($stmt->execute()) {
            return true;
        }
        return false;
    }
}
?>