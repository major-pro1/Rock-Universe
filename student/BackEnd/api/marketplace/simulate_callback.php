<?php
include_once '../config/database.php';
include_once '../models/Marketplace.php';
include_once '../helpers/security.php';

session_start();

// For simulation/demo only: require logged in user to call this and verify CSRF
if(!isset($_SESSION['user_id'])){
    http_response_code(401);
    echo json_encode(["success"=>false, "message"=>"Authentication required to simulate callback"]);
    exit;
}

if(!verifyCsrf()){
    http_response_code(403);
    echo json_encode(["success"=>false, "message"=>"Invalid CSRF token"]);
    exit;
}

$database = new Database();
$db = $database->getConnection();

$market = new Marketplace($db);

$data = json_decode(file_get_contents('php://input'));
if(!isset($data->purchaseId) || !isset($data->transactionId)){
    http_response_code(400);
    echo json_encode(["success"=>false, "message"=>"purchaseId and transactionId required"]);
    exit;
}

$purchaseId = intval($data->purchaseId);
$tx = trim($data->transactionId);

if($market->markPurchasePaid($purchaseId, $tx)){
    echo json_encode(["success"=>true]);
} else {
    http_response_code(500);
    echo json_encode(["success"=>false, "message"=>"Unable to mark purchase as paid"]);
}

?>
