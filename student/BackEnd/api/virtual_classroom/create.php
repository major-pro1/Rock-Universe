<?php
include_once '../config/database.php';
include_once '../models/VirtualClassroom.php';
include_once '../helpers/security.php';

session_start();

$database = new Database();
$db = $database->getConnection();

$vc = new VirtualClassroom($db);

$data = json_decode(file_get_contents('php://input'));

// require authenticated user
if(!isset($_SESSION['user_id'])){
    http_response_code(401);
    echo json_encode(["success"=>false, "message"=>"Authentication required"]);
    exit;
}

// CSRF protection
if(!verifyCsrf()){
    http_response_code(403);
    echo json_encode(["success"=>false, "message"=>"Invalid CSRF token"]);
    exit;
}

if(empty($data->title)) {
    http_response_code(400);
    echo json_encode(["success"=>false, "message"=>"Title is required"]);
    exit;
}

$vc->title = $data->title;
$vc->subject = isset($data->subject) ? $data->subject : null;
$vc->schedule = isset($data->schedule) ? $data->schedule : null;
$vc->created_by = $_SESSION['user_id'];

if($vc->create()) {
    http_response_code(201);
    echo json_encode(["success"=>true, "id"=>$vc->id]);
} else {
    http_response_code(500);
    echo json_encode(["success"=>false, "message"=>"Failed to create classroom"]);
}

?>
