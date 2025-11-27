<?php
include_once '../../config/database.php';
include_once '../../models/User.php';

$database = new Database();
$db = $database->getConnection();

$user = new User($db);

// Support both GET by id and session-based current user
if(!empty($_GET['id'])){
    $user->id = $_GET['id'];
} else {
    if(session_status() !== PHP_SESSION_ACTIVE) session_start();
    if(!empty($_SESSION['user_id'])){
        $user->id = $_SESSION['user_id'];
    } else {
        http_response_code(401);
        echo json_encode(array("success"=>false, "message"=>"Not authenticated"));
        exit;
    }
}

if($user->getProfile()) {
    http_response_code(200);
    echo json_encode(array(
        "success" => true,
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
    http_response_code(404);
    echo json_encode(array("success" => false, "message" => "User not found"));
}
?>