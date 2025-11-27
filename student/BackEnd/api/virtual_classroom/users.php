<?php
header('Content-Type: application/json');
session_start();
include_once __DIR__ . '/../../config/database.php';
include_once __DIR__ . '/../../models/user.php';

$database = new Database();
$db = $database->getConnection();

$userModel = new User($db);

// Require authentication
if(!isset($_SESSION['user_id'])){
    http_response_code(401);
    echo json_encode(['success'=>false,'message'=>'Not authenticated']);
    exit;
}

$userModel->id = $_SESSION['user_id'];
$stmt = $userModel->getAllUsers();
$users = [];
while($row = $stmt->fetch(PDO::FETCH_ASSOC)){
    $users[] = [
        'id' => $row['id'],
        'firstName' => $row['first_name'],
        'lastName' => $row['last_name'],
        'program' => $row['program'],
        'year' => $row['year'],
        'profilePhoto' => $row['profile_photo']
    ];
}

echo json_encode(['success'=>true,'users'=>$users]);
?>
