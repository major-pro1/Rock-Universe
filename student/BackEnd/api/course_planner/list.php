<?php
include_once '../config/database.php';
include_once '../models/CoursePlanner.php';

$database = new Database();
$db = $database->getConnection();

$planner = new CoursePlanner($db);
$items = $planner->listAll();
echo json_encode(["success"=>true, "items"=>$items]);

?>
