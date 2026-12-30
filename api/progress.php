<?php
require_once __DIR__ . '/../config/app.php';

$u = current_user();
$pdo = sambhav_db('sambhav_platform');
if (!$pdo) json_out(['ok' => false, 'error' => 'DB offline'], 500);

$raw = file_get_contents('php://input');
$body = json_decode($raw ?: '', true);
if (!is_array($body)) $body = $_POST;

$action = $_GET['action'] ?? ($body['action'] ?? 'list');

if ($action === 'list') {
    if (!$u) json_out(['ok' => true, 'progress' => []]);
    $stmt = $pdo->prepare('SELECT module_slug, completed, score_pct, updated_at FROM learning_progress WHERE user_id = ?');
    $stmt->execute([(int)$u['id']]);
    json_out(['ok' => true, 'progress' => $stmt->fetchAll()]);
}

if ($action === 'toggle') {
    if (!$u) json_out(['ok' => false, 'error' => 'Sign in to save progress across sessions.'], 401);
    $slug = substr(preg_replace('/[^a-zA-Z0-9_\-]/', '', (string)($body['module_slug'] ?? '')), 0, 64);
    $done = !empty($body['completed']) ? 1 : 0;
    $score = max(0, min(100, (int)($body['score_pct'] ?? ($done ? 100 : 0))));
    if ($slug === '') json_out(['ok' => false, 'error' => 'missing_slug'], 400);

    $stmt = $pdo->prepare('INSERT INTO learning_progress (user_id, module_slug, completed, score_pct) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE completed = VALUES(completed), score_pct = GREATEST(score_pct, VALUES(score_pct))');
    $stmt->execute([(int)$u['id'], $slug, $done, $score]);

    if ($done) {
        $pdo->prepare('UPDATE users SET xp_points = xp_points + 25 WHERE id = ?')->execute([(int)$u['id']]);
    }
    json_out(['ok' => true, 'module_slug' => $slug, 'completed' => (bool)$done]);
}

json_out(['ok' => false, 'error' => 'unknown_action'], 400);
