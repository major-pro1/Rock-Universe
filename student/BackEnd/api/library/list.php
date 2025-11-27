<?php
header('Content-Type: application/json');
// returns list of library items stored in storage/library/library_index.json
$base = __DIR__ . '/../../storage/library';
if(!file_exists($base)) mkdir($base, 0755, true);
$indexFile = $base . '/library_index.json';
if(!file_exists($indexFile)) file_put_contents($indexFile, json_encode([]));
$raw = file_get_contents($indexFile);
$data = json_decode($raw, true);
if(!is_array($data)) $data = [];
echo json_encode(array_values($data));
?>
