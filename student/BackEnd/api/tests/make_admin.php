<?php
// CLI helper: set a user's is_admin flag. Run from command line: php make_admin.php email@example.com
if(php_sapi_name() !== 'cli'){
    echo "This script may only be run from CLI\n";
    exit(1);
}
if($argc < 2){
    echo "Usage: php make_admin.php email@example.com\n";
    exit(1);
}
$email = $argv[1];
include_once __DIR__ . '/../config/database.php';
$database = new Database();
$db = $database->getConnection();

// add is_admin column if missing
try{
    $db->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS is_admin TINYINT(1) DEFAULT 0");
} catch (Exception $e){
    // older MySQL might not support IF NOT EXISTS - try simple add and ignore errors
    try{ $db->exec("ALTER TABLE users ADD COLUMN is_admin TINYINT(1) DEFAULT 0"); } catch (Exception $e){}
}

$q = $db->prepare('UPDATE users SET is_admin = 1 WHERE email = :email LIMIT 1');
$q->bindParam(':email', $email);
if($q->execute()){
    if($q->rowCount() > 0) echo "Promoted $email to admin\n"; else echo "No user found with email $email\n";
} else {
    echo "Failed to update user\n";
}

?>
