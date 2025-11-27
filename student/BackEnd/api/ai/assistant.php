<?php
include_once __DIR__ . '/../config/database.php';
include_once __DIR__ . '/../helpers/security.php';

// Simple AI assistant proxy with rate limiting and moderation (supports OpenAI via OPENAI_API_KEY env)
session_start();

$data = json_decode(file_get_contents('php://input'));
$message = isset($data->message) ? trim($data->message) : '';
if(!$message){ http_response_code(400); echo json_encode(['success'=>false,'message'=>'Message required']); exit; }

$database = new Database();
$db = $database->getConnection();

// ensure table
$db->exec("CREATE TABLE IF NOT EXISTS ai_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    ip VARCHAR(64),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8;");

// identify user or ip
$userId = isset($_SESSION['user_id']) ? intval($_SESSION['user_id']) : null;
$ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';

// rate limit: max 30 requests per minute per user/ip
$stmt = $db->prepare("SELECT COUNT(*) as cnt FROM ai_requests WHERE (user_id = :uid OR ip = :ip) AND created_at > (NOW() - INTERVAL 1 MINUTE)");
$stmt->bindParam(':uid', $userId);
$stmt->bindParam(':ip', $ip);
$stmt->execute();
$row = $stmt->fetch(PDO::FETCH_ASSOC);
$count = intval($row['cnt']);
if($count >= 30){ http_response_code(429); echo json_encode(['success'=>false,'message'=>'Rate limit exceeded']); exit; }

// insert request log
$ins = $db->prepare("INSERT INTO ai_requests (user_id, ip) VALUES (:uid,:ip)");
$ins->bindParam(':uid', $userId);
$ins->bindParam(':ip', $ip);
$ins->execute();

// Simple keyword moderation fallback
$banned = ['terror', 'kill', 'bomb', 'porn'];
foreach($banned as $kw){ if(stripos($message,$kw) !== false){ http_response_code(403); echo json_encode(['success'=>false,'message'=>'Content not allowed']); exit; }}

$openaiKey = getenv('OPENAI_API_KEY');
if($openaiKey){
    // Run moderation first
    $modPayload = json_encode(['input'=>$message]);
    $ch = curl_init('https://api.openai.com/v1/moderations');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ["Authorization: Bearer {$openaiKey}", 'Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $modPayload);
    $modRes = curl_exec($ch);
    $modInfo = json_decode($modRes, true);
    if(isset($modInfo['results'][0]['flagged']) && $modInfo['results'][0]['flagged']){
        http_response_code(403); echo json_encode(['success'=>false,'message'=>'Content flagged by moderation']); exit;
    }
    // call chat completion
    $chatPayload = json_encode([
        'model'=>'gpt-3.5-turbo',
        'messages'=>[['role'=>'user','content'=>$message]],
        'max_tokens'=>500
    ]);
    curl_setopt($ch, CURLOPT_URL, 'https://api.openai.com/v1/chat/completions');
    curl_setopt($ch, CURLOPT_POSTFIELDS, $chatPayload);
    $chatRes = curl_exec($ch);
    curl_close($ch);
    $chatJson = json_decode($chatRes, true);
    if(isset($chatJson['choices'][0]['message']['content'])){
        echo json_encode(['success'=>true,'reply'=>trim($chatJson['choices'][0]['message']['content'])]);
    } else {
        http_response_code(500); echo json_encode(['success'=>false,'message'=>'AI error']);
    }
    exit;
}

// Local fallback: simple rule-based reply
$reply = "Hi! I can help with study tips, planning and quick explanations. You asked: " . substr($message,0,200);
echo json_encode(['success'=>true,'reply'=>$reply]);

?>
