<?php
require_once __DIR__ . '/../../config/database';
require_once __DIR__ . '/../helpers/security.php';

$db = (new Database())->getConnection();
session_start();
if(!isset($_SESSION['user_id']) || !isAdmin($db, $_SESSION['user_id'])){
    http_response_code(403);
    echo json_encode(['success'=>false,'message'=>'Admin required']); exit;
}

// list users with minimal profile info
try{
    $stmt = $db->prepare('SELECT id, first_name, last_name, email, program, year, profile_photo, created_at, IFNULL(is_suspended,0) as is_suspended FROM users ORDER BY created_at DESC');
    $stmt->execute();
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(['success'=>true,'users'=>$users]);
}catch(Exception $e){
    http_response_code(500);
    echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
}

?>
