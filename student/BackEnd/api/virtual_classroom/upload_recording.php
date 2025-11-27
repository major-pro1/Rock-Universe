<?php
// Accepts multipart/form-data upload of recording blobs and stores them under storage/virtual_classroom
session_start();
header('Content-Type: application/json');
include_once __DIR__ . '/../config/database.php';

if(!isset($_SESSION['user_id'])){
    http_response_code(401);
    echo json_encode(['success'=>false,'message'=>'Not authenticated']);
    exit;
}

$baseDir = __DIR__ . '/../../storage/virtual_classroom';
if(!file_exists($baseDir)) mkdir($baseDir, 0755, true);

if(empty($_FILES['recording'])){
    http_response_code(400);
    echo json_encode(['success'=>false,'message'=>'No file uploaded']);
    exit;
}

$f = $_FILES['recording'];
$ext = pathinfo($f['name'], PATHINFO_EXTENSION) ?: 'webm';
$target = $baseDir . '/' . time() . '_' . bin2hex(random_bytes(6)) . '.' . $ext;

if(move_uploaded_file($f['tmp_name'], $target)){
    // attempt to record metadata in DB (if available)
    try{
        $db = (new Database())->getConnection();
        $sql = "CREATE TABLE IF NOT EXISTS `virtual_classroom_recordings` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `user_id` INT DEFAULT NULL,
            `room` VARCHAR(255) DEFAULT NULL,
            `filename` VARCHAR(255) DEFAULT NULL,
            `path` VARCHAR(1024) DEFAULT NULL,
            `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
        $db->exec($sql);
        $stmt = $db->prepare('INSERT INTO virtual_classroom_recordings (user_id, room, filename, path) VALUES (:user_id, :room, :filename, :path)');
        $uid = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
        $room = isset($_POST['room']) ? $_POST['room'] : null;
        $fname = basename($target);
        $rel = str_replace($_SERVER['DOCUMENT_ROOT'], '', realpath($target));
        $stmt->bindParam(':user_id', $uid);
        $stmt->bindParam(':room', $room);
        $stmt->bindParam(':filename', $fname);
        $stmt->bindParam(':path', $rel);
        $stmt->execute();
    }catch(Exception $e){ /* ignore metadata failure */ }

    echo json_encode(['success'=>true,'path'=>str_replace($_SERVER['DOCUMENT_ROOT'],'',realpath($target)),'filename'=>basename($target)]);
} else {
    http_response_code(500);
    echo json_encode(['success'=>false,'message'=>'Failed to save file']);
}

?>
