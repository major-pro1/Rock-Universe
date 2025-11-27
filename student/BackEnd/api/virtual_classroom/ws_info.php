<?php
header('Content-Type: application/json');
session_start();
// Provide client with WebSocket URL and recommended port/room info
$host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost';
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'wss' : 'ws';
$wsHost = parse_url((isset($_SERVER['REQUEST_SCHEME']) ? $_SERVER['REQUEST_SCHEME'] : 'http') . '://' . $host, PHP_URL_HOST) ?: $host;
$wsPort = 8080;
$room = isset($_GET['room']) ? $_GET['room'] : 'classroom-1';

echo json_encode(['success'=>true,'wsUrl'=> $scheme . '://' . $wsHost . ':' . $wsPort, 'room'=>$room]);

?>
