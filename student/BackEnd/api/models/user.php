<?php
class User {
    private $conn;
    private $table_name = "users";

    public $id;
    public $first_name;
    public $last_name;
    public $student_number;
    public $program;
    public $year;
    public $email;
    public $password;
    public $profile_photo;
    public $cover_photo;
    public $bio;
    public $phone;
    public $nationality;
    public $state;
    public $dob;
    public $interests;
    public $created_at;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function login() {
        // Secure login: fetch by email then verify password hash
        $query = "SELECT id, first_name, last_name, student_number, program, year, email, password, profile_photo, cover_photo, bio, interests, phone, nationality, state, dob, created_at FROM " . $this->table_name . " WHERE email = :email LIMIT 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":email", $this->email);
        $stmt->execute();

        if($stmt->rowCount() > 0) {
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            // verify password
            if(password_verify($this->password, $row['password'])){
                $this->id = $row['id'];
                $this->first_name = $row['first_name'];
                $this->last_name = $row['last_name'];
                $this->program = $row['program'];
                $this->year = $row['year'];
                $this->email = $row['email'];
                $this->profile_photo = $row['profile_photo'];
                $this->cover_photo = $row['cover_photo'];
                $this->bio = $row['bio'];
                $this->phone = isset($row['phone']) ? $row['phone'] : null;
                $this->nationality = isset($row['nationality']) ? $row['nationality'] : null;
                $this->state = isset($row['state']) ? $row['state'] : null;
                $this->dob = isset($row['dob']) ? $row['dob'] : null;
                $this->interests = $row['interests'];
                return true;
            }
        }
        return false;
    }

    public function register() {
        // Check if user already exists
        $check_query = "SELECT id FROM " . $this->table_name . " 
                       WHERE (first_name = :first_name AND last_name = :last_name AND email = :email) 
                       OR student_number = :student_number";
        
        $check_stmt = $this->conn->prepare($check_query);
        $check_stmt->bindParam(":first_name", $this->first_name);
        $check_stmt->bindParam(":last_name", $this->last_name);
        $check_stmt->bindParam(":email", $this->email);
        $check_stmt->bindParam(":student_number", $this->student_number);
        $check_stmt->execute();

        if($check_stmt->rowCount() > 0) {
            return false; // User already exists
        }

        // Insert new user with secure password hashing
        $hashed = password_hash($this->password, PASSWORD_BCRYPT);
        $query = "INSERT INTO " . $this->table_name . " 
                 SET first_name=:first_name, last_name=:last_name, student_number=:student_number,
                     program=:program, year=:year, email=:email, password=:password,
                     created_at=NOW()";

        $stmt = $this->conn->prepare($query);

        $stmt->bindParam(":first_name", $this->first_name);
        $stmt->bindParam(":last_name", $this->last_name);
        $stmt->bindParam(":student_number", $this->student_number);
        $stmt->bindParam(":program", $this->program);
        $stmt->bindParam(":year", $this->year);
        $stmt->bindParam(":email", $this->email);
        $stmt->bindParam(":password", $hashed);

        if($stmt->execute()) {
            $this->id = $this->conn->lastInsertId();
            return true;
        }

        return false;
    }

    public function updateProfile() {
        $query = "UPDATE " . $this->table_name . " 
                 SET bio=:bio, interests=:interests, 
                     profile_photo=:profile_photo, cover_photo=:cover_photo,
                     phone=:phone, nationality=:nationality, state=:state, dob=:dob
                 WHERE id=:id";

        $stmt = $this->conn->prepare($query);

        $stmt->bindParam(":bio", $this->bio);
        $stmt->bindParam(":interests", $this->interests);
        $stmt->bindParam(":profile_photo", $this->profile_photo);
        $stmt->bindParam(":cover_photo", $this->cover_photo);
    $stmt->bindParam(":phone", $this->phone);
    $stmt->bindParam(":nationality", $this->nationality);
    $stmt->bindParam(":state", $this->state);
    $stmt->bindParam(":dob", $this->dob);
        $stmt->bindParam(":id", $this->id);

        if($stmt->execute()) {
            return true;
        }
        return false;
    }

    public function getProfile() {
     $query = "SELECT id, first_name, last_name, student_number, program, year, email,
                profile_photo, cover_photo, bio, interests, phone, nationality, state, dob, created_at
            FROM " . $this->table_name . " 
            WHERE id = :id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $this->id);
        $stmt->execute();

        if($stmt->rowCount() > 0) {
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            // populate object properties for callers
            $this->id = $row['id'];
            $this->first_name = $row['first_name'];
            $this->last_name = $row['last_name'];
            $this->student_number = $row['student_number'];
            $this->program = $row['program'];
            $this->year = $row['year'];
            $this->email = $row['email'];
            $this->profile_photo = $row['profile_photo'];
            $this->cover_photo = $row['cover_photo'];
            $this->bio = $row['bio'];
            $this->interests = $row['interests'];
            $this->phone = isset($row['phone']) ? $row['phone'] : null;
            $this->nationality = isset($row['nationality']) ? $row['nationality'] : null;
            $this->state = isset($row['state']) ? $row['state'] : null;
            $this->dob = isset($row['dob']) ? $row['dob'] : null;
            $this->created_at = $row['created_at'];
            return $row;
        }
        return false;
    }

    public function getAllUsers() {
        $query = "SELECT id, first_name, last_name, program, year, profile_photo 
                  FROM " . $this->table_name . " 
                  WHERE id != :id 
                  ORDER BY first_name";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $this->id);
        $stmt->execute();

        return $stmt;
    }
}
?>