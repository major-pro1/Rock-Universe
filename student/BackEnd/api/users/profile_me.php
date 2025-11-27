<?php
include_once '../../config/database.php';
include_once '../../models/User.php';

$database = new Database();
$db = $database->getConnection();

$user = new User($db);

if(session_status() !== PHP_SESSION_ACTIVE) session_start();
if(empty($_SESSION['user_id'])){
    http_response_code(401);
    echo json_encode(array('success'=>false,'message'=>'Not authenticated'));
    exit;
}

$user->id = $_SESSION['user_id'];
if($user->getProfile()){
    http_response_code(200);
    echo json_encode(array('success'=>true,'user'=>array(
        'id'=>$user->id,
        'firstName'=>$user->first_name,
        'lastName'=>$user->last_name,
        'program'=>$user->program,
        'year'=>$user->year,
        'email'=>$user->email,
        'profilePhoto'=>$user->profile_photo,
        'coverPhoto'=>$user->cover_photo,
            'bio'=>$user->bio,
            'interests'=>$user->interests,
            'phone'=>$user->phone ?? null,
            'nationality'=>$user->nationality ?? null,
            'state'=>$user->state ?? null,
            'dob'=>$user->dob ?? null
    )));
} else {
    http_response_code(404);
    echo json_encode(array('success'=>false,'message'=>'User not found'));
}
?>
