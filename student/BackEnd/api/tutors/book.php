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
$start = isset($data->start) ? sanitize($data->start) : null;
$end = isset($data->end) ? sanitize($data->end) : null;

if(!$tutorId || !$start){ http_response_code(400); echo json_encode(['success'=>false,'message'=>'tutorId and start time required']); exit; }

$pid = $model->bookSession($tutorId, $studentId, $start, $end);
if($pid){ echo json_encode(['success'=>true,'sessionId'=>$pid]); } else { http_response_code(500); echo json_encode(['success'=>false,'message'=>'Failed to book session']); }

?>
