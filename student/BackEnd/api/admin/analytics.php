<?php
include_once '../config/database.php';
include_once '../helpers/security.php';
session_start();

$database = new Database();
$db = $database->getConnection();

if(!isset($_SESSION['user_id']) || !isAdmin($db, $_SESSION['user_id'])){ http_response_code(403); echo json_encode(['success'=>false,'message'=>'Admin required']); exit; }

$counts = [];
$tables = ['users','tutors','market_items','ad_purchases','tutor_sessions'];
foreach($tables as $t){
    try{ $stmt = $db->prepare("SELECT COUNT(*) as c FROM `{$t}`"); $stmt->execute(); $r = $stmt->fetch(PDO::FETCH_ASSOC); $counts[$t] = intval($r['c']); } catch(Exception $e){ $counts[$t] = 0; }
}

// basic revenue from ad_purchases if columns exist
try{
  $stmt = $db->prepare("SELECT SUM(amount) as total FROM ad_purchases WHERE paid = 1"); $stmt->execute(); $r = $stmt->fetch(PDO::FETCH_ASSOC); $revenue = floatval($r['total'] ?: 0);
}catch(Exception $e){ $revenue = 0; }

echo json_encode(['success'=>true,'counts'=>$counts,'revenue'=>$revenue]);

?>
