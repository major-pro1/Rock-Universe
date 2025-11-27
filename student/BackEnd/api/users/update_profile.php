<?php
include_once '../../config/database.php';
include_once '../../models/User.php';

$database = new Database();
$db = $database->getConnection();

$user = new User($db);

// Accept JSON body. If id is missing, use authenticated session user.
$data = json_decode(file_get_contents("php://input"));
if(session_status() !== PHP_SESSION_ACTIVE) session_start();

$userId = $data->id ?? null;
if(empty($userId) && isset($_SESSION['user_id'])){
    $userId = $_SESSION['user_id'];
}

// allow empty bio/interests (defaults)
$bio = isset($data->bio) ? $data->bio : '';
$interests = isset($data->interests) ? $data->interests : '';
$profilePhoto = isset($data->profilePhoto) ? $data->profilePhoto : '';
$coverPhoto = isset($data->coverPhoto) ? $data->coverPhoto : '';
// new fields
$phone = isset($data->phone) ? $data->phone : '';
$nationality = isset($data->nationality) ? $data->nationality : '';
$state = isset($data->state) ? $data->state : '';
$dob = isset($data->dob) ? $data->dob : null; // expect YYYY-MM-DD or null

if(empty($userId)){
    http_response_code(401);
    echo json_encode(array("success" => false, "message" => "Not authenticated or missing id"));
    exit;
}

$user->id = $userId;
$user->bio = $bio;
$user->interests = $interests;
$user->profile_photo = $profilePhoto;
$user->cover_photo = $coverPhoto;
// set new fields
$user->phone = $phone;
$user->nationality = $nationality;
$user->state = $state;
$user->dob = $dob;

if($user->updateProfile()) {
    http_response_code(200);
    echo json_encode(array(
        "success" => true,
        "message" => "Profile updated successfully"
    ));
} else {
    http_response_code(500);
    echo json_encode(array("success" => false, "message" => "Unable to update profile"));
}
?>