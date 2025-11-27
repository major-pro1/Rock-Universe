<?php
require_once __DIR__ . '/../../config/database';
require_once __DIR__ . '/../helpers/security.php';

$db = (new Database())->getConnection();
session_start();
if(!isset($_SESSION['user_id']) || !isAdmin($db, $_SESSION['user_id'])){ http_response_code(403); echo json_encode(['success'=>false,'message'=>'Admin required']); exit; }

try{
    // basic counts
    $counts = [];
    $tables = ['users','posts','comments'];
    foreach($tables as $t){
        try{
            $r = $db->query("SELECT COUNT(*) as c FROM {$t}")->fetch(PDO::FETCH_ASSOC);
            $counts[$t] = intval($r['c']);
        }catch(Exception $e){ $counts[$t] = null; }
    }

    $mem = memory_get_usage(true);
    $peak = memory_get_peak_usage(true);
    $load = function_exists('sys_getloadavg') ? sys_getloadavg() : null;

    echo json_encode(['success'=>true,'counts'=>$counts,'memory'=>$mem,'peak_memory'=>$peak,'load'=>$load]);
}catch(Exception $e){ http_response_code(500); echo json_encode(['success'=>false,'message'=>$e->getMessage()]); }

?>
