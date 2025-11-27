<?php
include_once '../../config/database.php';
include_once '../../models/Post.php';
include_once '../../helpers/security.php';

session_start();

$database = new Database();
$db = $database->getConnection();

$post = new Post($db);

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

if((!empty($data->content) || !empty($data->media))) {
    $post->user_id = $_SESSION['user_id'];
    $post->content = isset($data->content) ? sanitize($data->content) : '';
    $post->media = isset($data->media) ? sanitize($data->media) : '';
    $post->media_type = isset($data->mediaType) ? sanitize($data->mediaType) : null;
    $post->type = isset($data->type) ? sanitize($data->type) : 'text';

    if($post->create()) {
        http_response_code(201);
        echo json_encode(array(
            "success" => true,
            "message" => "Post created successfully",
            "postId" => $post->id
        ));
    } else {
        http_response_code(500);
        echo json_encode(array("success" => false, "message" => "Unable to create post"));
    }
} else {
    http_response_code(400);
    echo json_encode(array("success" => false, "message" => "Missing required fields"));
}
?>