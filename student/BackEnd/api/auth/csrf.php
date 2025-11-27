<?php
header('Content-Type: application/json');
if(session_status() !== PHP_SESSION_ACTIVE) session_start();
if(isset($_SESSION['csrf_token'])){
    echo json_encode(array('success'=>true,'csrfToken'=>$_SESSION['csrf_token']));
} else {
    // If no session or token, return 401
    http_response_code(401);
    echo json_encode(array('success'=>false,'message'=>'No CSRF token'));
}
?>
