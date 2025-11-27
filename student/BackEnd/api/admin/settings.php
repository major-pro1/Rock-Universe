<?php
include_once '../config/database.php';
include_once '../models/AdminSettings.php';

$database = new Database();
$db = $database->getConnection();

$settings = new AdminSettings($db);

$method = $_SERVER['REQUEST_METHOD'];
if($method === 'GET'){
    $data = $settings->get();
    echo json_encode(["success"=>true, "settings"=>$data]);
    exit;
}

$input = json_decode(file_get_contents('php://input'));
$school = isset($input->schoolAccount)?$input->schoolAccount:null;
$marketing = isset($input->marketingAccount)?$input->marketingAccount:null;
$airtel = isset($input->airtelSecret)?$input->airtelSecret:null;
$mtn = isset($input->mtnSecret)?$input->mtnSecret:null;

// Require admin to update settings
session_start();
include_once '../helpers/security.php';
$database = new Database();
$db = $database->getConnection();
if(!isset($_SESSION['user_id']) || !isAdmin($db, $_SESSION['user_id'])){
    http_response_code(403);
    echo json_encode(["success"=>false, "message"=>"Admin access required"]);
    exit;
}

if($settings->save($school, $marketing, $airtel, $mtn)){
    echo json_encode(["success"=>true]);
} else {
    http_response_code(500);
    echo json_encode(["success"=>false, "message"=>"Failed to save settings"]);
}

?>
