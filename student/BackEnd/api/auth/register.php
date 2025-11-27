<?php
include_once '../../config/database.php';
include_once '../../models/User.php';

$database = new Database();
$db = $database->getConnection();

$user = new User($db);

$data = json_decode(file_get_contents("php://input"));

if(
    !empty($data->firstName) &&
    !empty($data->lastName) &&
    !empty($data->studentNumber) &&
    !empty($data->program) &&
    !empty($data->year) &&
    !empty($data->email) &&
    !empty($data->password)
) {
    $user->first_name = $data->firstName;
    $user->last_name = $data->lastName;
    $user->student_number = $data->studentNumber;
    $user->program = $data->program;
    $user->year = $data->year;
    $user->email = $data->email;
    $user->password = $data->password;

    if($user->register()) {
        http_response_code(201);
        echo json_encode(array(
            "success" => true,
            "message" => "User registered successfully"
        ));
    } else {
        http_response_code(400);
        echo json_encode(array(
            "success" => false,
            "message" => "User already exists with this name, email, or student number"
        ));
    }
} else {
    http_response_code(400);
    echo json_encode(array("success" => false, "message" => "Missing required fields"));
}
?>
