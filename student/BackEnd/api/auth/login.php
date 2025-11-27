<?php
include_once '../../config/database.php';
include_once '../../models/User.php';

// ensure Database class is loaded (load config and provide a minimal fallback)
if (!class_exists('Database')) {
    // try to include config file (relative to this script)
    @include_once __DIR__ . '/../../config/database.php';
    // fallback minimal Database implementation if still not defined
    if (!class_exists('Database')) {
        class Database {
            private $host = '127.0.0.1';
            private $db_name = 'database';
            private $username = 'root';
            private $password = '';
            public $conn;
            public function getConnection() {
                $this->conn = null;
                try {
                    $this->conn = new PDO("mysql:host={$this->host};dbname={$this->db_name};charset=utf8mb4", $this->username, $this->password);
                    $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                } catch (PDOException $e) {
                    http_response_code(500);
                    echo json_encode(["success" => false, "message" => "Database connection error"]);
                    exit;
                }
                return $this->conn;
            }
        }
    }
}
$database = new Database();
$db = $database->getConnection();

$user = new User($db);

$data = json_decode(file_get_contents("php://input"));

// Accept simple login: email + password. Older validation required many
// fields and prevented normal login flows. We accept email/password here
// and let the User model verify credentials.
if(!empty($data->email) && !empty($data->password)) {
    $user->email = $data->email;
    $user->password = $data->password;

    if($user->login()) {
        // start session and store user id
        if(session_status() !== PHP_SESSION_ACTIVE) session_start();
        $_SESSION['user_id'] = $user->id;
        // generate and store CSRF token for subsequent requests
        if(!isset($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
        // return token and user data
        http_response_code(200);
        echo json_encode(array(
            "success" => true,
            "message" => "Login successful",
            "token" => bin2hex(random_bytes(16)),
            "csrfToken" => $_SESSION['csrf_token'],
            "user" => array(
                "id" => $user->id,
                "firstName" => $user->first_name,
                "lastName" => $user->last_name,
                "program" => $user->program,
                "year" => $user->year,
                "email" => $user->email,
                "profilePhoto" => $user->profile_photo,
                "coverPhoto" => $user->cover_photo,
                "bio" => $user->bio,
                "interests" => $user->interests
            )
        ));
    } else {
        http_response_code(401);
        echo json_encode(array("success" => false, "message" => "Invalid credentials"));
    }
} else {
    http_response_code(400);
    echo json_encode(array("success" => false, "message" => "Missing required fields (email, password)"));
}
?>