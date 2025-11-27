<?php
require_once __DIR__ . '/../../config/database';
require_once __DIR__ . '/../helpers/security.php';

$db = (new Database())->getConnection();
session_start();
if(!isset($_SESSION['user_id']) || !isAdmin($db, $_SESSION['user_id'])){ http_response_code(403); echo json_encode(['success'=>false,'message'=>'Admin required']); exit; }
if($_SERVER['REQUEST_METHOD'] !== 'POST'){ http_response_code(405); echo json_encode(['success'=>false,'message'=>'POST required']); exit; }
if(!verifyCsrf()){ http_response_code(403); echo json_encode(['success'=>false,'message'=>'Invalid CSRF token']); exit; }

$input = json_decode(file_get_contents('php://input'), true);
$userId = isset($input['userId']) ? intval($input['userId']) : 0;
$suspend = isset($input['suspend']) ? (bool)$input['suspend'] : false;
try{
    // add column if missing
    try{ $db->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS is_suspended TINYINT(1) DEFAULT 0"); } catch(Exception $e){}
    $q = $db->prepare('UPDATE users SET is_suspended = :s WHERE id = :id');
    $s = $suspend ? 1 : 0;
    $q->bindParam(':s', $s);
    $q->bindParam(':id', $userId);
    $q->execute();
    echo json_encode(['success'=>true]);
}catch(Exception $e){ http_response_code(500); echo json_encode(['success'=>false,'message'=>$e->getMessage()]); }

?>
