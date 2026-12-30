<?php
/**
 * PHP Proxy -> Offline Multilingual Whisper base.pt Server (http://127.0.0.1:8768/transcribe)
 * Zero internet, zero ffmpeg! Accepts raw PCM WAV upload or JSON { wav_b64, lang }.
 */
require_once __DIR__ . '/../config/app.php';
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    json_out(['ok' => true]);
}

$lang = preg_replace('/[^a-zA-Z\-]/', '', (string)($_GET['lang'] ?? $_POST['lang'] ?? 'auto'));
$raw = file_get_contents('php://input');
$ct = strtolower($_SERVER['CONTENT_TYPE'] ?? '');

$bodyToSend = $raw;
$sendHeader = "Content-Type: application/octet-stream\r\n";

if (isset($_FILES['audio']) && $_FILES['audio']['error'] === UPLOAD_ERR_OK) {
    $bodyToSend = file_get_contents($_FILES['audio']['tmp_name']);
} elseif (strpos($ct, 'application/json') !== false) {
    $sendHeader = "Content-Type: application/json\r\n";
}

if (!$bodyToSend || strlen($bodyToSend) < 100) {
    json_out(['success' => false, 'available' => false, 'error' => 'No audio recorded. Please speak clearly for 1–2 seconds.'], 400);
}

$url = 'http://127.0.0.1:8768/transcribe?lang=' . urlencode($lang ?: 'auto');
$ctx = stream_context_create([
    'http' => [
        'method' => 'POST',
        'header' => $sendHeader . 'Content-Length: ' . strlen($bodyToSend) . "\r\n",
        'content' => $bodyToSend,
        'timeout' => 25,
        'ignore_errors' => true,
    ],
]);

$resp = @file_get_contents($url, false, $ctx);
if ($resp === false) {
    json_out([
        'success' => false,
        'available' => false,
        'error' => 'Offline Speech server (:8768) is not running. Start start_sambhav_full.bat or python python/offline_speech_server.py.',
    ], 503);
}

echo $resp;
