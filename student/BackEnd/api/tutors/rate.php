<?php
include_once '../config/database.php';
include_once '../models/TutorMarketplace.php';
include_once '../helpers/security.php';

session_start();

$database = new Database();
$db = $database->getConnection();
$model = new TutorMarketplace($db);

$data = json_decode(file_get_contents('php://input'));

if(!isset($_SESSION['user_id'])){ http_response_code(401); echo json_encode(['success'=>false,'message'=>'Authentication required']); exit; }
if(!verifyCsrf()){ http_response_code(403); echo json_encode(['success'=>false,'message'=>'Invalid CSRF token']); exit; }

$studentId = $_SESSION['user_id'];
$tutorId = isset($data->tutorId) ? intval($data->tutorId) : 0;
$rating = isset($data->rating) ? intval($data->rating) : 0;
$comment = isset($data->comment) ? sanitize($data->comment) : '';

if(!$tutorId || $rating < 1 || $rating > 5){ http_response_code(400); echo json_encode(['success'=>false,'message'=>'Invalid tutorId or rating']); exit; }

$ok = $model->addRating($tutorId, $studentId, $rating, $comment);
if($ok) echo json_encode(['success'=>true]); else { http_response_code(500); echo json_encode(['success'=>false,'message'=>'Failed to save rating']); }

?>
