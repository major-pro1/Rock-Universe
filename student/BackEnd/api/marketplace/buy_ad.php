<?php
include_once '../config/database.php';
include_once '../models/Marketplace.php';

session_start();
include_once '../helpers/security.php';

// CSRF
if(!verifyCsrf()){
    http_response_code(403);
    echo json_encode(["success"=>false, "message"=>"Invalid CSRF token"]);
    exit;
}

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

if(!isset($data->amount) || !isset($data->durationDays)){
    http_response_code(400);
    echo json_encode(["success"=>false, "message"=>"amount and durationDays required"]);
    exit;
}

$itemId = isset($data->itemId)?intval($data->itemId):null;
$amount = intval($data->amount);
$duration = intval($data->durationDays);
$marketingAccount = isset($data->marketingAccount)?$data->marketingAccount:'+260777217146';
$schoolAccount = isset($data->schoolAccount)?$data->schoolAccount:null;
$buyerId = $_SESSION['user_id'];

$result = $market->purchaseAd($itemId, $duration, $amount, $marketingAccount, $schoolAccount, $buyerId);
if($result){
    // In a real system here we'd call the payment provider and verify the payment
    echo json_encode(["success"=>true, "purchaseId"=>$result['id'], "marketingShare"=>$result['marketingShare'], "schoolShare"=>$result['schoolShare']]);
} else {
    http_response_code(500);
    echo json_encode(["success"=>false, "message"=>"Failed to record ad purchase"]);
}

?>
