<?php
include_once '../config/database.php';
include_once '../models/Tutor.php';
include_once '../models/TutorMarketplace.php';

$database = new Database();
$db = $database->getConnection();
$tutorModel = new Tutor($db);
$tm = new TutorMarketplace($db);

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if(!$id){ http_response_code(400); echo json_encode(['success'=>false,'message'=>'Missing id']); exit; }

$stmt = $db->prepare("SELECT * FROM tutors WHERE id = :id LIMIT 1");
$stmt->bindParam(':id', $id);
$stmt->execute();
$tutor = $stmt->fetch(PDO::FETCH_ASSOC);
if(!$tutor){ http_response_code(404); echo json_encode(['success'=>false,'message'=>'Tutor not found']); exit; }

$ratings = $tm->getRatingsForTutor($id);
$avg = $tm->getAverageRating($id);

echo json_encode(['success'=>true,'tutor'=>$tutor,'ratings'=>$ratings,'average'=>$avg]);

?>
