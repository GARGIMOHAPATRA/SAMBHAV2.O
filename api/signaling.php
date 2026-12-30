<?php
/**
 * Unified WebRTC Signaling + Caption Persistence API
 * Uses existing sambhav_isl database (webrtc_signals + sign_captions)
 * and logs call history into sambhav_platform.call_history.
 */
require_once __DIR__ . '/../config/app.php';
header('Content-Type: application/json; charset=utf-8');

$action = $_GET['action'] ?? '';
$isl = sambhav_db('sambhav_isl');
if (!$isl) {
    json_out(['ok' => false, 'error' => 'sambhav_isl DB unavailable'], 500);
}

$raw = file_get_contents('php://input');
$body = json_decode($raw ?: '', true);
if (!is_array($body)) $body = [];

try {
    if ($action === 'send') {
        $room = substr(trim((string)($body['room_id'] ?? '')), 0, 64);
        $sender = substr(trim((string)($body['sender_id'] ?? '')), 0, 64);
        $type = substr(trim((string)($body['msg_type'] ?? '')), 0, 24);
        $payload = json_encode($body['payload'] ?? null);
        if ($room === '' || $sender === '' || $type === '') {
            json_out(['ok' => false, 'error' => 'missing_fields'], 400);
        }
        $stmt = $isl->prepare('INSERT INTO webrtc_signals (room_id, sender_id, msg_type, payload) VALUES (?, ?, ?, ?)');
        $stmt->execute([$room, $sender, $type, $payload]);
        json_out(['ok' => true, 'id' => (int)$isl->lastInsertId()]);
    }

    if ($action === 'poll') {
        $room = substr(trim((string)($_GET['room_id'] ?? '')), 0, 64);
        $sender = substr(trim((string)($_GET['sender_id'] ?? '')), 0, 64);
        $afterId = (int)($_GET['after_id'] ?? 0);
        $stmt = $isl->prepare('SELECT id, sender_id, msg_type, payload FROM webrtc_signals WHERE room_id = ? AND id > ? AND sender_id <> ? ORDER BY id ASC LIMIT 50');
        $stmt->execute([$room, $afterId, $sender]);
        $rows = $stmt->fetchAll();
        foreach ($rows as &$r) {
            $r['id'] = (int)$r['id'];
            $r['payload'] = json_decode($r['payload'], true);
        }
        json_out(['ok' => true, 'messages' => $rows]);
    }

    if ($action === 'clear_room') {
        $room = substr(trim((string)($body['room_id'] ?? '')), 0, 64);
        if ($room !== '') {
            $isl->prepare('DELETE FROM webrtc_signals WHERE room_id = ?')->execute([$room]);
        }
        json_out(['ok' => true]);
    }

    if ($action === 'save_caption') {
        $room = substr(trim((string)($body['room_id'] ?? 'default')), 0, 64);
        $sender = substr(trim((string)($body['sender_id'] ?? '')), 0, 64);
        $label = substr(trim((string)($body['sign_label'] ?? '')), 0, 120);
        $conf = (float)($body['confidence'] ?? 0);
        if ($label === '') json_out(['ok' => false]);
        $isl->prepare('INSERT INTO sign_captions (room_id, sender_id, sign_label, confidence) VALUES (?, ?, ?, ?)')->execute([$room, $sender, $label, $conf]);
        json_out(['ok' => true, 'id' => (int)$isl->lastInsertId()]);
    }

    if ($action === 'captions') {
        $room = substr(trim((string)($_GET['room_id'] ?? 'default')), 0, 64);
        $stmt = $isl->prepare('SELECT sender_id, sign_label, confidence, created_at FROM sign_captions WHERE room_id = ? ORDER BY id DESC LIMIT 40');
        $stmt->execute([$room]);
        json_out(['ok' => true, 'captions' => array_reverse($stmt->fetchAll())]);
    }

    if ($action === 'log_call') {
        $plat = sambhav_db('sambhav_platform');
        $u = current_user();
        $room = substr(trim((string)($body['room_code'] ?? '')), 0, 32);
        $role = ($body['role'] ?? 'deaf') === 'normal' ? 'normal' : 'deaf';
        $status = in_array($body['status'] ?? '', ['CREATED','JOINED','ENDED'], true) ? $body['status'] : 'CREATED';
        $dur = max(0, (int)($body['duration_sec'] ?? 0));
        $notes = substr(trim((string)($body['notes'] ?? '')), 0, 255);
        if ($plat && $room !== '') {
            $plat->prepare('INSERT INTO call_history (user_id, room_code, participant_role, status, duration_sec, notes) VALUES (?, ?, ?, ?, ?, ?)')
                 ->execute([$u['id'] ?? null, $room, $role, $status, $dur, $notes]);
        }
        json_out(['ok' => true]);
    }

    json_out(['ok' => false, 'error' => 'unknown_action'], 400);
} catch (Throwable $e) {
    json_out(['ok' => false, 'error' => $e->getMessage()], 500);
}
