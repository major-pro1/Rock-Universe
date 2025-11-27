<?php
include_once '../config/database.php';
include_once '../models/VirtualClassroom.php';

$database = new Database();
$db = $database->getConnection();

$vc = new VirtualClassroom($db);

$items = $vc->listAll();
echo json_encode(["success"=>true, "items"=>$items]);

?>
