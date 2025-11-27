<?php
// Usage: php create_admin.php "First" "Last" "email@example.com" "password"
require_once __DIR__ . '/../api/config/database';

if(PHP_SAPI !== 'cli'){
    echo "This script must be run from the command line.\n"; exit(1);
}
if($argc < 5){
    echo "Usage: php create_admin.php \"First\" \"Last\" \"email@example.com\" \"password\"\n"; exit(1);
}
$first = $argv[1]; $last = $argv[2]; $email = $argv[3]; $password = $argv[4];
$db = (new Database())->getConnection();
try{
    // ensure users table exists (assume repository has it). Insert user
    $hash = password_hash($password, PASSWORD_BCRYPT);
    $q = $db->prepare('INSERT INTO users (first_name, last_name, email, password, created_at, is_admin) VALUES (:fn, :ln, :email, :pw, NOW(), 1)');
    $q->bindParam(':fn',$first); $q->bindParam(':ln',$last); $q->bindParam(':email',$email); $q->bindParam(':pw',$hash);
    $q->execute();
    echo "Admin user created: $email\n";
}catch(Exception $e){ echo "Failed: " . $e->getMessage() . "\n"; }

?>