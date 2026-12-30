<?php
/**
 * Sambhav Contact Form Endpoint
 * - Saves every inquiry reliably in MySQL (sambhav_platform.contact_messages)
 * - Dispatches email to nayak.subham2426@gmail.com via PHP mail() when mail relay is available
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
if ($pdo = sambhav_db('sambhav_platform')) {
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS contact_messages (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(120) NOT NULL,
            email VARCHAR(160) NOT NULL,
            subject VARCHAR(200) DEFAULT 'Sambhav Website Inquiry',
            message TEXT NOT NULL,
            emailed TINYINT(1) DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $stmt = $pdo->prepare("INSERT INTO contact_messages (name, email, subject, message) VALUES (?, ?, ?, ?)");
        $stmt->execute([$name, $email, $subject, $message]);
        $msgId = (int)$pdo->lastInsertId();
        $saved = true;
    } catch (Throwable $e) {
        $msgId = 0;
    }
}

$to = 'nayak.subham2426@gmail.com';
$mailSubject = '[SAMBHAV Contact] ' . preg_replace('/[\r\n]+/', ' ', $subject);
$mailBody = "New message from SAMBHAV website\n\n"
    . "Name: {$name}\n"
    . "Email: {$email}\n"
    . "Date: " . date('Y-m-d H:i:s') . "\n\n"
    . "Message:\n{$message}\n";
$headers = "From: SAMBHAV Platform <no-reply@sambhav.local>\r\n"
    . "Reply-To: " . preg_replace('/[\r\n]+/', '', $email) . "\r\n"
    . "Content-Type: text/plain; charset=UTF-8\r\n";

$emailed = false;
try {
    $emailed = @mail($to, $mailSubject, $mailBody, $headers);
} catch (Throwable $e) {
    $emailed = false;
}

if ($emailed && $saved && !empty($msgId) && isset($pdo)) {
    try {
        $pdo->prepare("UPDATE contact_messages SET emailed = 1 WHERE id = ?")->execute([$msgId]);
    } catch (Throwable $e) {}
}

if ($saved || $emailed) {
    echo json_encode([
        'ok' => true,
        'saved' => $saved,
        'emailed' => $emailed,
        'recipient' => $to,
        'message' => $emailed
            ? 'Thank you. Your message has been sent to our team.'
            : 'Thank you. Your message has been saved and queued for our team at ' . $to . '.',
    ]);
} else {
    echo json_encode(['ok' => false, 'error' => 'Could not save your message right now. Please email ' . $to . ' directly.']);
}
