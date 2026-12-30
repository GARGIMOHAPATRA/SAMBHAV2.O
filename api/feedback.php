<?php
require_once __DIR__ . '/../config/app.php';
$raw = file_get_contents('php://input');
$body = json_decode($raw ?: '', true);
if (!is_array($body)) $body = $_POST;

$msg = trim((string)($body['message'] ?? ''));
if ($msg === '') json_out(['ok' => false, 'error' => 'Please enter your feedback message.'], 400);

$u = current_user();
$pdo = sambhav_db('sambhav_platform');
if ($pdo) {
    $pdo->prepare('INSERT INTO platform_feedback (user_id, name, category, rating, message) VALUES (?, ?, ?, ?, ?)')
        ->execute([
            $u['id'] ?? null,
            substr(trim((string)($body['name'] ?? ($u['full_name'] ?? 'Guest'))), 0, 120),
            substr(trim((string)($body['category'] ?? 'General')), 0, 64),
            max(1, min(5, (int)($body['rating'] ?? 5))),
            $msg,
        ]);
}
json_out(['ok' => true, 'message' => 'Thank you! Your feedback helps make Sambhav more inclusive.']);
