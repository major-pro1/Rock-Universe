<?php
// Simple API test harness (CLI) for register -> login -> profile -> upload
// Run: php BackEnd/tests/api_test.php

$base = 'http://localhost:8000/BackEnd/api';
$cookieFile = sys_get_temp_dir() . '/ru_test_cookie.txt';
if(file_exists($cookieFile)) @unlink($cookieFile);

function curl_json_post($url, $data, $cookieFile=null){
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    if($cookieFile){ curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile); curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile); }
    $res = curl_exec($ch);
    $info = curl_getinfo($ch);
    $err = curl_error($ch);
    curl_close($ch);
    return ['info'=>$info,'body'=>$res,'err'=>$err];
}

function curl_get($url, $cookieFile=null){
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    if($cookieFile){ curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile); curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile); }
    $res = curl_exec($ch);
    $info = curl_getinfo($ch);
    $err = curl_error($ch);
    curl_close($ch);
    return ['info'=>$info,'body'=>$res,'err'=>$err];
}

function curl_multipart_post($url, $fields, $fileFieldName, $filePath, $cookieFile=null){
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $data = $fields;
    $data[$fileFieldName] = new CURLFile($filePath);
    if($cookieFile){ curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile); curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile); }
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
    $res = curl_exec($ch);
    $info = curl_getinfo($ch);
    $err = curl_error($ch);
    curl_close($ch);
    return ['info'=>$info,'body'=>$res,'err'=>$err];
}

echo "Running API tests against $base\n";

// 1) Register
$email = 'test+' . time() . '@example.com';
$password = 'testpass123';
$regData = [
    'firstName'=>'Automated',
    'lastName'=>'Tester',
    'studentNumber'=>'T' . rand(1000,9999),
    'program'=>'BSc Test',
    'year'=>'1',
    'email'=>$email,
    'password'=>$password
];

echo "Registering user $email ...\n";
$r = curl_json_post($base . '/auth/register.php', $regData, $cookieFile);
if($r['err']){ echo "CURL error: " . $r['err'] . "\n"; exit(1); }
echo "HTTP {$r['info']['http_code']}\n";
echo $r['body'] . "\n";

$code = intval($r['info']['http_code']);
if($code !== 201){
    echo "Register did not return 201; attempting to continue (maybe user exists)\n";
}

// 2) Login
echo "Logging in...\n";
$login = curl_json_post($base . '/auth/login.php', ['email'=>$email,'password'=>$password], $cookieFile);
if($login['err']){ echo "CURL error: " . $login['err'] . "\n"; exit(1); }
echo "HTTP {$login['info']['http_code']}\n";
echo $login['body'] . "\n";
if(intval($login['info']['http_code']) !== 200){ echo "Login failed, cannot continue.\n"; exit(1); }

// 3) Fetch profile_me
echo "Fetching profile_me...\n";
$prof = curl_get($base . '/users/profile_me.php', $cookieFile);
if($prof['err']){ echo "CURL error: " . $prof['err'] . "\n"; exit(1); }
echo "HTTP {$prof['info']['http_code']}\n";
echo $prof['body'] . "\n";

// 4) Fetch CSRF token
echo "Getting CSRF token...\n";
$csrf = curl_get($base . '/auth/csrf.php', $cookieFile);
if($csrf['err']){ echo "CURL error: " . $csrf['err'] . "\n"; exit(1); }
echo "HTTP {$csrf['info']['http_code']}\n";
echo $csrf['body'] . "\n";
$csrfJson = json_decode($csrf['body'], true);
$token = $csrfJson['csrfToken'] ?? null;
if(!$token){ echo "No CSRF token; cannot continue to upload.\n"; exit(1); }

// 5) Create a tiny PNG file to upload
$tempPng = sys_get_temp_dir() . '/ru_test_img.png';
$pngBase64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR4nGMAAQAABQABDQottAAAAABJRU5ErkJggg==';
file_put_contents($tempPng, base64_decode($pngBase64));

// 6) Upload profile photo
echo "Uploading profile photo...\n";
$upload = curl_multipart_post($base . '/users/upload_photo.php', ['type'=>'profile','csrf'=>$token], 'photo', $tempPng, $cookieFile);
if($upload['err']){ echo "CURL error: " . $upload['err'] . "\n"; exit(1); }
echo "HTTP {$upload['info']['http_code']}\n";
echo $upload['body'] . "\n";

// Cleanup
@unlink($tempPng);
@unlink($cookieFile);

echo "Done.\n";

?>
