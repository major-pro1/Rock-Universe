<?php
header('Content-Type: application/json');
session_start();
include_once __DIR__ . '/../../config/database.php';

$db = (new Database())->getConnection();

// ensure table exists
$sql = "CREATE TABLE IF NOT EXISTS `virtual_classroom_messages` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `room` VARCHAR(255) NOT NULL,
    `user_id` INT DEFAULT NULL,
    `user_name` VARCHAR(255) DEFAULT NULL,
    `message` TEXT NOT NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
$db->exec($sql);

$method = $_SERVER['REQUEST_METHOD'];
if($method === 'GET'){
    $room = isset($_GET['room']) ? $_GET['room'] : 'classroom-1';
    $stmt = $db->prepare('SELECT id, room, user_id, user_name, message, created_at FROM virtual_classroom_messages WHERE room = :room ORDER BY created_at ASC LIMIT 1000');
    $stmt->bindParam(':room', $room);
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(['success'=>true,'messages'=>$rows]);
    exit;
}

if($method === 'POST'){
    // require session user
    if(!isset($_SESSION['user_id'])){ http_response_code(401); echo json_encode(['success'=>false,'message'=>'Not authenticated']); exit; }
    $data = json_decode(file_get_contents('php://input'), true);
    if(empty($data['message'])){ http_response_code(400); echo json_encode(['success'=>false,'message'=>'Message required']); exit; }
    $room = isset($data['room']) ? $data['room'] : 'classroom-1';
    $user_id = $_SESSION['user_id'];
    $user_name = isset($_SESSION['user_name']) ? $_SESSION['user_name'] : null;

    $stmt = $db->prepare('INSERT INTO virtual_classroom_messages (room, user_id, user_name, message) VALUES (:room, :user_id, :user_name, :message)');
    $stmt->bindParam(':room', $room);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->bindParam(':user_name', $user_name);
    $stmt->bindParam(':message', $data['message']);
    if($stmt->execute()){
        echo json_encode(['success'=>true,'id'=>$db->lastInsertId(),'room'=>$room,'user_id'=>$user_id,'user_name'=>$user_name,'message'=>$data['message']]);
        exit;
    }
    http_response_code(500); echo json_encode(['success'=>false,'message'=>'Failed to save message']);
    exit;
}

http_response_code(405);
echo json_encode(['success'=>false,'message'=>'Method not allowed']);

?>
