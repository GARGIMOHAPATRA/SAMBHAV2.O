<?php
require_once __DIR__ . '/../config/app.php';

$avatarItems = [];
$avDb = sambhav_db('sambhav_avatar');
if ($avDb) {
    try {
        $rows = $avDb->query("SELECT term, category, description, is_verified FROM sign_dictionary WHERE term <> 'DEFAULT_POSE' ORDER BY FIELD(category,'PHRASE','WORD','ALPHABET'), term ASC")->fetchAll();
        $avatarItems = $rows;
    } catch (Throwable $e) {}
}

$recogLabels = get_sign_recognition_labels();

json_out([
    'ok' => true,
    'avatar_count' => count($avatarItems),
    'recog_count' => count($recogLabels),
    'avatar_signs' => $avatarItems,
    'recog_labels' => $recogLabels,
]);
