<?php
// Increment view/download counters for an item
header('Content-Type: application/json');
session_start();
$base = __DIR__ . '/../../storage/library';
$indexFile = $base . '/library_index.json';
if(!file_exists($indexFile)) { echo json_encode(['success'=>false,'message'=>'no index']); exit; }
$data = json_decode(file_get_contents($indexFile), true);
$body = json_decode(file_get_contents('php://input'), true);
if(!$body || !isset($body['id']) || !isset($body['action'])){ http_response_code(400); echo json_encode(['success'=>false,'message'=>'missing params']); exit; }
$id = $body['id'];
$action = $body['action'];
if(!isset($data[$id])){ http_response_code(404); echo json_encode(['success'=>false,'message'=>'item not found']); exit; }
if($action==='view') $data[$id]['views'] = ($data[$id]['views'] ?? 0) + 1;
elseif($action==='download') $data[$id]['downloads'] = ($data[$id]['downloads'] ?? 0) + 1;
else { http_response_code(400); echo json_encode(['success'=>false,'message'=>'invalid action']); exit; }
file_put_contents($indexFile, json_encode($data, JSON_PRETTY_PRINT));
echo json_encode(['success'=>true,'item'=>$data[$id]]);
?>
