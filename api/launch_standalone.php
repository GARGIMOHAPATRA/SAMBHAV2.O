<?php
/**
 * Safe local launcher for the UNMODIFIED Standalone Sign Recognition Desktop App:
 *   c:\Users\LENOVO\Desktop\sign_recog\app_standalone.py
 * Works only on localhost (127.0.0.1 / ::1) to keep security clean.
 */
require_once __DIR__ . '/../config/app.php';

$remote = $_SERVER['REMOTE_ADDR'] ?? '';
if (!in_array($remote, ['127.0.0.1', '::1', 'localhost'], true)) {
    json_out(['ok' => false, 'error' => 'Standalone desktop launch is only available on localhost.'], 403);
}

$bat = 'c:\\Users\\LENOVO\\Desktop\\sign_recog\\start_standalone.bat';
$pyScript = 'c:\\Users\\LENOVO\\Desktop\\sign_recog\\app_standalone.py';
if (!is_file($pyScript)) {
    json_out(['ok' => false, 'error' => 'Standalone app_standalone.py not found in Desktop\\sign_recog.'], 404);
}

if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
    if (is_file($bat)) {
        pclose(popen('start "" "' . $bat . '"', 'r'));
    } else {
        pclose(popen('start "Sambhav Standalone Sign AI" cmd /k "cd /d c:\\Users\\LENOVO\\Desktop\\sign_recog && python app_standalone.py"', 'r'));
    }
    json_out([
        'ok' => true,
        'message' => 'Launching standalone app_standalone.py! Close browser camera tabs first if the webcam is busy.',
    ]);
}

json_out(['ok' => false, 'error' => 'Standalone launcher currently targets Windows XAMPP.'], 400);
