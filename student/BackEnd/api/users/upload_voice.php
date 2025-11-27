<?php
require_once __DIR__ . '/../../config/database';
require_once __DIR__ . '/../helpers/security.php';

$db = (new Database())->getConnection();
session_start();
if(!isset($_SESSION['user_id'])){ http_response_code(403); echo json_encode(['success'=>false,'message'=>'Login required']); exit; }
if($_SERVER['REQUEST_METHOD'] !== 'POST'){ http_response_code(405); echo json_encode(['success'=>false,'message'=>'POST required']); exit; }
if(!verifyCsrf()){ http_response_code(403); echo json_encode(['success'=>false,'message'=>'Invalid CSRF token']); exit; }

if(!isset($_FILES['voice'])){ http_response_code(400); echo json_encode(['success'=>false,'message'=>'No file uploaded']); exit; }

$uploaddir = __DIR__ . '/../../storage/voice_notes/';
if(!is_dir($uploaddir)) mkdir($uploaddir,0755,true);
$file = $_FILES['voice'];
$ext = pathinfo($file['name'], PATHINFO_EXTENSION);
$filename = 'voice_' . time() . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
$target = $uploaddir . $filename;
if(!move_uploaded_file($file['tmp_name'], $target)){
    http_response_code(500); echo json_encode(['success'=>false,'message'=>'Failed to save file']); exit;
}

// create table if missing
try{
    $db->exec("CREATE TABLE IF NOT EXISTS voice_notes (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        filename VARCHAR(255) NOT NULL,
        transcript TEXT DEFAULT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8");
}catch(Exception $e){}

try{
    $q = $db->prepare('INSERT INTO voice_notes (user_id, filename) VALUES (:uid, :fn)');
    $q->bindParam(':uid', $_SESSION['user_id']);
    $q->bindParam(':fn', $filename);
    $q->execute();
    echo json_encode(['success'=>true,'filename'=>$filename]);
}catch(Exception $e){ http_response_code(500); echo json_encode(['success'=>false,'message'=>$e->getMessage()]); }

?>
