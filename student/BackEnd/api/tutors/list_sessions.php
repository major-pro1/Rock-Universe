<?php
include_once '../config/database.php';
include_once '../models/TutorMarketplace.php';
include_once '../helpers/security.php';

session_start();

$database = new Database();
$db = $database->getConnection();
$model = new TutorMarketplace($db);

if(!isset($_SESSION['user_id'])){ http_response_code(401); echo json_encode(['success'=>false,'message'=>'Authentication required']); exit; }

$userId = $_SESSION['user_id'];
$sessions = $model->listSessionsForUser($userId);
echo json_encode(['success'=>true,'sessions'=>$sessions]);

?>
