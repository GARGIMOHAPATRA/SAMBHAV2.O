<?php
require_once __DIR__ . '/../config/app.php';

$action = $_GET['action'] ?? ($_POST['action'] ?? '');

if ($action === 'logout') {
    $_SESSION = [];
    session_destroy();
    if (!empty($_GET['redirect'])) {
        header('Location: ' . app_url('index.php'));
        exit;
    }
    json_out(['ok' => true]);
}

$pdo = sambhav_db('sambhav_platform');
if (!$pdo) {
    json_out(['ok' => false, 'error' => 'Database unavailable. Ensure XAMPP MySQL is running and sambhav_platform is imported.'], 500);
}

$raw = file_get_contents('php://input');
$body = json_decode($raw ?: '', true);
if (!is_array($body)) $body = $_POST;

function safe_next_url($candidate): string {
    $allowed = ['dashboard.php','translate.php','connect.php','learn.php','cultural.php','news.php','dictionary.php','profile.php'];
    $c = trim((string)$candidate);
    $path = strtok($c, '?') ?: '';
    if (in_array($path, $allowed, true)) return app_url($c);
    return app_url('dashboard.php');
}

if ($action === 'login') {
    $email = strtolower(trim((string)($body['email'] ?? '')));
    $pass = (string)($body['password'] ?? '');
    if ($email === '' || $pass === '') {
        json_out(['ok' => false, 'error' => 'Please enter both email and password.'], 400);
    }
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    if (!$user || !password_verify($pass, $user['password_hash'])) {
        json_out(['ok' => false, 'error' => 'Invalid email or password.'], 401);
    }
    unset($user['password_hash']);
    $_SESSION['sambhav_user'] = $user;
    json_out(['ok' => true, 'user' => $user, 'redirect' => safe_next_url($body['next'] ?? '')]);
}

if ($action === 'demo') {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = 'demo@sambhav.in' LIMIT 1");
    $stmt->execute();
    $user = $stmt->fetch();
    if (!$user) {
        $hash = password_hash('Sambhav@2026', PASSWORD_BCRYPT);
        $pdo->prepare("INSERT INTO users (full_name, email, password_hash, role_profile, xp_points, streak_days) VALUES (?, ?, ?, 'deaf', 240, 5)")
            ->execute(['Aarav Sharma', 'demo@sambhav.in', $hash]);
        $stmt->execute();
        $user = $stmt->fetch();
    }
    unset($user['password_hash']);
    $_SESSION['sambhav_user'] = $user;
    json_out(['ok' => true, 'user' => $user, 'redirect' => safe_next_url($body['next'] ?? '')]);
}

if ($action === 'register') {
    $name = trim((string)($body['full_name'] ?? ''));
    $email = strtolower(trim((string)($body['email'] ?? '')));
    $pass = (string)($body['password'] ?? '');
    $role = (string)($body['role_profile'] ?? 'deaf');
    $lang = (string)($body['preferred_lang'] ?? 'en');
    $allowedRoles = ['deaf','hard_of_hearing','non_speaking','hearing_ally','educator','kid_learner','other'];
    if (!in_array($role, $allowedRoles, true)) $role = 'deaf';
    if (!in_array($lang, ['en','hi','or'], true)) $lang = 'en';

    if (strlen($name) < 2 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pass) < 6) {
        json_out(['ok' => false, 'error' => 'Please provide a valid name, email, and password (6+ characters).'], 400);
    }
    $chk = $pdo->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
    $chk->execute([$email]);
    if ($chk->fetch()) {
        json_out(['ok' => false, 'error' => 'An account with this email already exists.'], 409);
    }
    $hash = password_hash($pass, PASSWORD_BCRYPT);
    $ins = $pdo->prepare("INSERT INTO users (full_name, email, password_hash, role_profile, preferred_lang, xp_points, streak_days) VALUES (?, ?, ?, ?, ?, 50, 1)");
    $ins->execute([$name, $email, $hash, $role, $lang]);
    $id = (int)$pdo->lastInsertId();
    $user = $pdo->query("SELECT id, full_name, email, avatar_photo, role_profile, preferred_lang, default_comm_mode, auto_tts, accessibility_prefs, xp_points, streak_days, created_at FROM users WHERE id = {$id}")->fetch();
    $_SESSION['sambhav_user'] = $user;
    json_out(['ok' => true, 'user' => $user, 'redirect' => safe_next_url($body['next'] ?? '')]);
}

if ($action === 'update_profile') {
    $u = current_user();
    if (!$u) json_out(['ok' => false, 'error' => 'Not signed in.'], 401);
    $name = trim((string)($body['full_name'] ?? $u['full_name']));
    $role = (string)($body['role_profile'] ?? $u['role_profile']);
    $lang = (string)($body['preferred_lang'] ?? $u['preferred_lang']);
    $mode = (string)($body['default_comm_mode'] ?? $u['default_comm_mode']);
    $autoTts = isset($body['auto_tts']) ? ((int)$body['auto_tts'] ? 1 : 0) : (int)$u['auto_tts'];
    $allowedRoles = ['deaf','hard_of_hearing','non_speaking','hearing_ally','educator','kid_learner','other'];
    if (!in_array($role, $allowedRoles, true)) $role = $u['role_profile'];
    if (!in_array($lang, ['en','hi','or'], true)) $lang = 'en';

    $pdo->prepare("UPDATE users SET full_name = ?, role_profile = ?, preferred_lang = ?, default_comm_mode = ?, auto_tts = ? WHERE id = ?")
        ->execute([$name ?: $u['full_name'], $role, $lang, $mode, $autoTts, (int)$u['id']]);
    $fresh = current_user();
    json_out(['ok' => true, 'user' => $fresh]);
}

if ($action === 'upload_photo') {
    $u = current_user();
    if (!$u) json_out(['ok' => false, 'error' => 'Not signed in.'], 401);
    if (empty($_FILES['photo']) || $_FILES['photo']['error'] !== UPLOAD_ERR_OK) {
        json_out(['ok' => false, 'error' => 'Please select a valid image file.'], 400);
    }
    $ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg','jpeg','png','webp'], true)) {
        json_out(['ok' => false, 'error' => 'Only JPG, PNG, or WEBP images allowed.'], 400);
    }
    if ($_FILES['photo']['size'] > 4 * 1024 * 1024) {
        json_out(['ok' => false, 'error' => 'Image must be under 4 MB.'], 400);
    }
    $dir = __DIR__ . '/../uploads';
    if (!is_dir($dir)) mkdir($dir, 0775, true);
    $filename = 'avatar_' . (int)$u['id'] . '_' . time() . '.' . $ext;
    if (!move_uploaded_file($_FILES['photo']['tmp_name'], $dir . '/' . $filename)) {
        json_out(['ok' => false, 'error' => 'Could not save uploaded file.'], 500);
    }
    $relPath = 'uploads/' . $filename;
    $pdo->prepare("UPDATE users SET avatar_photo = ? WHERE id = ?")->execute([$relPath, (int)$u['id']]);
    $_SESSION['sambhav_user']['avatar_photo'] = $relPath;
    json_out(['ok' => true, 'avatar_photo' => $relPath]);
}

json_out(['ok' => false, 'error' => 'Unknown auth action.'], 400);
