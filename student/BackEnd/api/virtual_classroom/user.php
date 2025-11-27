<?php
header('Content-Type: application/json');
session_start();
include_once __DIR__ . '/../../config/database.php';
include_once __DIR__ . '/../../models/user.php';

$database = new Database();
$db = $database->getConnection();

$userModel = new User($db);

if(!isset($_SESSION['user_id'])){
    http_response_code(401);
    echo json_encode(['success'=>false,'message'=>'Not authenticated']);
    exit;
}

$userModel->id = $_SESSION['user_id'];
$profile = $userModel->getProfile();
if(!$profile){
    http_response_code(404);
    echo json_encode(['success'=>false,'message'=>'User not found']);
    exit;
}

// return normalized user object
echo json_encode(['success'=>true,'user'=>[
    'id'=>$profile['id'],
    'firstName'=>$profile['first_name'],
    'lastName'=>$profile['last_name'],
    'studentNumber'=>$profile['student_number'],
    'program'=>$profile['program'],
    'year'=>$profile['year'],
    'email'=>$profile['email'],
    'profilePhoto'=>$profile['profile_photo'],
    'coverPhoto'=>$profile['cover_photo'],
    'bio'=>$profile['bio'],
    'phone'=>$profile['phone'],
    'nationality'=>$profile['nationality'],
    'state'=>$profile['state']
]]);

?>
