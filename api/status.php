<?php
require_once __DIR__ . '/../config/app.php';

function probe_json(string $url, float $timeout = 0.6): ?array {
    $ctx = stream_context_create([
        'http' => [
            'method' => 'GET',
            'timeout' => $timeout,
            'ignore_errors' => true,
        ],
    ]);
    $res = @file_get_contents($url, false, $ctx);
    if ($res === false) return null;
    $j = json_decode($res, true);
    return is_array($j) ? $j : ['raw' => true];
}

$mysqlOk = sambhav_db('sambhav_platform') !== null;
$avatarDbOk = sambhav_db('sambhav_avatar') !== null;
$islDbOk = sambhav_db('sambhav_isl') !== null;

$h8765 = probe_json(SAMBHAV_WHISPER_URL . '/health');
$h8766 = probe_json(SAMBHAV_NLP_URL . '/health');
$h8767 = probe_json(SAMBHAV_SIGN_HTTP_URL . '/health');
$h8768 = probe_json('http://127.0.0.1:8768/health');

$signOn8765 = is_array($h8765) && isset($h8765['num_classes']);
$whisperUp = is_array($h8765) && !$signOn8765;
$nlpUp = is_array($h8766);
$signPort = is_array($h8767) ? 8767 : ($signOn8765 ? 8765 : 8767);
$signUp = is_array($h8767) || $signOn8765;
$offlineMicUp = is_array($h8768);

$signWsBase = rtrim(SAMBHAV_SIGN_WS_URL, '/');
$signWsUrl = str_ends_with($signWsBase, '/ws/recognize') ? $signWsBase : ($signWsBase . '/ws/recognize');
$signIsRemote = (strpos($signWsBase, '127.0.0.1') === false && strpos($signWsBase, 'localhost') === false);
if ($signIsRemote && !is_array($h8767)) {
    // Allow slightly longer probe on cloud wake-up
    $h8767 = probe_json(rtrim(SAMBHAV_SIGN_HTTP_URL, '/') . '/health', 2.0);
    $signUp = is_array($h8767);
}

json_out([
    'ok' => true,
    'offline_ready' => true,
    'services' => [
        'mysql' => ['up' => $mysqlOk && $avatarDbOk && $islDbOk, 'label' => 'MySQL Databases', 'detail' => 'platform · avatar · isl'],
        'offline_mic' => ['up' => $offlineMicUp, 'port' => 8768, 'label' => 'Offline Speech AI', 'detail' => 'Whisper base.pt (EN/HI, no ffmpeg)'],
        'whisper' => ['up' => $whisperUp, 'port' => 8765, 'label' => 'Avatar Tab Whisper', 'detail' => $signOn8765 ? 'Port 8765 currently used by Sign AI' : 'whisper_server.py'],
        'nlp' => ['up' => $nlpUp, 'port' => 8766, 'label' => 'E5 ONNX NLP', 'detail' => 'nlp_server.py (JS fallback active)'],
        'sign_recog' => ['up' => $signUp, 'port' => $signPort, 'ws_url' => $signWsUrl, 'remote' => $signIsRemote, 'label' => 'Sign Recognition AI', 'detail' => 'server_ws.py (169 ISL classes, 48x756)'],
    ],
]);
