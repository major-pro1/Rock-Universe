<?php
include_once '../config/database.php';
include_once '../models/CoursePlanner.php';
include_once '../helpers/security.php';

session_start();

$database = new Database();
$db = $database->getConnection();

$planner = new CoursePlanner($db);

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

if(empty($data->code)) {
    http_response_code(400);
    echo json_encode(["success"=>false, "message"=>"Course code is required"]);
    exit;
}

$semester = isset($data->semester) ? $data->semester : null;
$code = $data->code;
$credits = isset($data->credits) ? intval($data->credits) : 0;

if($planner->addCourse($semester, $code, $credits)) {
    echo json_encode(["success"=>true]);
} else {
    http_response_code(500);
    echo json_encode(["success"=>false, "message"=>"Unable to add course"]);
}

?>
