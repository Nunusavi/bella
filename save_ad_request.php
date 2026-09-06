<?php
session_start();
header('Content-Type: application/json');

require_once __DIR__ . '/logger.php';
ini_set('display_errors', '0'); // never let a raw PHP warning corrupt the JSON response

// Safety net: a fatal error here would otherwise vanish into the server's
// error log with a broken JSON response on the client. Capture it instead.
register_shutdown_function(function () {
    $err = error_get_last();
    if ($err && in_array($err['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        bella_log('error', 'save_ad_request.php', 'Fatal error: ' . $err['message'], ['file' => $err['file'], 'line' => $err['line']]);
        if (!headers_sent()) {
            http_response_code(500);
            header('Content-Type: application/json');
        }
        echo json_encode(['error' => 'Unexpected server error. Please try again.']);
    }
});

define('DATA_DIR',  __DIR__ . '/data');
define('DATA_FILE', DATA_DIR . '/ad_requests.json');

/* ---- Method check ---- */
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit(json_encode(['error' => 'Method not allowed']));
}

/* ---- Honeypot ---- */
if (!empty($_POST['website'])) {
    // Silent success  don't reveal the honeypot
    exit(json_encode(['success' => true]));
}

/* ---- Rate limiting (3 submissions per IP per 10 min)  separate bucket from save.php ---- */
$ip      = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
$rateKey = 'rate_ad_' . md5($ip);
$rate    = $_SESSION[$rateKey] ?? ['count' => 0, 'since' => time()];

if (time() - $rate['since'] < 600) {
    if ($rate['count'] >= 3) {
        bella_log('warning', 'save_ad_request.php', 'Rate limit exceeded', ['ip' => $ip]);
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

// One-time use  consume immediately
unset($_SESSION['captcha_answer'], $_SESSION['captcha_time']);

/* ---- Field validation ---- */
$name    = trim($_POST['name']    ?? '');
$email   = trim($_POST['email']   ?? '');
$phone   = trim($_POST['phone']   ?? '');
$package = trim($_POST['course']  ?? ''); // form field name is "course" so it reuses the shared enroll-form JS
$message = trim($_POST['message'] ?? '');

if (!$name || !$email || !$phone || !$package) {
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
    'id'           => 'ad_' . bin2hex(random_bytes(12)),
    'name'         => $name,
    'email'        => $email,
    'phone'        => $phone,
    'package'      => $package,
    'message'      => $message,
    'submitted_at' => date('c'),
    'ip'           => $ip,
];

/* ---- Save to JSON (locked read-modify-write so concurrent submissions can't clobber each other) ---- */
if (!is_dir(DATA_DIR)) {
    mkdir(DATA_DIR, 0755, true);
}

$fp = fopen(DATA_FILE, 'c+');
if ($fp === false || !flock($fp, LOCK_EX)) {
    if ($fp) fclose($fp);
    bella_log('error', 'save_ad_request.php', 'Could not open or lock ad_requests file', ['file' => DATA_FILE]);
    http_response_code(500);
    exit(json_encode(['error' => 'Could not save your request. Please try again.']));
}

$raw  = stream_get_contents($fp);
$data = json_decode($raw, true);
if (!is_array($data)) $data = [];
$data[] = $entry;

$json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
ftruncate($fp, 0);
rewind($fp);
$written = fwrite($fp, $json);
fflush($fp);
flock($fp, LOCK_UN);
fclose($fp);

if ($written === false) {
    bella_log('error', 'save_ad_request.php', 'Failed to write ad_requests file', ['file' => DATA_FILE]);
    http_response_code(500);
    exit(json_encode(['error' => 'Could not save your request. Please try again.']));
}

/* ---- Update rate limit ---- */
$rate['count']++;
$_SESSION[$rateKey] = $rate;

/* ---- Confirmation email (best-effort  a delivery failure never fails the request) ---- */
sendAdRequestConfirmationEmail($name, $email, $package);

echo json_encode([
    'success' => true,
    'message' => 'Your request has been received. We will be in touch with you soon.',
]);

/**
 * Sends a confirmation email via PHP's mail(), which on a cPanel host is
 * handed straight to the server's local Exim/sendmail MTA  no SMTP
 * credentials needed. mail() only confirms local hand-off, not delivery, so
 * a failure here is logged but never blocks the already-saved submission.
 */
function sendAdRequestConfirmationEmail(string $name, string $email, string $package): void
{
    $siteName  = 'Bella Training Center';
    $siteEmail = 'contact@bellatrainingcenter.com';
    $sitePhone = '+251 98 273 8888';

    // Strip newlines from values that end up near headers/greeting  cheap
    // defense against header injection via a crafted name/package field.
    $safeName    = trim(preg_replace('/[\r\n]+/', ' ', $name));
    $safePackage = trim(preg_replace('/[\r\n]+/', ' ', $package));

    $subject = "We've received your ad request  {$siteName}";

    $body = "Hi {$safeName},\n\n"
        . "Thanks for reaching out to {$siteName} about our social media ad package: {$safePackage}. "
        . "We've received your request and a member of our team will be in touch with you shortly to get your campaign live.\n\n"
        . "If you have any immediate questions, feel free to reach us directly:\n"
        . "Phone: {$sitePhone}\n"
        . "Email: {$siteEmail}\n\n"
        . " {$siteName}\n";

    $headers = "From: {$siteName} <{$siteEmail}>\r\n"
        . "Reply-To: {$siteEmail}\r\n"
        . "Content-Type: text/plain; charset=UTF-8\r\n";

    // -f sets the envelope sender so the local MTA doesn't fall back to a
    // generic server address, which otherwise hurts inbox deliverability.
    if (!@mail($email, $subject, $body, $headers, "-f{$siteEmail}")) {
        bella_log('warning', 'save_ad_request.php', 'Confirmation email not accepted by local mail transport', ['to' => $email]);
    }
}
