<?php
include_once '../config/database.php';
include_once '../models/Tutor.php';
include_once '../helpers/security.php';

session_start();

$database = new Database();
$db = $database->getConnection();

$model = new Tutor($db);

$data = json_decode(file_get_contents('php://input'));

// require authenticated user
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

// sanitize
$name = isset($data->name) ? sanitize($data->name) : '';
$subject = isset($data->subject) ? sanitize($data->subject) : '';
$rate = isset($data->rate) ? intval($data->rate) : 0;

if(empty($name) || empty($subject)) {
    http_response_code(400);
    echo json_encode(["success"=>false, "message"=>"Name and subject are required"]);
    exit;
}

if($model->create($name, $subject, $rate)) {
    echo json_encode(["success"=>true]);
} else {
    http_response_code(500);
    echo json_encode(["success"=>false, "message"=>"Failed to create tutor profile"]);
}

?>
