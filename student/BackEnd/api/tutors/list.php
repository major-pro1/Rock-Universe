<?php
include_once '../config/database.php';
include_once '../models/Tutor.php';

$database = new Database();
$db = $database->getConnection();

$model = new Tutor($db);
$items = $model->listAll();
echo json_encode(["success"=>true, "items"=>$items]);

?>
