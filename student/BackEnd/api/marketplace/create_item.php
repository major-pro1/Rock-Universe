<?php
include_once '../config/database.php';
include_once '../models/Marketplace.php';
include_once '../helpers/security.php';

session_start();

$database = new Database();
$db = $database->getConnection();

$market = new Marketplace($db);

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

// sanitize inputs
$title = isset($data->title) ? sanitize($data->title) : '';
$price = isset($data->price) ? intval($data->price) : 0;
$desc = isset($data->desc) ? sanitize($data->desc) : null;

if(empty($title)){
    http_response_code(400);
    echo json_encode(["success"=>false, "message"=>"Title required"]);
    exit;
}
$id = $market->createItem($title, $price, $desc);
if($id){
    echo json_encode(["success"=>true, "id"=>$id]);
} else {
    http_response_code(500);
    echo json_encode(["success"=>false, "message"=>"Failed to create item"]);
}

?>
