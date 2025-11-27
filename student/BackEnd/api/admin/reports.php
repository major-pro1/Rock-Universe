<?php
require_once __DIR__ . '/../../config/database';
require_once __DIR__ . '/../helpers/security.php';

$db = (new Database())->getConnection();
session_start();
if(!isset($_SESSION['user_id']) || !isAdmin($db, $_SESSION['user_id'])){ http_response_code(403); echo json_encode(['success'=>false,'message'=>'Admin required']); exit; }

// ensure reports table
try{
    $db->exec("CREATE TABLE IF NOT EXISTS reports (
        id INT AUTO_INCREMENT PRIMARY KEY,
        reporter_id INT NOT NULL,
        target_type VARCHAR(50) NOT NULL,
        target_id VARCHAR(100) NOT NULL,
        reason TEXT,
        status VARCHAR(30) DEFAULT 'open',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8");
}catch(Exception $e){ }

// return list of reports
try{
    $q = $db->prepare('SELECT r.*, u.first_name, u.last_name FROM reports r LEFT JOIN users u ON u.id = r.reporter_id ORDER BY r.created_at DESC');
    $q->execute();
    $reports = $q->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(['success'=>true,'reports'=>$reports]);
}catch(Exception $e){ http_response_code(500); echo json_encode(['success'=>false,'message'=>$e->getMessage()]); }

?>
