<?php
/**
 * Sambhav Contact Form Endpoint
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

$name = trim((string)($data['name'] ?? ''));
$email = trim((string)($data['email'] ?? ''));
$subject = trim((string)($data['subject'] ?? 'Sambhav Website Inquiry'));
$message = trim((string)($data['message'] ?? ''));

if ($name === '' || mb_strlen($name) < 2) {
    echo json_encode(['ok' => false, 'error' => 'Please enter your name.']);
    exit;
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['ok' => false, 'error' => 'Please enter a valid email address.']);
    exit;
}
if ($message === '' || mb_strlen($message) < 5) {
    echo json_encode(['ok' => false, 'error' => 'Please enter your message.']);
    exit;
}

$saved = false;
$msgId = 0;
if ($pdo = sambhav_db('sambhav_platform')) {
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

// 1. Primary cloud delivery via FormSubmit (works on Render Free with zero SMTP passwords!)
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

// 2. Backup local SMTP / sendmail relay when available
if (!$emailed) {
    $mailBody = "New message from SAMBHAV website\n\n"
        . "Name: {$name}\n"
        . "Email: {$email}\n"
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

if ($emailed && $saved && $msgId > 0 && isset($pdo)) {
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
