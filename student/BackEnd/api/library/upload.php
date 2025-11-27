<?php
// Accept multipart upload for documents/videos/audios and metadata
header('Content-Type: application/json');
session_start();
$base = __DIR__ . '/../../storage/library';
if(!file_exists($base)) mkdir($base, 0755, true);
$indexFile = $base . '/library_index.json';
if(!file_exists($indexFile)) file_put_contents($indexFile, json_encode([]));

$uploader = isset($_POST['uploader_id']) ? $_POST['uploader_id'] : (isset($_SESSION['user_id'])? $_SESSION['user_id'] : null);
$title = isset($_POST['title']) ? $_POST['title'] : '';
$type = isset($_POST['type']) ? $_POST['type'] : 'document';
$program = isset($_POST['program']) ? $_POST['program'] : '';

if(empty($_FILES['file'])){
    http_response_code(400);
    echo json_encode(['success'=>false,'message'=>'No file uploaded']);
    exit;
}

$f = $_FILES['file'];
$ext = pathinfo($f['name'], PATHINFO_EXTENSION) ?: 'bin';
$id = 'lib_' . bin2hex(random_bytes(6));
$target = $base . '/' . $id . '.' . $ext;

if(move_uploaded_file($f['tmp_name'], $target)){
    $index = json_decode(file_get_contents($indexFile), true);
    if(!is_array($index)) $index = [];
    $item = [
        'id'=>$id,
        'title'=>$title ?: $f['name'],
        'uploader_id'=>$uploader,
        'type'=>$type,
        'program'=>$program,
        'file_path' => 'storage/library/' . basename($target),
        'original_name' => $f['name'],
        'views'=>0,
        'downloads'=>0,
        'uploaded_at'=>date('c')
    ];
    $index[$id] = $item;
    file_put_contents($indexFile, json_encode($index, JSON_PRETTY_PRINT));
    echo json_encode(['success'=>true,'item'=>$item]);
} else {
    http_response_code(500);
    echo json_encode(['success'=>false,'message'=>'Failed to save file']);
}

?>
