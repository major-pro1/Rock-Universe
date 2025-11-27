<?php
require_once __DIR__ . '/../../config/database';
require_once __DIR__ . '/../helpers/security.php';

$db = (new Database())->getConnection();
session_start();
if(!isset($_SESSION['user_id'])){ http_response_code(403); echo json_encode(['success'=>false,'message'=>'Login required']); exit; }

try{
    // ensure table
    try{ $db->exec("CREATE TABLE IF NOT EXISTS voice_notes (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        filename VARCHAR(255) NOT NULL,
        transcript TEXT DEFAULT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8"); }catch(Exception $e){}

    $q = $db->prepare('SELECT id, filename, transcript, created_at FROM voice_notes WHERE user_id = :uid ORDER BY created_at DESC');
    $q->bindParam(':uid', $_SESSION['user_id']);
    $q->execute();
    $notes = $q->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(['success'=>true,'notes'=>$notes]);
}catch(Exception $e){ http_response_code(500); echo json_encode(['success'=>false,'message'=>$e->getMessage()]); }

?>
