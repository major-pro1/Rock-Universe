<?php
header('Content-Type: application/json');
include_once '../../config/database.php';
include_once '../../models/User.php';

if(session_status() !== PHP_SESSION_ACTIVE) session_start();
if(empty($_SESSION['user_id'])){
    http_response_code(401);
    echo json_encode(array('success'=>false,'message'=>'Not authenticated'));
    exit;
}

// CSRF protection: token can be sent via header X-CSRF-Token or form field 'csrf'
$csrfHeader = isset(getallheaders()['X-CSRF-Token']) ? getallheaders()['X-CSRF-Token'] : null;
$csrfField = isset($_POST['csrf']) ? $_POST['csrf'] : null;
$token = $csrfHeader ?: $csrfField;
if(empty($token) || !isset($_SESSION['csrf_token']) || $token !== $_SESSION['csrf_token']){
    http_response_code(403);
    echo json_encode(array('success'=>false,'message'=>'Invalid CSRF token'));
    exit;
}

$type = isset($_POST['type']) ? $_POST['type'] : null; // 'profile' or 'cover'
if(empty($type) || !in_array($type, ['profile','cover'])){
    http_response_code(400);
    echo json_encode(array('success'=>false,'message'=>'Missing or invalid type'));
    exit;
}

if(!isset($_FILES['photo']) || $_FILES['photo']['error'] !== UPLOAD_ERR_OK){
    http_response_code(400);
    echo json_encode(array('success'=>false,'message'=>'No photo uploaded'));
    exit;
}


$upload = $_FILES['photo'];
$ext = strtolower(pathinfo($upload['name'], PATHINFO_EXTENSION));
$allowed = ['jpg','jpeg','png','gif','webp'];
if(!in_array($ext, $allowed)){
    http_response_code(400);
    echo json_encode(array('success'=>false,'message'=>'Invalid file type'));
    exit;
}
// Validate file size (max 3MB)
if($upload['size'] > 3*1024*1024){
    http_response_code(400);
    echo json_encode(array('success'=>false,'message'=>'File too large (max 3MB)'));
    exit;
}

$storageDir = __DIR__ . '/../../storage/users';
if(!is_dir($storageDir)) mkdir($storageDir, 0777, true);

$filename = uniqid('u'.$_SESSION['user_id'].'_') . '.' . $ext;
$dest = $storageDir . '/' . $filename;

// Resize image if needed (max 1200px)
function resize_image($src, $dest, $ext, $maxDim=1200) {
    list($w, $h, $type) = getimagesize($src);
    if($w <= $maxDim && $h <= $maxDim) {
        return move_uploaded_file($src, $dest);
    }
    $ratio = $w/$h;
    if($w > $h) {
        $newW = $maxDim; $newH = $maxDim/$ratio;
    } else {
        $newH = $maxDim; $newW = $maxDim*$ratio;
    }
    $newW = intval($newW); $newH = intval($newH);
    switch($ext){
        case 'jpg': case 'jpeg': $srcImg = imagecreatefromjpeg($src); break;
        case 'png': $srcImg = imagecreatefrompng($src); break;
        case 'gif': $srcImg = imagecreatefromgif($src); break;
        case 'webp': $srcImg = imagecreatefromwebp($src); break;
        default: return false;
    }
    $dstImg = imagecreatetruecolor($newW, $newH);
    imagecopyresampled($dstImg, $srcImg, 0,0,0,0, $newW, $newH, $w, $h);
    $ok = false;
    switch($ext){
        case 'jpg': case 'jpeg': $ok = imagejpeg($dstImg, $dest, 90); break;
        case 'png': $ok = imagepng($dstImg, $dest, 8); break;
        case 'gif': $ok = imagegif($dstImg, $dest); break;
        case 'webp': $ok = imagewebp($dstImg, $dest, 90); break;
    }
    imagedestroy($srcImg); imagedestroy($dstImg);
    return $ok;
}

if(!resize_image($upload['tmp_name'], $dest, $ext, 1200)){
    http_response_code(500);
    echo json_encode(array('success'=>false,'message'=>'Failed to save/resize image'));
    exit;
}

// Build a web-accessible path relative to project root (assuming served at web root)
$urlPath = '/BackEnd/storage/users/' . $filename;

$database = new Database();
$db = $database->getConnection();
$user = new User($db);
$user->id = $_SESSION['user_id'];

// fetch existing profile to preserve other photo
if($user->getProfile()){
    $profilePhoto = $user->profile_photo;
    $coverPhoto = $user->cover_photo;
} else {
    $profilePhoto = '';
    $coverPhoto = '';
}

if($type === 'profile') $profilePhoto = $urlPath;
if($type === 'cover') $coverPhoto = $urlPath;

$user->profile_photo = $profilePhoto;
$user->cover_photo = $coverPhoto;

if($user->updateProfile()){
    http_response_code(200);
    echo json_encode(array('success'=>true,'url'=>$urlPath,'message'=>'Uploaded'));
} else {
    http_response_code(500);
    echo json_encode(array('success'=>false,'message'=>'Could not update profile'));
}
?>
