<?php
include_once '../../config/database.php';
include_once '../../models/Comment.php';
include_once '../../helpers/security.php';

session_start();

$database = new Database();
$db = $database->getConnection();

$comment = new Comment($db);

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

if(!empty($data->post_id) && !empty($data->text)) {
    $comment->post_id = intval($data->post_id);
    $comment->user_id = $_SESSION['user_id'];
    $comment->text = sanitize($data->text);

    if($comment->create()) {
        http_response_code(201);
        echo json_encode(array(
            "success" => true,
            "message" => "Comment added successfully",
            "commentId" => $comment->id
        ));
    } else {
        http_response_code(500);
        echo json_encode(array("success" => false, "message" => "Unable to add comment"));
    }
} else {
    http_response_code(400);
    echo json_encode(array("success" => false, "message" => "Missing required fields"));
}
?>