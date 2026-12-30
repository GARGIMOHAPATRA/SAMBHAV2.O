<?php
/**
 * Sambhav Unified Platform Configuration (100% Offline XAMPP Defaults)
 * Keeps sambhav_avatar and sambhav_isl databases cleanly separated and untouched.
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

define('SAMBHAV_BASE_URL', getenv('SAMBHAV_BASE_URL') !== false ? getenv('SAMBHAV_BASE_URL') : '/sambhav');
define('SAMBHAV_APP_NAME', 'SAMBHAV');
define('SAMBHAV_TAGLINE', 'Voicing Every Gesture · From Zero to Hero');

// Offline Python AI service endpoints (zero port collisions)
define('SAMBHAV_WHISPER_URL', 'http://127.0.0.1:8765');   // Avatar whisper_server.py
define('SAMBHAV_NLP_URL',     'http://127.0.0.1:8766');   // Avatar nlp_server.py
define('SAMBHAV_SIGN_WS_URL', 'ws://127.0.0.1:8767');     // Sign Recognition server_ws.py
define('SAMBHAV_SIGN_HTTP_URL', 'http://127.0.0.1:8767');

// Database credentials (optional port & SSL for free cloud MySQL like TiDB / Aiven)
define('DB_HOST', getenv('SAMBHAV_DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('SAMBHAV_DB_PORT') ?: '3306');
define('DB_USER', getenv('SAMBHAV_DB_USER') ?: 'root');
define('DB_PASS', getenv('SAMBHAV_DB_PASS') !== false ? getenv('SAMBHAV_DB_PASS') : '');
define('DB_SSL',  getenv('SAMBHAV_DB_SSL') === '1');

function sambhav_db(string $dbName = 'sambhav_platform'): ?PDO {
    static $pool = [];
    if (array_key_exists($dbName, $pool)) {
        return $pool[$dbName];
    }
    try {
        $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname={$dbName};charset=utf8mb4";
        $opts = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_TIMEOUT => 6,
        ];
        if (DB_SSL) {
            $opts[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = false;
            $opts[PDO::MYSQL_ATTR_SSL_CA] = '/etc/ssl/certs/ca-certificates.crt';
        }
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $opts);
        $pool[$dbName] = $pdo;
        return $pdo;
    } catch (Throwable $e) {
        $pool[$dbName] = null;
        return null;
    }
}

function e(?string $s): string {
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function current_user(): ?array {
    if (!empty($_SESSION['sambhav_user']['id'])) {
        $pdo = sambhav_db('sambhav_platform');
        if ($pdo) {
            try {
                $stmt = $pdo->prepare("SELECT id, full_name, email, avatar_photo, role_profile, preferred_lang, default_comm_mode, auto_tts, accessibility_prefs, xp_points, streak_days, created_at FROM users WHERE id = ? LIMIT 1");
                $stmt->execute([(int)$_SESSION['sambhav_user']['id']]);
                $row = $stmt->fetch();
                if ($row) {
                    $_SESSION['sambhav_user'] = $row;
                    return $row;
                }
            } catch (Throwable $ignored) {}
        }
        return $_SESSION['sambhav_user'];
    }
    return null;
}

function is_logged_in(): bool {
    return current_user() !== null;
}

function user_initials(?string $name): string {
    $name = trim((string)$name);
    if ($name === '') return 'S';
    $parts = preg_split('/\s+/', $name);
    $ini = strtoupper(substr($parts[0], 0, 1));
    if (count($parts) > 1) {
        $ini .= strtoupper(substr(end($parts), 0, 1));
    }
    return $ini;
}

function role_label(string $role): string {
    $map = [
        'deaf' => 'Deaf User',
        'hard_of_hearing' => 'Hard of Hearing',
        'non_speaking' => 'Non-speaking',
        'hearing_ally' => 'Hearing Ally',
        'educator' => 'Parent / Educator',
        'kid_learner' => 'Young Learner',
        'other' => 'Community Member',
    ];
    return $map[$role] ?? 'Sambhav Member';
}

function app_url(string $path = ''): string {
    $path = ltrim($path, '/');
    return rtrim(SAMBHAV_BASE_URL, '/') . ($path !== '' ? '/' . $path : '/');
}

function json_out(array $data, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function get_sign_recognition_labels(): array {
    $candidates = [
        __DIR__ . '/../data/sign_labels.json',
        'c:/Users/LENOVO/Desktop/sign_recog/models/labels.json',
    ];
    foreach ($candidates as $p) {
        if (is_file($p)) {
            $d = json_decode((string)file_get_contents($p), true);
            if (is_array($d)) return $d;
        }
    }
    return [];
}
