<?php
include_once '../../config/database.php';
include_once '../../models/Friend.php';
include_once '../../models/User.php';

$database = new Database();
$db = $database->getConnection();

$friend = new Friend($db);
$user = new User($db);

$friend->user_id = isset($_GET['user_id']) ? $_GET['user_id'] : die();

// Get friends
$stmt = $friend->getUserFriends();
$num = $stmt->rowCount();

if($num > 0) {
    $friends_arr = array();
    $friends_arr["success"] = true;
    $friends_arr["friends"] = array();

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $friend_item = array(
            "id" => $row['id'],
            "firstName" => $row['first_name'],
            "lastName" => $row['last_name'],
            "program" => $row['program'],
            "year" => $row['year'],
            "profilePhoto" => $row['profile_photo']
        );

        array_push($friends_arr["friends"], $friend_item);
    }

    http_response_code(200);
    echo json_encode($friends_arr);
} else {
    // If no friends, return all users as potential friends
    $user->id = $friend->user_id;
    $stmt = $user->getAllUsers();
    
    $users_arr = array();
    $users_arr["success"] = true;
    $users_arr["potentialFriends"] = array();

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $user_item = array(
            "id" => $row['id'],
            "firstName" => $row['first_name'],
            "lastName" => $row['last_name'],
            "program" => $row['program'],
            "year" => $row['year'],
            "profilePhoto" => $row['profile_photo']
        );

        array_push($users_arr["potentialFriends"], $user_item);
    }

    http_response_code(200);
    echo json_encode($users_arr);
}
?>