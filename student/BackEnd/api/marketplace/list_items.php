<?php
include_once '../config/database.php';
include_once '../models/Marketplace.php';

$database = new Database();
$db = $database->getConnection();

$market = new Marketplace($db);
$items = $market->listItems();
echo json_encode(["success"=>true, "items"=>$items]);

?>
