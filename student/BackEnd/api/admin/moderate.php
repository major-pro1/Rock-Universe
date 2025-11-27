<?php
require_once __DIR__ . '/../../config/database';
require_once __DIR__ . '/../helpers/security.php';

$db = (new Database())->getConnection();
session_start();
if(!isset($_SESSION['user_id']) || !isAdmin($db, $_SESSION['user_id'])){ http_response_code(403); echo json_encode(['success'=>false,'message'=>'Admin required']); exit; }
if($_SERVER['REQUEST_METHOD'] !== 'POST'){ http_response_code(405); echo json_encode(['success'=>false,'message'=>'POST required']); exit; }
if(!verifyCsrf()){ http_response_code(403); echo json_encode(['success'=>false,'message'=>'Invalid CSRF token']); exit; }

$input = json_decode(file_get_contents('php://input'), true);
$reportId = isset($input['reportId']) ? intval($input['reportId']) : 0;
$action = isset($input['action']) ? $input['action'] : '';

try{
    if(!$reportId) throw new Exception('reportId required');
    // mark report resolved and optionally take action
    if(in_array($action, ['dismiss','resolve'])){
        $q = $db->prepare('UPDATE reports SET status = :s WHERE id = :id');
        $s = 'resolved'; $q->bindParam(':s',$s); $q->bindParam(':id',$reportId); $q->execute();
        echo json_encode(['success'=>true]); exit;
    }
    if($action === 'suspend_user' && isset($input['targetUserId'])){
        $userId = intval($input['targetUserId']);
        $db->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS is_suspended TINYINT(1) DEFAULT 0");
        $q = $db->prepare('UPDATE users SET is_suspended = 1 WHERE id = :id'); $q->bindParam(':id',$userId); $q->execute();
        $q2 = $db->prepare('UPDATE reports SET status = :s WHERE id = :id'); $s='resolved'; $q2->bindParam(':s',$s); $q2->bindParam(':id',$reportId); $q2->execute();
        echo json_encode(['success'=>true]); exit;
    }
    if($action === 'remove_post' && isset($input['targetPostId'])){
        $postId = intval($input['targetPostId']);
        try{
            // attempt to delete post
            $q = $db->prepare('DELETE FROM posts WHERE id = :id');
            $q->bindParam(':id', $postId);
            $q->execute();
            // mark report resolved
            $q2 = $db->prepare('UPDATE reports SET status = :s WHERE id = :id'); $s='resolved'; $q2->bindParam(':s',$s); $q2->bindParam(':id',$reportId); $q2->execute();
            echo json_encode(['success'=>true]); exit;
        }catch(Exception $e){ throw $e; }
    }
    // other actions could be added (remove_post, ban_user)
    throw new Exception('unknown action');
}catch(Exception $e){ http_response_code(400); echo json_encode(['success'=>false,'message'=>$e->getMessage()]); }

?>
