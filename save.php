<?php
session_start();
header('Content-Type: application/json');

define('DATA_DIR',  __DIR__ . '/data');
define('DATA_FILE', DATA_DIR . '/registrations.json');

/* ---- Method check ---- */
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit(json_encode(['error' => 'Method not allowed']));
}

/* ---- Honeypot ---- */
if (!empty($_POST['website'])) {
    // Silent success — don't reveal the honeypot
    exit(json_encode(['success' => true]));
}

/* ---- Rate limiting (3 submissions per IP per 10 min) ---- */
$ip      = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
$rateKey = 'rate_' . md5($ip);
$rate    = $_SESSION[$rateKey] ?? ['count' => 0, 'since' => time()];

if (time() - $rate['since'] < 600) {
    if ($rate['count'] >= 3) {
        http_response_code(429);
        exit(json_encode(['error' => 'Too many submissions. Please wait a few minutes and try again.']));
    }
} else {
    $rate = ['count' => 0, 'since' => time()];
}

/* ---- Captcha ---- */
if (!isset($_SESSION['captcha_answer'])) {
    http_response_code(400);
    exit(json_encode(['error' => 'Captcha session missing. Please refresh the page and try again.']));
}

if (time() - ($_SESSION['captcha_time'] ?? 0) > 600) {
    unset($_SESSION['captcha_answer'], $_SESSION['captcha_time']);
    http_response_code(400);
    exit(json_encode(['error' => 'Captcha expired. Please click the refresh icon for a new one.']));
}

$captchaInput = trim($_POST['captcha_answer'] ?? '');
if (!is_numeric($captchaInput) || (int)$captchaInput !== (int)$_SESSION['captcha_answer']) {
    http_response_code(400);
    exit(json_encode(['error' => 'Incorrect captcha answer. Please try again.']));
}

// One-time use — consume immediately
unset($_SESSION['captcha_answer'], $_SESSION['captcha_time']);

/* ---- Field validation ---- */
$name    = trim($_POST['name']    ?? '');
$email   = trim($_POST['email']   ?? '');
$phone   = trim($_POST['phone']   ?? '');
$course  = trim($_POST['course']  ?? '');
$message = trim($_POST['message'] ?? '');

if (!$name || !$email || !$phone || !$course) {
    http_response_code(400);
    exit(json_encode(['error' => 'Please fill in all required fields.']));
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    exit(json_encode(['error' => 'Please enter a valid email address.']));
}

if (strlen($name) > 200 || strlen($email) > 200 || strlen($phone) > 50 || strlen($message) > 2000) {
    http_response_code(400);
    exit(json_encode(['error' => 'One or more fields exceed the maximum length.']));
}

/* ---- Build entry ---- */
$entry = [
    'id'           => uniqid('reg_', true),
    'name'         => $name,
    'email'        => $email,
    'phone'        => $phone,
    'course'       => $course,
    'message'      => $message,
    'submitted_at' => date('c'),
    'ip'           => $ip,
];

/* ---- Save to JSON ---- */
if (!is_dir(DATA_DIR)) {
    mkdir(DATA_DIR, 0755, true);
}

$data = [];
if (file_exists(DATA_FILE)) {
    $raw  = file_get_contents(DATA_FILE);
    $data = json_decode($raw, true) ?? [];
}

$data[] = $entry;

if (file_put_contents(DATA_FILE, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) === false) {
    http_response_code(500);
    exit(json_encode(['error' => 'Could not save your registration. Please try again.']));
}

/* ---- Update rate limit ---- */
$rate['count']++;
$_SESSION[$rateKey] = $rate;

echo json_encode([
    'success' => true,
    'message' => 'Your application has been received. We will be in touch with you soon.',
]);
