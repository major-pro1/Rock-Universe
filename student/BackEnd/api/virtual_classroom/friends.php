<?php
header('Content-Type: application/json');
session_start();
include_once __DIR__ . '/../../config/database.php';
include_once __DIR__ . '/../../models/friend.php';

$database = new Database();
$db = $database->getConnection();

$friendModel = new Friend($db);

if(!isset($_SESSION['user_id'])){
    http_response_code(401);
    echo json_encode(['success'=>false,'message'=>'Not authenticated']);
    exit;
}

$friendModel->user_id = $_SESSION['user_id'];
$stmt = $friendModel->getUserFriends();
$friends = [];
while($row = $stmt->fetch(PDO::FETCH_ASSOC)){
    $friends[] = [
        'id' => $row['id'],
        'firstName' => $row['first_name'],
        'lastName' => $row['last_name'],
        'program' => $row['program'],
        'year' => $row['year'],
        'profilePhoto' => $row['profile_photo']
    ];
}

echo json_encode(['success'=>true,'friends'=>$friends]);

?>
