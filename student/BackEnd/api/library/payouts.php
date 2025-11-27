<?php
// Compute payouts for a given uploader based on simple rules:
// K50 per 1000 views, K100 per 1000 downloads (totals)
header('Content-Type: application/json');
$base = __DIR__ . '/../../storage/library';
$indexFile = $base . '/library_index.json';
if(!file_exists($indexFile)) { echo json_encode(['success'=>false,'message'=>'no index']); exit; }
$data = json_decode(file_get_contents($indexFile), true);
$body = json_decode(file_get_contents('php://input'), true);
$user = $body['user_id'] ?? null;
if(!$user){ http_response_code(400); echo json_encode(['success'=>false,'message'=>'missing user_id']); exit; }
$views=0; $downloads=0;
foreach($data as $it){ if(isset($it['uploader_id']) && $it['uploader_id']==$user){ $views += ($it['views'] ?? 0); $downloads += ($it['downloads'] ?? 0); } }
$pay = floor($views/1000) * 50 + floor($downloads/1000) * 100;
echo json_encode(['success'=>true,'user_id'=>$user,'views'=>$views,'downloads'=>$downloads,'payout_k'=>$pay]);
?>
