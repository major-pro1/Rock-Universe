<?php
include_once '../../config/database.php';
include_once '../../models/Reaction.php';
include_once '../../helpers/security.php';

session_start();

$database = new Database();
$db = $database->getConnection();

$reaction = new Reaction($db);

$data = json_decode(file_get_contents("php://input"));

// require logged-in user
if(!isset($_SESSION['user_id'])){
    http_response_code(401);
    echo json_encode(["success"=>false, "message"=>"Authentication required"]);
    exit;
}

// CSRF
if(!verifyCsrf()){
    http_response_code(403);
    echo json_encode(["success"=>false, "message"=>"Invalid CSRF token"]);
    exit;
}

if(!empty($data->post_id) && !empty($data->reaction_type)) {
    $reaction->post_id = intval($data->post_id);
    $reaction->user_id = $_SESSION['user_id'];
    $reaction->reaction_type = sanitize($data->reaction_type);

    if($reaction->react()) {
        http_response_code(200);
        echo json_encode(array(
            "success" => true,
            "message" => "Reaction added successfully"
        ));
    } else {
        http_response_code(500);
        echo json_encode(array("success" => false, "message" => "Unable to add reaction"));
    }
} else {
    http_response_code(400);
    echo json_encode(array("success" => false, "message" => "Missing required fields"));
}
?>