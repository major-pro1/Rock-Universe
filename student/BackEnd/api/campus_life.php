<?php
// Simple Campus Life persistence endpoint
// Actions: save (POST JSON), load (GET), import (POST JSON), export (GET)

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

$storageDir = __DIR__ . '/../storage/campus_life';
if(!is_dir($storageDir)){
    @mkdir($storageDir, 0755, true);
}

function respond($data){ echo json_encode($data); exit; }

// Prefer session-based authentication when available
session_start();

$method = $_SERVER['REQUEST_METHOD'];
$body = null;
if($method === 'POST'){
    $raw = file_get_contents('php://input');
    $json = @json_decode($raw, true);
    if($json !== null) $body = $json;
    else $body = $_POST;
}

$action = null;
if(isset($_GET['action'])) $action = $_GET['action'];
if(!$action && is_array($body) && isset($body['action'])) $action = $body['action'];

// determine user id: prefer session, fall back to provided user_id for dev/testing
$user_id = null;
if(isset($_SESSION['user_id']) && $_SESSION['user_id']){
    $user_id = $_SESSION['user_id'];
} elseif(isset($_GET['user_id'])){
    $user_id = $_GET['user_id'];
} elseif(is_array($body) && isset($body['user_id'])){
    $user_id = $body['user_id'];
}

if(!$user_id) respond(['success'=>false, 'error'=>'missing_user_id_or_session']);

// sanitize user id to safe filename
$user_id = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $user_id);
$file = $storageDir . '/' . $user_id . '.json';

if($action === 'save'){
    if(!is_array($body) || !isset($body['data'])) respond(['success'=>false,'error'=>'missing_data']);
    $data = $body['data'];
    $encoded = json_encode($data, JSON_PRETTY_PRINT);
    if(file_put_contents($file, $encoded, LOCK_EX) !== false){
        respond(['success'=>true]);
    } else {
        respond(['success'=>false,'error'=>'write_failed']);
    }
}

if($action === 'load' || $action === 'export'){
    if(!file_exists($file)) respond(['success'=>false,'error'=>'not_found']);
    $raw = file_get_contents($file);
    $data = @json_decode($raw, true);
    respond(['success'=>true, 'data'=>$data]);
}

if($action === 'import'){
    if(!is_array($body) || !isset($body['data'])) respond(['success'=>false,'error'=>'missing_data']);
    $data = $body['data'];
    $encoded = json_encode($data, JSON_PRETTY_PRINT);
    if(file_put_contents($file, $encoded, LOCK_EX) !== false){
        respond(['success'=>true]);
    } else {
        respond(['success'=>false,'error'=>'write_failed']);
    }
}

respond(['success'=>false,'error'=>'unknown_action']);

?>
