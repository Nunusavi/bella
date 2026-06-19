<?php
session_start();
header('Content-Type: application/json');

$action = $_GET['action'] ?? '';

if ($action === 'new') {
    $a = rand(2, 12);
    $b = rand(1, 10);
    $_SESSION['captcha_answer'] = $a + $b;
    $_SESSION['captcha_time']   = time();
    echo json_encode(['a' => $a, 'b' => $b]);
    exit;
}

http_response_code(400);
echo json_encode(['error' => 'Unknown action']);
