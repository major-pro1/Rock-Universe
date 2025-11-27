<?php
// Shared security helpers: isAdmin and verifyCsrf
// Usage: include_once '../helpers/security.php';

function getRequestHeadersSafe(){
    if(function_exists('getallheaders')) return getallheaders();
    $headers = [];
    foreach($_SERVER as $name => $value) {
        if (substr($name, 0, 5) == 'HTTP_') {
            $headerName = str_replace(' ', '-', ucwords(str_replace('_', ' ', strtolower(substr($name, 5)))));
            $headers[$headerName] = $value;
        }
    }
    return $headers;
}

function verifyCsrf() {
    if(session_status() !== PHP_SESSION_ACTIVE) session_start();
    if(!isset($_SESSION['csrf_token'])) return false;
    $headers = getRequestHeadersSafe();
    $token = null;
    if(isset($headers['X-CSRF-Token'])) $token = $headers['X-CSRF-Token'];
    elseif(isset($headers['X-Csrf-Token'])) $token = $headers['X-Csrf-Token'];
    elseif(isset($_SERVER['HTTP_X_CSRF_TOKEN'])) $token = $_SERVER['HTTP_X_CSRF_TOKEN'];
    if(!$token) return false;
    return hash_equals($_SESSION['csrf_token'], $token);
}

function isAdmin($db, $userId) {
    if(!$userId) return false;
    try{
        // Try to select is_admin column; if the column doesn't exist this will throw
        $q = $db->prepare('SELECT is_admin FROM users WHERE id = :id LIMIT 1');
        $q->bindParam(':id', $userId);
        $q->execute();
        if($q->rowCount() == 0) return false;
        $r = $q->fetch(PDO::FETCH_ASSOC);
        if(isset($r['is_admin'])) return (intval($r['is_admin']) === 1);
        return false;
    } catch (Exception $e) {
        // If is_admin doesn't exist, treat as non-admin
        return false;
    }
}

function sanitize($value) {
    if(is_array($value)) return array_map('sanitize', $value);
    if(is_null($value)) return null;
    $v = trim($value);
    // basic strip tags and normalize whitespace
    $v = strip_tags($v);
    $v = preg_replace('/\s+/', ' ', $v);
    return $v;
}


?>
