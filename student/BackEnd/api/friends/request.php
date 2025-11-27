<?php
include_once '../../config/database.php';
include_once '../../models/Friend.php';

$database = new Database();
$db = $database->getConnection();

$friend = new Friend($db);

$data = json_decode(file_get_contents("php://input"));

if(!empty($data->friend_id)) {
    $friend->user_id = $data->user_id ?? 1; // In real app, get from session
    $friend->friend_id = $data->friend_id;

    if($friend->sendRequest()) {
        http_response_code(201);
        echo json_encode(array(
            "success" => true,
            "message" => "Friend request sent successfully"
        ));
    } else {
        http_response_code(400);
        echo json_encode(array(
            "success" => false,
            "message" => "Friend request already exists or unable to send request"
        ));
    }
} else {
    http_response_code(400);
    echo json_encode(array("success" => false, "message" => "Missing friend ID"));
}
?>