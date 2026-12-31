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
define('SAMBHAV_SIGN_WS_URL', getenv('SAMBHAV_SIGN_WS_URL') ?: 'ws://127.0.0.1:8767');     // Sign Recognition server_ws.py
define('SAMBHAV_SIGN_HTTP_URL', getenv('SAMBHAV_SIGN_HTTP_URL') ?: 'http://127.0.0.1:8767');

// Database credentials (optional port & SSL for free cloud MySQL like TiDB / Aiven)
define('DB_HOST', getenv('SAMBHAV_DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('SAMBHAV_DB_PORT') ?: '3306');
define('DB_USER', getenv('SAMBHAV_DB_USER') ?: 'root');
define('DB_PASS', getenv('SAMBHAV_DB_PASS') !== false ? getenv('SAMBHAV_DB_PASS') : '');
define('DB_SSL',  getenv('SAMBHAV_DB_SSL') === '1');

function sambhav_sqlite_platform(): ?PDO {
    static $sqlite = false;
    if ($sqlite !== false) return $sqlite;
    try {
        $dir = __DIR__ . '/../data';
        if (!is_dir($dir)) @mkdir($dir, 0775, true);
        $path = $dir . '/sambhav_platform.sqlite';
        $pdo = new PDO('sqlite:' . $path, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                full_name TEXT NOT NULL,
                email TEXT NOT NULL UNIQUE,
                password_hash TEXT NOT NULL,
                avatar_photo TEXT DEFAULT '',
                role_profile TEXT NOT NULL DEFAULT 'deaf',
                preferred_lang TEXT NOT NULL DEFAULT 'en',
                default_comm_mode TEXT NOT NULL DEFAULT 'text_to_isl',
                auto_tts INTEGER NOT NULL DEFAULT 1,
                accessibility_prefs TEXT DEFAULT NULL,
                xp_points INTEGER NOT NULL DEFAULT 120,
                streak_days INTEGER NOT NULL DEFAULT 3,
                created_at TEXT DEFAULT CURRENT_TIMESTAMP,
                updated_at TEXT DEFAULT CURRENT_TIMESTAMP
            );
            CREATE TABLE IF NOT EXISTS call_history (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER DEFAULT NULL,
                room_code TEXT NOT NULL,
                participant_role TEXT NOT NULL DEFAULT 'deaf',
                status TEXT NOT NULL DEFAULT 'CREATED',
                duration_sec INTEGER NOT NULL DEFAULT 0,
                notes TEXT DEFAULT '',
                created_at TEXT DEFAULT CURRENT_TIMESTAMP
            );
            CREATE TABLE IF NOT EXISTS learning_progress (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL,
                module_slug TEXT NOT NULL,
                completed INTEGER NOT NULL DEFAULT 0,
                score_pct INTEGER NOT NULL DEFAULT 0,
                updated_at TEXT DEFAULT CURRENT_TIMESTAMP,
                UNIQUE(user_id, module_slug)
            );
            CREATE TABLE IF NOT EXISTS platform_feedback (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER DEFAULT NULL,
                name TEXT DEFAULT '',
                category TEXT DEFAULT 'General',
                rating INTEGER DEFAULT 5,
                message TEXT NOT NULL,
                created_at TEXT DEFAULT CURRENT_TIMESTAMP
            );
            CREATE TABLE IF NOT EXISTS contact_messages (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL,
                email TEXT NOT NULL,
                subject TEXT DEFAULT 'Sambhav Website Inquiry',
                message TEXT NOT NULL,
                emailed INTEGER DEFAULT 0,
                created_at TEXT DEFAULT CURRENT_TIMESTAMP
            );
            CREATE TABLE IF NOT EXISTS webrtc_signals (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                room_id TEXT NOT NULL,
                sender_id TEXT NOT NULL,
                msg_type TEXT NOT NULL,
                payload TEXT,
                created_at TEXT DEFAULT CURRENT_TIMESTAMP
            );
            CREATE TABLE IF NOT EXISTS sign_captions (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                room_id TEXT NOT NULL,
                sender_id TEXT NOT NULL,
                sign_label TEXT NOT NULL,
                confidence REAL DEFAULT 0,
                created_at TEXT DEFAULT CURRENT_TIMESTAMP
            );
        ");
        $chk = $pdo->query("SELECT id FROM users WHERE email = 'demo@sambhav.in' LIMIT 1")->fetch();
        if (!$chk) {
            $hash = password_hash('Sambhav@2026', PASSWORD_BCRYPT);
            $pdo->prepare("INSERT INTO users (full_name, email, password_hash, role_profile, preferred_lang, xp_points, streak_days) VALUES (?, ?, ?, 'deaf', 'en', 240, 5)")
                ->execute(['Aarav Sharma', 'demo@sambhav.in', $hash]);
            $uid = (int)$pdo->lastInsertId();
            $pdo->prepare("INSERT OR IGNORE INTO learning_progress (user_id, module_slug, completed, score_pct) VALUES (?, 'zero-greetings', 1, 100), (?, 'level1-alphabet-am', 1, 92), (?, 'level2-daily-words', 0, 45)")
                ->execute([$uid, $uid, $uid]);
            $pdo->prepare("INSERT INTO call_history (user_id, room_code, participant_role, status, duration_sec, notes) VALUES (?, 'SMB-408', 'deaf', 'ENDED', 320, 'Hospital reception demo'), (?, 'EDU-214', 'deaf', 'CREATED', 0, 'ISL tutor check-in')")
                ->execute([$uid, $uid]);
        }
        $sqlite = $pdo;
        return $sqlite;
    } catch (Throwable $e) {
        $sqlite = null;
        return null;
    }
}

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
            PDO::ATTR_TIMEOUT => 3,
        ];
        if (DB_SSL) {
            $opts[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = false;
            $opts[PDO::MYSQL_ATTR_SSL_CA] = '/etc/ssl/certs/ca-certificates.crt';
        }
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $opts);
        $pool[$dbName] = $pdo;
        return $pdo;
    } catch (Throwable $e) {
        // Automatic ultra-fast embedded SQLite fallback ONLY when MySQL is unavailable (e.g. cloud free tier).
        // Local XAMPP always connects to real MySQL above and never hits this branch.
        if ($dbName === 'sambhav_platform' || $dbName === 'sambhav_isl') {
            $fb = sambhav_sqlite_platform();
            $pool[$dbName] = $fb;
            return $fb;
        }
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
