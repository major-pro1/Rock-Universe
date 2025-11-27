<?php
header('Content-Type: application/json');
session_start();
include_once __DIR__ . '/../../config/database.php';

$db = (new Database())->getConnection();

// ensure table exists (same schema used by upload)
$sql = "CREATE TABLE IF NOT EXISTS `virtual_classroom_recordings` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT DEFAULT NULL,
    `room` VARCHAR(255) DEFAULT NULL,
    `filename` VARCHAR(255) DEFAULT NULL,
    `path` VARCHAR(1024) DEFAULT NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
$db->exec($sql);

$method = $_SERVER['REQUEST_METHOD'];
if($method === 'GET'){
    $room = isset($_GET['room']) ? $_GET['room'] : null;
    if($room){
        $stmt = $db->prepare('SELECT id, user_id, room, filename, path, created_at FROM virtual_classroom_recordings WHERE room = :room ORDER BY created_at DESC');
        $stmt->bindParam(':room', $room);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['success'=>true,'recordings'=>$rows]);
        exit;
    }
    $stmt = $db->prepare('SELECT id, user_id, room, filename, path, created_at FROM virtual_classroom_recordings ORDER BY created_at DESC LIMIT 100');
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(['success'=>true,'recordings'=>$rows]);
    exit;
}

http_response_code(405); echo json_encode(['success'=>false,'message'=>'Method not allowed']);

?>
