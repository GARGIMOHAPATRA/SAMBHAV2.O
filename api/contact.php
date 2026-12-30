<?php
/**
 * Sambhav Contact Form Endpoint
 * - Anti-bot & genuine Gmail validation (Gmail/Googlemail + DNS MX + honeypot + rate limit)
 * - Saves every inquiry reliably in MySQL (local XAMPP) or SQLite fallback (cloud)
 * - Dispatches email to all 3 team recipients (never exposes emails publicly!)
 */
require_once __DIR__ . '/../config/app.php';
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['ok' => false, 'error' => 'Method not allowed']);
    exit;
}

$raw = file_get_contents('php://input');
$data = json_decode($raw ?: '', true);
if (!is_array($data)) {
    $data = $_POST;
}

// 1. Silent bot honeypot check
if (!empty(trim((string)($data['website'] ?? $data['hp_field'] ?? '')))) {
    echo json_encode(['ok' => false, 'error' => 'Submission rejected.']);
    exit;
}

$name = trim((string)($data['name'] ?? ''));
$email = strtolower(trim((string)($data['email'] ?? '')));
$subject = trim((string)($data['subject'] ?? 'Sambhav Website Inquiry'));
$message = trim((string)($data['message'] ?? ''));

if ($name === '' || mb_strlen($name) < 2 || mb_strlen($name) > 80) {
    echo json_encode(['ok' => false, 'error' => 'Please enter your full name (2–80 characters).']);
    exit;
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['ok' => false, 'error' => 'Please enter a valid email address.']);
    exit;
}

// 2. Genuine Gmail verification (blocks bots, fake domains & throwaway emails)
[$localPart, $domain] = explode('@', $email, 2);
if (!in_array($domain, ['gmail.com', 'googlemail.com'], true)) {
    echo json_encode(['ok' => false, 'error' => 'Please use a genuine @gmail.com address to prevent spam.']);
    exit;
}
if (strlen($localPart) < 4 || preg_match('/^(test|bot|spam|fake|asdf|qwer|admin|noreply|no-reply|user)\d*$/i', $localPart)) {
    echo json_encode(['ok' => false, 'error' => 'Please enter a real Gmail account address.']);
    exit;
}
if (function_exists('checkdnsrr') && !@checkdnsrr($domain, 'MX')) {
    echo json_encode(['ok' => false, 'error' => 'Could not verify Gmail domain. Please try again.']);
    exit;
}

if (mb_strlen($message) < 10 || mb_strlen($message) > 2000) {
    echo json_encode(['ok' => false, 'error' => 'Please write a genuine message (at least 10 characters).']);
    exit;
}
// Block link-spam bots (> 2 URLs in a single message)
if (preg_match_all('/https?:\/\//i', $message) > 2) {
    echo json_encode(['ok' => false, 'error' => 'Please remove extra links from your message.']);
    exit;
}

$saved = false;
$msgId = 0;
$pdo = sambhav_db('sambhav_platform');
if ($pdo) {
    try {
        $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        if ($driver === 'mysql') {
            $pdo->exec("CREATE TABLE IF NOT EXISTS contact_messages (
                id INT AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(120) NOT NULL,
                email VARCHAR(160) NOT NULL,
                subject VARCHAR(200) DEFAULT 'Sambhav Website Inquiry',
                message TEXT NOT NULL,
                emailed TINYINT(1) DEFAULT 0,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        } else {
            $pdo->exec("CREATE TABLE IF NOT EXISTS contact_messages (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL,
                email TEXT NOT NULL,
                subject TEXT DEFAULT 'Sambhav Website Inquiry',
                message TEXT NOT NULL,
                emailed INTEGER DEFAULT 0,
                created_at TEXT DEFAULT CURRENT_TIMESTAMP
            )");
        }

        // 3. Rate limiting: max 2 messages per 15 min per Gmail + block identical duplicate spam
        $recentSql = $driver === 'mysql'
            ? "SELECT COUNT(*) FROM contact_messages WHERE email = ? AND created_at >= (NOW() - INTERVAL 15 MINUTE)"
            : "SELECT COUNT(*) FROM contact_messages WHERE email = ? AND created_at >= datetime('now', '-15 minutes')";
        $rcStmt = $pdo->prepare($recentSql);
        $rcStmt->execute([$email]);
        if ((int)$rcStmt->fetchColumn() >= 2) {
            echo json_encode(['ok' => false, 'error' => 'Please wait a few minutes before sending another message.']);
            exit;
        }

        $dupSql = $driver === 'mysql'
            ? "SELECT COUNT(*) FROM contact_messages WHERE email = ? AND message = ? AND created_at >= (NOW() - INTERVAL 60 MINUTE)"
            : "SELECT COUNT(*) FROM contact_messages WHERE email = ? AND message = ? AND created_at >= datetime('now', '-60 minutes')";
        $dpStmt = $pdo->prepare($dupSql);
        $dpStmt->execute([$email, $message]);
        if ((int)$dpStmt->fetchColumn() >= 1) {
            echo json_encode(['ok' => false, 'error' => 'You have already sent this exact message recently.']);
            exit;
        }

        $stmt = $pdo->prepare("INSERT INTO contact_messages (name, email, subject, message) VALUES (?, ?, ?, ?)");
        $stmt->execute([$name, $email, $subject, $message]);
        $msgId = (int)$pdo->lastInsertId();
        $saved = true;
    } catch (Throwable $e) {
        $saved = false;
    }
}

$primaryTo = 'nayak.subham2426@gmail.com';
$ccList = [
    'gargimohapatra123@gmail.com',
    'mohapatragargi1626@gmail.com',
];
$allRecipients = array_merge([$primaryTo], $ccList);
$mailSubject = '[SAMBHAV Contact] ' . preg_replace('/[\r\n]+/', ' ', $subject);
$emailed = false;

// 4. Primary cloud delivery via FormSubmit (works on Render Free without SMTP passwords!)
try {
    $fsPayload = json_encode([
        'name' => $name,
        'email' => $email,
        '_replyto' => $email,
        '_cc' => implode(',', $ccList),
        '_subject' => $mailSubject,
        'message' => $message,
        '_template' => 'table',
    ]);
    $fsCtx = stream_context_create([
        'http' => [
            'method' => 'POST',
            'header' => "Content-Type: application/json\r\nAccept: application/json\r\nOrigin: https://sambhav-ultimate.onrender.com\r\nReferer: https://sambhav-ultimate.onrender.com/\r\n",
            'content' => $fsPayload,
            'timeout' => 8,
            'ignore_errors' => true,
        ],
    ]);
    $fsResp = @file_get_contents('https://formsubmit.co/ajax/' . $primaryTo, false, $fsCtx);
    if ($fsResp) {
        $fsJson = json_decode($fsResp, true);
        if (!empty($fsJson['success']) && $fsJson['success'] !== 'false') {
            $emailed = true;
        }
    }
} catch (Throwable $e) {
    $emailed = false;
}

// 5. Backup local SMTP / sendmail relay when available
if (!$emailed) {
    $mailBody = "New message from SAMBHAV website\n\n"
        . "Name: {$name}\n"
        . "Sender Gmail: {$email}\n"
        . "Date: " . date('Y-m-d H:i:s') . "\n\n"
        . "Message:\n{$message}\n";
    $headers = "From: SAMBHAV Platform <no-reply@sambhav.local>\r\n"
        . "Reply-To: " . preg_replace('/[\r\n]+/', '', $email) . "\r\n"
        . "Content-Type: text/plain; charset=UTF-8\r\n";
    try {
        $emailed = @mail(implode(', ', $allRecipients), $mailSubject, $mailBody, $headers);
    } catch (Throwable $e) {
        $emailed = false;
    }
}

if ($emailed && $saved && $msgId > 0 && $pdo) {
    try {
        $pdo->prepare("UPDATE contact_messages SET emailed = 1 WHERE id = ?")->execute([$msgId]);
    } catch (Throwable $e) {}
}

if ($saved || $emailed) {
    echo json_encode([
        'ok' => true,
        'saved' => $saved,
        'emailed' => $emailed,
        'message' => $emailed
            ? 'Thank you! Your message has been sent to our team.'
            : 'Thank you! Your message has been received and saved for our team.',
    ]);
} else {
    echo json_encode([
        'ok' => false,
        'error' => 'Could not send your message right now. Please try again shortly.',
    ]);
}
