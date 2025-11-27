<?php
include_once '../config/database.php';
include_once '../helpers/security.php';

session_start();

if(!isset($_SESSION['user_id'])){
    http_response_code(401);
    echo json_encode(["success"=>false, "message"=>"Authentication required"]);
    exit;
}

$database = new Database();
$db = $database->getConnection();

// require admin
if(!isAdmin($db, $_SESSION['user_id'])){
    http_response_code(403);
    echo json_encode(["success"=>false, "message"=>"Admin access required"]);
    exit;
}

$sql = "SELECT a.id, a.item_id, COALESCE(mi.title, '') as item_title, a.duration_days, a.amount, a.marketing_share, a.school_share, a.marketing_account, a.school_account, a.buyer_id, u.first_name, u.last_name, a.paid, a.transaction_id, a.created_at FROM ad_purchases a LEFT JOIN market_items mi ON a.item_id = mi.id LEFT JOIN users u ON a.buyer_id = u.id ORDER BY a.created_at DESC";
$stmt = $db->prepare($sql);
$stmt->execute();
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode(["success"=>true, "purchases"=>$rows]);

?>
