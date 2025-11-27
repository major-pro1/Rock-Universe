<?php
// Airtel webhook template: verifies HMAC-SHA256 signature if provided in X-Signature header
include_once '../config/database.php';
include_once '../models/Marketplace.php';
include_once '../models/AdminSettings.php';

$database = new Database();
$db = $database->getConnection();
$settings = new AdminSettings($db);
$s = $settings->get();
$secret = isset($s['airtel_secret']) ? $s['airtel_secret'] : null;

$raw = file_get_contents('php://input');
$headers = function_exists('getallheaders') ? getallheaders() : [];
$sig = isset($headers['X-Signature']) ? $headers['X-Signature'] : (isset($headers['x-signature']) ? $headers['x-signature'] : null);

if($secret && $sig){
    $calc = hash_hmac('sha256', $raw, $secret);
    if(!hash_equals($calc, $sig)){
        http_response_code(403);
        echo json_encode(["success"=>false, "message"=>"Invalid signature"]);
        exit;
    }
}

$payload = json_decode($raw);
// expected payload (provider-specific) should include purchaseId and transactionId
if(!$payload || (!isset($payload->purchaseId) && !isset($payload->transactionId))){
    // allow flexible mapping: some providers send external reference and amount. We keep it simple for template.
    http_response_code(400);
    echo json_encode(["success"=>false, "message"=>"Invalid payload"]);
    exit;
}

$purchaseId = isset($payload->purchaseId) ? intval($payload->purchaseId) : (isset($payload->reference) ? intval($payload->reference) : null);
$tx = isset($payload->transactionId) ? trim($payload->transactionId) : (isset($payload->transaction) ? trim($payload->transaction) : null);

if(!$purchaseId || !$tx){
    http_response_code(400);
    echo json_encode(["success"=>false, "message"=>"purchaseId and transactionId required"]);
    exit;
}

$market = new Marketplace($db);
if($market->markPurchasePaid($purchaseId, $tx)){
    echo json_encode(["success"=>true]);
} else {
    http_response_code(500);
    echo json_encode(["success"=>false, "message"=>"Unable to mark purchase as paid"]);
}

?>
