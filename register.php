<?php
// ==================== register.php ====================
// Multi-step registration with photo and ID uploads
// Security improvements: CSRF, file handling, validation
// =====================================================

require_once __DIR__ . '/logger.php';

// ------------------ Configuration ------------------
$dataFile = __DIR__ . '/data/registrations.json';
$uploadDir = __DIR__ . '/uploads/registrations/';
$maxFileSize = 5 * 1024 * 1024; // 5MB
$allowedMimeTypes = ['image/jpeg', 'image/png', 'image/gif'];

// ------------------ Initialization ------------------
// Create data directory with .htaccess protection
if (!file_exists(dirname($dataFile))) {
    mkdir(dirname($dataFile), 0755, true);
}
if (!file_exists($dataFile)) {
    file_put_contents($dataFile, json_encode([]));
}
// Protect data directory from direct web access
$htaccessData = dirname($dataFile) . '/.htaccess';
if (!file_exists($htaccessData)) {
    file_put_contents($htaccessData, "Require all denied\n");
}

// Create uploads directory and protect it
if (!file_exists($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}
$htaccessUploads = $uploadDir . '.htaccess';
if (!file_exists($htaccessUploads)) {
    // Disable PHP execution and directory listing
    file_put_contents($htaccessUploads, "Options -Indexes\nRemoveHandler .php .phtml .php3 .php4 .php5 .php7 .php8\nphp_flag engine off\n");
}

// ------------------ Helper Functions ------------------

/**
 * Stateless CSRF: a signed, timestamped token instead of $_SESSION.
 *
 * The 4-step wizard plus three photo uploads routinely takes longer than
 * PHP's default session GC lifetime (~24 min) on a slow connection, which
 * silently invalidated the session-stored token and failed the submission
 * with no way to recover without starting over. Signing a timestamp with a
 * server-side secret removes the session dependency entirely while still
 * proving the token was issued by this server, recently.
 */
function bellaCsrfSecret()
{
    static $secret = null;
    if ($secret !== null) return $secret;

    $path = __DIR__ . '/data/.csrf_secret.php';
    if (!is_dir(dirname($path))) {
        mkdir(dirname($path), 0755, true);
    }
    if (!file_exists($path)) {
        $generated = bin2hex(random_bytes(32));
        file_put_contents($path, "<?php\nreturn " . var_export($generated, true) . ";\n");
        @chmod($path, 0600);
    }
    $secret = include $path;
    return $secret;
}

function bellaCsrfToken()
{
    $ts = time();
    $sig = hash_hmac('sha256', (string)$ts, bellaCsrfSecret());
    return $ts . '.' . $sig;
}

function bellaCsrfValid($token, $maxAgeSeconds = 14400)
{ // 4 hour window
    if (!is_string($token) || strpos($token, '.') === false) return false;
    [$ts, $sig] = explode('.', $token, 2);
    if (!ctype_digit($ts)) return false;
    if (abs(time() - (int)$ts) > $maxAgeSeconds) return false;
    $expected = hash_hmac('sha256', $ts, bellaCsrfSecret());
    return hash_equals($expected, $sig);
}

function loadRegistrations($file)
{
    $json = file_get_contents($file);
    if ($json === false) {
        bella_log('error', 'register.php', 'Failed to read registrations file', ['file' => $file]);
        return [];
    }
    $data = json_decode($json, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        bella_log('error', 'register.php', 'JSON decode error reading registrations file', ['error' => json_last_error_msg()]);
        return [];
    }
    return $data ?? [];
}

/**
 * Runs $fn(currentData) inside an exclusive file lock and, if it returns
 * ['write' => true, 'data' => ...], persists that back before releasing the
 * lock. Doing the duplicate check and the append inside one locked critical
 * section (rather than reading once, then writing later) closes a race
 * where two near-simultaneous submissions could each read a stale copy and
 * the second write silently drops the first registration.
 */
function withRegistrationsLock($file, callable $fn)
{
    if (!file_exists($file)) {
        file_put_contents($file, json_encode([]));
    }
    $fp = fopen($file, 'c+');
    if ($fp === false) {
        bella_log('error', 'register.php', 'Cannot open registrations file', ['file' => $file]);
        return ['error' => 'lock_failed'];
    }
    if (!flock($fp, LOCK_EX)) {
        fclose($fp);
        bella_log('error', 'register.php', 'Could not acquire lock on registrations file', ['file' => $file]);
        return ['error' => 'lock_failed'];
    }

    $raw = stream_get_contents($fp);
    $data = json_decode($raw, true);
    if (!is_array($data)) $data = [];

    $result = $fn($data);

    if (!empty($result['write'])) {
        $json = json_encode($result['data'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        ftruncate($fp, 0);
        rewind($fp);
        fwrite($fp, $json);
        fflush($fp);
    }

    flock($fp, LOCK_UN);
    fclose($fp);
    return $result;
}

function generateSecureId()
{
    return 'reg_' . bin2hex(random_bytes(12)); // 24 hex chars + prefix
}

function logError($message)
{
    bella_log('error', 'register.php', $message);
}

/** Detects EXIF rotation on phone-captured JPEGs and applies it to pixel data
 *  before resizing, so photos taken sideways don't get saved sideways. */
function applyExifOrientation($img, string $sourcePath, int $type)
{
    if ($type !== IMAGETYPE_JPEG || !function_exists('exif_read_data')) {
        return $img;
    }
    $exif = @exif_read_data($sourcePath);
    if (!is_array($exif) || empty($exif['Orientation'])) {
        return $img;
    }
    switch ((int)$exif['Orientation']) {
        case 3:
            $img = imagerotate($img, 180, 0);
            break;
        case 6:
            $img = imagerotate($img, -90, 0);
            break;
        case 8:
            $img = imagerotate($img, 90, 0);
            break;
    }
    return $img;
}

/**
 * Resize and crop image to exact dimensions (3:4 ratio)
 * Handles transparency for PNG/GIF
 */
function cropTo3x4($sourcePath, $destPath, $targetWidth = 600, $targetHeight = 800, $quality = 85)
{
    if (!function_exists('imagecreatetruecolor')) {
        return 'GD library is not available.';
    }

    $imageInfo = @getimagesize($sourcePath);
    if ($imageInfo === false) {
        return 'Invalid image file.';
    }
    list($w, $h, $type) = $imageInfo;

    $src = null;
    switch ($type) {
        case IMAGETYPE_JPEG:
            $src = @imagecreatefromjpeg($sourcePath);
            break;
        case IMAGETYPE_PNG:
            $src = @imagecreatefrompng($sourcePath);
            break;
        case IMAGETYPE_GIF:
            $src = @imagecreatefromgif($sourcePath);
            break;
        default:
            return 'Unsupported image type.';
    }
    if (!$src) {
        return 'Failed to load image.';
    }
    $src = applyExifOrientation($src, $sourcePath, $type);
    $w = imagesx($src);
    $h = imagesy($src);

    $targetRatio = $targetWidth / $targetHeight;
    $srcRatio = $w / $h;

    if ($srcRatio > $targetRatio) {
        $newW = $h * $targetRatio;
        $newH = $h;
        $srcX = ($w - $newW) / 2;
        $srcY = 0;
    } else {
        $newW = $w;
        $newH = $w / $targetRatio;
        $srcX = 0;
        $srcY = ($h - $newH) / 2;
    }

    $thumb = imagecreatetruecolor($targetWidth, $targetHeight);
    if (!$thumb) {
        imagedestroy($src);
        return 'Failed to create destination image.';
    }

    $white = imagecolorallocate($thumb, 255, 255, 255);
    imagefill($thumb, 0, 0, $white);

    if (!imagecopyresampled($thumb, $src, 0, 0, (int)$srcX, (int)$srcY, $targetWidth, $targetHeight, (int)$newW, (int)$newH)) {
        imagedestroy($src);
        imagedestroy($thumb);
        return 'Failed to resize image.';
    }

    if (!imagejpeg($thumb, $destPath, $quality)) {
        imagedestroy($src);
        imagedestroy($thumb);
        return 'Failed to save image.';
    }

    imagedestroy($src);
    imagedestroy($thumb);
    return true;
}

/**
 * Resize image to a maximum dimension and save as JPEG
 */
function resizeImageToMax($sourcePath, $destPath, $maxDim = 1200, $quality = 85)
{
    if (!function_exists('imagecreatetruecolor')) {
        return 'GD library is not available.';
    }

    $imageInfo = @getimagesize($sourcePath);
    if ($imageInfo === false) {
        return 'Invalid image file.';
    }
    list($w, $h, $type) = $imageInfo;

    $src = null;
    switch ($type) {
        case IMAGETYPE_JPEG:
            $src = @imagecreatefromjpeg($sourcePath);
            break;
        case IMAGETYPE_PNG:
            $src = @imagecreatefrompng($sourcePath);
            break;
        case IMAGETYPE_GIF:
            $src = @imagecreatefromgif($sourcePath);
            break;
        default:
            return 'Unsupported image type.';
    }
    if (!$src) {
        return 'Failed to load image.';
    }
    $src = applyExifOrientation($src, $sourcePath, $type);
    $w = imagesx($src);
    $h = imagesy($src);

    if ($w > $maxDim || $h > $maxDim) {
        $ratio = $w / $h;
        if ($ratio > 1) {
            $newW = $maxDim;
            $newH = (int)($maxDim / $ratio);
        } else {
            $newH = $maxDim;
            $newW = (int)($maxDim * $ratio);
        }
    } else {
        $newW = $w;
        $newH = $h;
    }

    $resized = imagecreatetruecolor($newW, $newH);
    if (!$resized) {
        imagedestroy($src);
        return 'Failed to create destination image.';
    }

    $white = imagecolorallocate($resized, 255, 255, 255);
    imagefill($resized, 0, 0, $white);

    if (!imagecopyresampled($resized, $src, 0, 0, 0, 0, $newW, $newH, $w, $h)) {
        imagedestroy($src);
        imagedestroy($resized);
        return 'Failed to resize image.';
    }

    if (!imagejpeg($resized, $destPath, $quality)) {
        imagedestroy($src);
        imagedestroy($resized);
        return 'Failed to save image.';
    }

    imagedestroy($src);
    imagedestroy($resized);
    return true;
}

// ------------------ CSRF Protection ------------------
$csrf_token = bellaCsrfToken();

// ------------------ Handle POST ------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    ini_set('display_errors', '0'); // never let a raw PHP warning corrupt the JSON response

    // Guard against post_max_size silently discarding the whole submission:
    // when that happens PHP hands us empty $_POST/$_FILES with no per-file
    // error, which otherwise surfaces as a confusing "field is required".
    if (empty($_POST) && empty($_FILES) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        bella_log('warning', 'register.php', 'Submission exceeded server post_max_size limit', ['content_length' => $_SERVER['CONTENT_LENGTH'] ?? null]);
        http_response_code(413);
        echo json_encode(['success' => false, 'message' => 'Your photos were too large for the server to accept. Please use smaller images (under 5MB each) and try again.']);
        exit;
    }

    // Safety net: any uncaught error below still returns valid JSON instead
    // of a raw PHP error page that breaks the client's res.json() parsing.
    register_shutdown_function(function () {
        $err = error_get_last();
        if ($err && in_array($err['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
            bella_log('error', 'register.php', 'Fatal error: ' . $err['message'], ['file' => $err['file'], 'line' => $err['line']]);
            if (!headers_sent()) {
                http_response_code(500);
                header('Content-Type: application/json');
            }
            echo json_encode(['success' => false, 'message' => 'Unexpected server error. Please try again.']);
        }
    });

    try {

        // Honeypot
        if (!empty($_POST['website'])) {
            bella_log('info', 'register.php', 'Honeypot triggered  submission silently rejected as spam');
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Spam detected.']);
            exit;
        }

        // CSRF check
        if (!bellaCsrfValid($_POST['csrf_token'] ?? '')) {
            bella_log('warning', 'register.php', 'CSRF token invalid or expired');
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Your session expired. Please refresh the page and try again.']);
            exit;
        }

        // Collect and sanitize fields
        $fields = ['full_name', 'email', 'phone', 'dob', 'gender', 'nationality', 'prev_edu', 'institution', 'grad_year', 'major', 'program', 'schedule', 'goals', 'fyda_id'];
        $input = [];
        foreach ($fields as $f) {
            $input[$f] = trim($_POST[$f] ?? '');
        }

        // ----- Basic Validation -----
        $errors = [];

        // Full name: required, max 100 chars
        if (empty($input['full_name'])) {
            $errors[] = 'Full name is required.';
        } elseif (mb_strlen($input['full_name']) > 100) {
            $errors[] = 'Full name must be at most 100 characters.';
        }

        // Email: required, valid, max 255
        if (empty($input['email']) || !filter_var($input['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Valid email is required.';
        } elseif (strlen($input['email']) > 255) {
            $errors[] = 'Email must be at most 255 characters.';
        }

        // Phone: required, basic format
        if (empty($input['phone'])) {
            $errors[] = 'Phone number is required.';
        } elseif (!preg_match('/^\+?[0-9\s\-()]{7,20}$/', $input['phone'])) {
            $errors[] = 'Please enter a valid phone number.';
        }

        // Date of birth: required, valid date, age >= 16
        if (empty($input['dob'])) {
            $errors[] = 'Date of birth is required.';
        } else {
            $dobObj = DateTime::createFromFormat('Y-m-d', $input['dob']);
            $dobErrors = DateTime::getLastErrors();
            if ($dobObj === false || $dobErrors['warning_count'] > 0 || $dobErrors['error_count'] > 0) {
                $errors[] = 'Please enter a valid date of birth.';
            } else {
                $now = new DateTime();
                $age = $now->diff($dobObj)->y;
                if ($age < 16) {
                    $errors[] = 'You must be at least 16 years old.';
                }
            }
        }

        // Education level: required, whitelist
        $allowedEducation = ['High School', 'Some College', "Bachelor's Degree", "Master's Degree", 'Other'];
        if (empty($input['prev_edu'])) {
            $errors[] = 'Education level is required.';
        } elseif (!in_array($input['prev_edu'], $allowedEducation, true)) {
            $errors[] = 'Invalid education level selected.';
        }

        // Program: required, whitelist
        $allowedPrograms = ['Filmmaking', 'Photography', 'Graphic Design', 'Animation', 'Illustration', 'Art Direction'];
        if (empty($input['program'])) {
            $errors[] = 'Program of interest is required.';
        } elseif (!in_array($input['program'], $allowedPrograms, true)) {
            $errors[] = 'Invalid program selected.';
        }

        // Fyda ID: required, 16 digits
        if (empty($input['fyda_id']) || !preg_match('/^[0-9]{16}$/', $input['fyda_id'])) {
            $errors[] = 'A valid 16-digit Fyda ID is required.';
        }

        // Optional fields length validation
        $maxLengths = [
            'gender' => 30,
            'nationality' => 50,
            'institution' => 150,
            'grad_year' => 4,
            'major' => 100,
            'goals' => 500,
            'schedule' => 30
        ];
        foreach ($maxLengths as $field => $max) {
            if (isset($input[$field]) && mb_strlen($input[$field]) > $max) {
                $errors[] = ucfirst(str_replace('_', ' ', $field)) . " must be at most $max characters.";
            }
        }

        // Validate gender and schedule if provided (optional)
        if (!empty($input['gender']) && !in_array($input['gender'], ['Female', 'Male', 'Non-binary', 'Prefer not to say'], true)) {
            $errors[] = 'Invalid gender selection.';
        }
        if (!empty($input['schedule']) && !in_array($input['schedule'], ['Morning', 'Afternoon', 'Evening', 'Weekend', 'Flexible'], true)) {
            $errors[] = 'Invalid schedule selection.';
        }

        // ----- File Upload Validation (but not processing yet) -----
        $fileErrors = [];
        $fileFields = ['student_photo' => 'photo.jpg', 'id_front' => 'id_front.jpg', 'id_back' => 'id_back.jpg'];

        foreach ($fileFields as $field => $filename) {
            if (!isset($_FILES[$field])) {
                $fileErrors[] = ucfirst(str_replace('_', ' ', $field)) . ' is required.';
                continue;
            }
            $file = $_FILES[$field];

            if ($file['error'] !== UPLOAD_ERR_OK) {
                if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {
                    $fileErrors[] = ucfirst(str_replace('_', ' ', $field)) . ' exceeds the maximum file size.';
                } else {
                    $fileErrors[] = 'Error uploading ' . ucfirst(str_replace('_', ' ', $field)) . '.';
                }
                continue;
            }

            if ($file['size'] > $maxFileSize) {
                $fileErrors[] = ucfirst(str_replace('_', ' ', $field)) . ' must be smaller than 5MB.';
                continue;
            }

            // Determine MIME type
            if (function_exists('finfo_open')) {
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $mime = finfo_file($finfo, $file['tmp_name']);
                finfo_close($finfo);
            } else {
                $imgInfo = @getimagesize($file['tmp_name']);
                $mime = $imgInfo ? ($imgInfo['mime'] ?? '') : '';
            }

            if (!in_array($mime, $allowedMimeTypes, true)) {
                $fileErrors[] = ucfirst(str_replace('_', ' ', $field)) . ' must be a JPG, PNG, or GIF image.';
                continue;
            }

            // Additional integrity check
            $imgInfo = @getimagesize($file['tmp_name']);
            if ($imgInfo === false) {
                $fileErrors[] = ucfirst(str_replace('_', ' ', $field)) . ' is not a valid image.';
                continue;
            }
        }

        // If any errors, return early
        if (!empty($errors) || !empty($fileErrors)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => implode(' ', array_merge($errors, $fileErrors))]);
            exit;
        }

        // ----- Duplicate Check (early, best-effort  fails fast before asking for photo uploads) -----
        $registrations = loadRegistrations($dataFile);
        foreach ($registrations as $reg) {
            if (isset($reg['email']) && strtolower($reg['email']) === strtolower($input['email'])) {
                http_response_code(409);
                echo json_encode(['success' => false, 'message' => 'This email is already registered.']);
                exit;
            }
            if (isset($reg['fyda_id']) && $reg['fyda_id'] === $input['fyda_id']) {
                http_response_code(409);
                echo json_encode(['success' => false, 'message' => 'This Fyda ID is already registered.']);
                exit;
            }
        }

        // ----- Process Uploads -----
        $regId = generateSecureId();
        $regFolder = $uploadDir . $regId . '/';
        if (!mkdir($regFolder, 0755, true) && !is_dir($regFolder)) {
            logError('Failed to create folder: ' . $regFolder);
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Server error during upload.']);
            exit;
        }

        $uploadedPaths = [];
        $processingErrors = [];

        foreach ($fileFields as $field => $filename) {
            $tmp = $_FILES[$field]['tmp_name'];
            $dest = $regFolder . $filename; // all saved as .jpg

            if ($field === 'student_photo') {
                $result = cropTo3x4($tmp, $dest, 600, 800);
            } else {
                $result = resizeImageToMax($tmp, $dest, 1200);
            }

            if ($result !== true) {
                // If GD is missing, fallback to moving file as-is
                if (strpos($result, 'GD library is not available') !== false) {
                    if (move_uploaded_file($tmp, $dest)) {
                        $uploadedPaths[$field] = 'uploads/registrations/' . $regId . '/' . $filename;
                        continue;
                    } else {
                        $processingErrors[] = ucfirst(str_replace('_', ' ', $field)) . ': Failed to move file.';
                    }
                } else {
                    $processingErrors[] = ucfirst(str_replace('_', ' ', $field)) . ': ' . $result;
                }
            } else {
                $uploadedPaths[$field] = 'uploads/registrations/' . $regId . '/' . $filename;
            }
        }

        if (!empty($processingErrors)) {
            logError('Image processing failed for ' . $regId . ': ' . implode(' ', $processingErrors));
            // Clean up any created files/folder
            array_map('unlink', glob($regFolder . '*'));
            rmdir($regFolder);
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => implode(' ', $processingErrors)]);
            exit;
        }

        // ----- Build Record & Save -----
        $record = $input;
        $record['id'] = $regId;
        $record['submitted_at'] = date('Y-m-d H:i:s');
        foreach ($uploadedPaths as $key => $path) {
            $record[$key] = $path;
        }

        // Re-check duplicates and append inside a single locked transaction, so
        // two near-simultaneous submissions can't each read a stale copy and
        // have the second write silently erase the first registration.
        $saveResult = withRegistrationsLock($dataFile, function ($currentData) use ($record, $input) {
            foreach ($currentData as $reg) {
                if (isset($reg['email']) && strtolower($reg['email']) === strtolower($input['email'])) {
                    return ['write' => false, 'error' => 'duplicate_email'];
                }
                if (isset($reg['fyda_id']) && $reg['fyda_id'] === $input['fyda_id']) {
                    return ['write' => false, 'error' => 'duplicate_fyda'];
                }
            }
            $currentData[] = $record;
            return ['write' => true, 'data' => $currentData];
        });

        if (!empty($saveResult['error'])) {
            // Clean up uploaded files  the registration was not saved
            array_map('unlink', glob($regFolder . '*'));
            rmdir($regFolder);

            $messages = [
                'duplicate_email' => 'This email is already registered.',
                'duplicate_fyda'  => 'This Fyda ID is already registered.',
                'lock_failed'     => 'Failed to save registration. Please try again.',
            ];
            $code = strpos($saveResult['error'], 'duplicate_') === 0 ? 409 : 500;
            http_response_code($code);
            echo json_encode(['success' => false, 'message' => $messages[$saveResult['error']] ?? 'Failed to save registration.']);
            exit;
        }

        echo json_encode(['success' => true, 'message' => 'Registration successful!']);
        exit;
    } catch (Throwable $e) {
        logError('Uncaught exception: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Unexpected server error. Please try again.']);
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register · Bella Training Center</title>
    <link rel="icon" type="image/png" href="images/Artboard 7@4x.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,300;0,9..144,400;0,9..144,600;0,9..144,700;1,9..144,400;1,9..144,500;1,9..144,600&family=Public+Sans:wght@300;400;500&family=IBM+Plex+Mono:wght@400;500&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <style>
        /* ---- original registration styles ---- */
        .register-hero {
            min-height: 40vh;
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            padding: 6rem 1.5rem 3rem;
            position: relative;
            background: #0b0a0a;
        }

        .register-hero::after {
            content: '';
            position: absolute;
            inset: 0;
            background: radial-gradient(ellipse at 30% 20%, rgba(184, 142, 77, 0.08) 0%, transparent 70%), radial-gradient(ellipse at 70% 80%, rgba(184, 142, 77, 0.05) 0%, transparent 60%);
            pointer-events: none;
        }

        .register-hero-content {
            position: relative;
            z-index: 2;
        }

        .register-hero .hero-overline {
            font-family: 'IBM Plex Mono', monospace;
            font-size: 0.75rem;
            letter-spacing: 0.3em;
            text-transform: uppercase;
            color: #b88e4d;
            display: inline-block;
            margin-bottom: 0.75rem;
            border: 1px solid rgba(184, 142, 77, 0.25);
            padding: 0.35rem 1.2rem;
            border-radius: 100px;
        }

        .register-hero h1 {
            font-family: 'Fraunces', serif;
            font-weight: 700;
            font-size: clamp(2.4rem, 10vw, 5rem);
            line-height: 1.05;
            letter-spacing: -0.02em;
            color: #f5ede4;
            margin-bottom: 0.5rem;
        }

        .register-hero h1 em {
            font-style: italic;
            color: #b88e4d;
        }

        .register-hero .hero-sub {
            font-family: 'Public Sans', sans-serif;
            font-weight: 300;
            font-size: 1.1rem;
            color: rgba(245, 237, 228, 0.6);
            max-width: 500px;
            margin: 0 auto;
            letter-spacing: 0.02em;
        }

        .wizard-container {
            background: #0f0e0e;
            padding: 3rem 0 5rem;
        }

        .wizard-steps {
            display: flex;
            justify-content: center;
            gap: 0.5rem;
            margin-bottom: 3.5rem;
            flex-wrap: wrap;
        }

        .wizard-step-indicator {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-family: 'Public Sans', sans-serif;
            font-size: 0.75rem;
            font-weight: 500;
            letter-spacing: 0.05em;
            text-transform: uppercase;
            color: rgba(245, 237, 228, 0.25);
            transition: color 0.3s ease;
        }

        .wizard-step-indicator .step-num {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 32px;
            height: 32px;
            border-radius: 50%;
            border: 1.5px solid rgba(245, 237, 228, 0.12);
            font-family: 'IBM Plex Mono', monospace;
            font-size: 0.75rem;
            color: rgba(245, 237, 228, 0.25);
            transition: all 0.3s ease;
        }

        .wizard-step-indicator.active .step-num {
            border-color: #b88e4d;
            color: #f5ede4;
            background: rgba(184, 142, 77, 0.12);
        }

        .wizard-step-indicator.active {
            color: #f5ede4;
        }

        .wizard-step-indicator.done .step-num {
            border-color: #b88e4d;
            color: #b88e4d;
            background: rgba(184, 142, 77, 0.08);
        }

        .wizard-step-indicator.done {
            color: rgba(245, 237, 228, 0.5);
        }

        .wizard-step-indicator .step-label {
            display: none;
        }

        @media (min-width: 640px) {
            .wizard-step-indicator .step-label {
                display: inline;
            }
        }

        .wizard-panel {
            display: none;
            animation: fadeSlideUp 0.45s ease forwards;
        }

        .wizard-panel.active {
            display: block;
        }

        @keyframes fadeSlideUp {
            0% {
                opacity: 0;
                transform: translateY(18px);
            }

            100% {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .wizard-panel .panel-title {
            font-family: 'Fraunces', serif;
            font-weight: 600;
            font-size: 1.8rem;
            color: #f5ede4;
            margin-bottom: 0.25rem;
        }

        .wizard-panel .panel-desc {
            font-family: 'Public Sans', sans-serif;
            font-weight: 300;
            color: rgba(245, 237, 228, 0.5);
            font-size: 0.95rem;
            margin-bottom: 2rem;
        }

        .register-form .form-group {
            margin-bottom: 1.5rem;
        }

        .register-form label {
            display: block;
            font-family: 'Public Sans', sans-serif;
            font-size: 0.75rem;
            font-weight: 500;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            color: rgba(245, 237, 228, 0.5);
            margin-bottom: 0.35rem;
        }

        .register-form label .required {
            color: #b88e4d;
            margin-left: 0.1rem;
        }

        .register-form input,
        .register-form select,
        .register-form textarea {
            width: 100%;
            padding: 0.85rem 1rem;
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid rgba(255, 255, 255, 0.06);
            border-radius: 8px;
            font-family: 'Public Sans', sans-serif;
            font-size: 0.95rem;
            color: #f5ede4;
            transition: border-color 0.25s ease, box-shadow 0.25s ease;
            outline: none;
        }

        .register-form input:focus,
        .register-form select:focus,
        .register-form textarea:focus {
            border-color: rgba(184, 142, 77, 0.5);
            box-shadow: 0 0 0 3px rgba(184, 142, 77, 0.08);
        }

        .register-form input::placeholder,
        .register-form textarea::placeholder {
            color: rgba(245, 237, 228, 0.2);
        }

        .register-form select {
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8' viewBox='0 0 12 8'%3E%3Cpath d='M1 1l5 5 5-5' stroke='%23b88e4d' stroke-width='1.5' fill='none' stroke-linecap='round'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 1rem center;
            cursor: pointer;
        }

        .register-form select option {
            background: #1a1818;
            color: #f5ede4;
        }

        .register-form .form-row {
            display: grid;
            grid-template-columns: 1fr;
            gap: 1rem;
        }

        @media (min-width: 640px) {
            .register-form .form-row {
                grid-template-columns: 1fr 1fr;
            }
        }

        .wizard-nav {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 2.5rem;
            padding-top: 2rem;
            border-top: 1px solid rgba(255, 255, 255, 0.04);
            gap: 1rem;
            flex-wrap: wrap;
        }

        .wizard-nav .btn {
            font-family: 'Public Sans', sans-serif;
            font-weight: 500;
            font-size: 0.85rem;
            padding: 0.75rem 2rem;
            border-radius: 100px;
            border: none;
            cursor: pointer;
            transition: all 0.25s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.6rem;
            background: transparent;
            color: rgba(245, 237, 228, 0.5);
            border: 1px solid rgba(255, 255, 255, 0.06);
        }

        .wizard-nav .btn:hover {
            background: rgba(255, 255, 255, 0.04);
            color: #f5ede4;
        }

        .wizard-nav .btn-primary {
            background: #b88e4d;
            color: #0b0a0a;
            border-color: #b88e4d;
        }

        .wizard-nav .btn-primary:hover {
            background: #c9a15e;
            border-color: #c9a15e;
            color: #0b0a0a;
        }

        .wizard-nav .btn-primary:disabled {
            opacity: 0.4;
            cursor: not-allowed;
            pointer-events: none;
        }

        .wizard-nav .btn-secondary {
            background: transparent;
            color: rgba(245, 237, 228, 0.4);
            border: 1px solid rgba(255, 255, 255, 0.06);
        }

        .wizard-nav .btn-secondary:hover {
            background: rgba(255, 255, 255, 0.04);
            color: #f5ede4;
        }

        .review-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 1.5rem;
            background: rgba(255, 255, 255, 0.02);
            border-radius: 12px;
            padding: 1.75rem;
            border: 1px solid rgba(255, 255, 255, 0.04);
        }

        @media (min-width: 640px) {
            .review-grid {
                grid-template-columns: 1fr 1fr;
            }
        }

        .review-item {
            border-bottom: 1px solid rgba(255, 255, 255, 0.04);
            padding-bottom: 0.75rem;
        }

        .review-item:last-child {
            border-bottom: none;
            padding-bottom: 0;
        }

        .review-item .review-label {
            font-family: 'IBM Plex Mono', monospace;
            font-size: 0.6rem;
            text-transform: uppercase;
            letter-spacing: 0.1em;
            color: rgba(245, 237, 228, 0.3);
            display: block;
            margin-bottom: 0.15rem;
        }

        .review-item .review-value {
            font-family: 'Public Sans', sans-serif;
            font-weight: 400;
            color: #f5ede4;
            font-size: 1rem;
        }

        .form-feedback {
            margin-top: 1.5rem;
            padding: 1rem 1.25rem;
            border-radius: 8px;
            font-family: 'Public Sans', sans-serif;
            font-size: 0.9rem;
            display: none;
        }

        .form-feedback.success {
            display: block;
            background: rgba(184, 142, 77, 0.08);
            border: 1px solid rgba(184, 142, 77, 0.2);
            color: #b88e4d;
        }

        .form-feedback.error {
            display: block;
            background: rgba(220, 80, 80, 0.08);
            border: 1px solid rgba(220, 80, 80, 0.2);
            color: #dc6a6a;
        }

        .btn-spinner {
            display: none;
            width: 18px;
            height: 18px;
            border: 2px solid rgba(11, 10, 10, 0.15);
            border-top-color: #0b0a0a;
            border-radius: 50%;
            animation: spin 0.7s linear infinite;
        }

        .btn-spinner.active {
            display: inline-block;
        }

        @keyframes spin {
            to {
                transform: rotate(360deg);
            }
        }

        .wizard-nav .btn-primary.loading .btn-label {
            display: none;
        }

        .wizard-nav .btn-primary.loading .btn-spinner {
            display: inline-block;
        }

        .file-upload-hint {
            font-size: 0.75rem;
            color: rgba(245, 237, 228, 0.3);
            margin-top: 4px;
        }

        .form-group .file-preview {
            margin-top: 8px;
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }

        .form-group .file-preview img {
            max-width: 100px;
            border-radius: 4px;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        /* Additional styles for honeypot and form errors */
        .form-honeypot {
            position: absolute;
            left: -9999px;
            opacity: 0;
            height: 0;
            width: 0;
            overflow: hidden;
        }

        .form-error {
            display: none;
            color: #dc6a6a;
            font-size: 0.8rem;
            margin-top: 4px;
        }

        /* Toast notification styles */
        .toast-container {
            position: fixed;
            bottom: 24px;
            right: 24px;
            z-index: 1000;
            display: flex;
            flex-direction: column;
            gap: 8px;
            pointer-events: none;
        }

        .toast {
            pointer-events: auto;
            background: #1a1818;
            border: 1px solid #2a2626;
            border-radius: 8px;
            padding: 14px 20px;
            font-family: 'Public Sans', sans-serif;
            font-size: 0.9rem;
            color: #f5ede4;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.4);
            display: flex;
            align-items: center;
            gap: 10px;
            min-width: 260px;
            max-width: 360px;
            animation: toastIn 0.3s ease forwards, toastOut 0.3s ease 4.7s forwards;
        }

        .toast.success {
            border-left: 4px solid #b88e4d;
        }

        .toast.success .toast-icon {
            color: #b88e4d;
        }

        .toast.error {
            border-left: 4px solid #dc6a6a;
        }

        .toast.error .toast-icon {
            color: #dc6a6a;
        }

        .toast-icon {
            font-size: 1.2rem;
            line-height: 1;
        }

        @keyframes toastIn {
            from {
                opacity: 0;
                transform: translateY(16px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes toastOut {
            from {
                opacity: 1;
                transform: translateY(0);
            }

            to {
                opacity: 0;
                transform: translateY(16px);
            }
        }
    </style>
</head>

<body>

    <!-- Navigation (same as homepage) -->
    <nav id="nav" role="navigation" aria-label="Main navigation">
        <a href="index.html" class="nav-logo"><img src="images/Artboard 4@4x.png" alt="Bella Training Center"
                decoding="async"></a>
        <ul class="nav-links">
            <li><a href="index.html#courses">Programs</a></li>
            <li><a href="index.html#about">About</a></li>
            <li><a href="index.html#gallery">Gallery</a></li>
            <li><a href="register.php" class="active">Enroll
                </a></li>
            <li><a href="index.html#contact">Contact</a></li>
        </ul>
        <button class="nav-hamburger" aria-label="Open navigation menu"
            aria-expanded="false"><span></span><span></span><span></span></button>
    </nav>

    <!-- Mobile overlay -->
    <div class="nav-overlay" role="dialog" aria-modal="true" aria-label="Navigation menu">
        <button class="nav-overlay-close" aria-label="Close navigation menu">&#10005;</button>
        <a href="index.html#courses">Programs</a>
        <a href="index.html#about">About</a>
        <a href="index.html#gallery">Gallery</a>
        <a href="register.php">Register</a>
        <a href="index.html#contact">Contact</a>
    </div>

    <main>
        <section class="register-hero" aria-label="Student registration">
            <div class="register-hero-content">
                <span class="hero-overline">Begin your journey</span>
                <h1>Join <em>Bella</em></h1>
                <p class="hero-sub">Apply to our visual arts programs in four simple steps.</p>
            </div>
        </section>

        <section class="wizard-container" aria-label="Registration wizard">
            <div class="container">
                <!-- Step Indicators -->
                <div class="wizard-steps" role="progressbar" aria-valuenow="1" aria-valuemin="1" aria-valuemax="4">
                    <div class="wizard-step-indicator active" data-step="1"><span class="step-num">1</span><span
                            class="step-label">Personal</span></div>
                    <div class="wizard-step-indicator" data-step="2"><span class="step-num">2</span><span
                            class="step-label">Education</span></div>
                    <div class="wizard-step-indicator" data-step="3"><span class="step-num">3</span><span
                            class="step-label">Documents</span></div>
                    <div class="wizard-step-indicator" data-step="4"><span class="step-num">4</span><span
                            class="step-label">Review</span></div>
                </div>

                <form id="register-form" class="register-form" method="POST" action="register.php"
                    enctype="multipart/form-data" novalidate>
                    <!-- CSRF Token -->
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">

                    <!-- STEP 1 – Personal + Photo + Fyda ID -->
                    <div class="wizard-panel active" data-panel="1">
                        <h3 class="panel-title">Personal Information</h3>
                        <p class="panel-desc">Tell us about yourself and upload a 3x4 photo.</p>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="full_name">Full Name <span class="required">*</span></label>
                                <input type="text" id="full_name" name="full_name" required autocomplete="name"
                                    placeholder="e.g. Selam Tesfaye"
                                    value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>">
                                <div class="form-error"></div>
                            </div>
                            <div class="form-group">
                                <label for="email">Email Address <span class="required">*</span></label>
                                <input type="email" id="email" name="email" required autocomplete="email"
                                    placeholder="you@example.com"
                                    value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                                <div class="form-error"></div>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="phone">Phone Number <span class="required">*</span></label>
                                <input type="tel" id="phone" name="phone" required autocomplete="tel"
                                    placeholder="+251 98 273 8888"
                                    value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>">
                                <div class="form-error"></div>
                            </div>
                            <div class="form-group">
                                <label for="dob">Date of Birth <span class="required">*</span></label>
                                <input type="date" id="dob" name="dob" required
                                    value="<?= htmlspecialchars($_POST['dob'] ?? '') ?>">
                                <div class="form-error"></div>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="gender">Gender</label>
                                <select id="gender" name="gender">
                                    <option value="">Select…</option>
                                    <option value="Female"
                                        <?= (($_POST['gender'] ?? '') === 'Female') ? 'selected' : '' ?>>Female</option>
                                    <option value="Male" <?= (($_POST['gender'] ?? '') === 'Male') ? 'selected' : '' ?>>
                                        Male</option>
                                    <option value="Non-binary"
                                        <?= (($_POST['gender'] ?? '') === 'Non-binary') ? 'selected' : '' ?>>Non‑binary
                                    </option>
                                    <option value="Prefer not to say"
                                        <?= (($_POST['gender'] ?? '') === 'Prefer not to say') ? 'selected' : '' ?>>
                                        Prefer not to say</option>
                                </select>
                                <div class="form-error"></div>
                            </div>
                            <div class="form-group">
                                <label for="nationality">Nationality</label>
                                <input type="text" id="nationality" name="nationality" autocomplete="country"
                                    placeholder="e.g. Ethiopian"
                                    value="<?= htmlspecialchars($_POST['nationality'] ?? '') ?>">
                                <div class="form-error"></div>
                            </div>
                        </div>

                        <!-- Student Photo (3x4) -->
                        <div class="form-row">
                            <div class="form-group">
                                <label for="student_photo">Student Photo (3×4) <span class="required">*</span></label>
                                <input type="file" id="student_photo" name="student_photo" accept="image/*"
                                    capture="user" required>
                                <div class="file-upload-hint">Take a selfie or upload a passport‑style photo (JPG/PNG).
                                </div>
                                <div class="file-preview" id="preview_student_photo"></div>
                                <div class="form-error"></div>
                            </div>
                            <div class="form-group">
                                <label for="fyda_id">Fyda ID (16 digits) <span class="required">*</span></label>
                                <input type="text" id="fyda_id" name="fyda_id" pattern="[0-9]{16}" maxlength="16"
                                    required placeholder="1234567890123456"
                                    value="<?= htmlspecialchars($_POST['fyda_id'] ?? '') ?>">
                                <div class="file-upload-hint">Enter the 16‑digit Fyda ID number.</div>
                                <div class="form-error"></div>
                            </div>
                        </div>

                        <div class="wizard-nav">
                            <span></span>
                            <button type="button" class="btn btn-primary wizard-next" data-next="2"><span
                                    class="btn-label">Next Step →</span><span class="btn-spinner"></span></button>
                        </div>
                    </div>

                    <!-- STEP 2 – Educational Background -->
                    <div class="wizard-panel" data-panel="2">
                        <h3 class="panel-title">Educational Background</h3>
                        <p class="panel-desc">Share your academic experience so far.</p>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="prev_edu">Highest Level of Education <span class="required">*</span></label>
                                <select id="prev_edu" name="prev_edu" required>
                                    <option value="">Select…</option>
                                    <option value="High School"
                                        <?= (($_POST['prev_edu'] ?? '') === 'High School') ? 'selected' : '' ?>>High
                                        School</option>
                                    <option value="Some College"
                                        <?= (($_POST['prev_edu'] ?? '') === 'Some College') ? 'selected' : '' ?>>Some
                                        College</option>
                                    <option value="Bachelor's Degree"
                                        <?= (($_POST['prev_edu'] ?? '') === "Bachelor's Degree") ? 'selected' : '' ?>>
                                        Bachelor's Degree</option>
                                    <option value="Master's Degree"
                                        <?= (($_POST['prev_edu'] ?? '') === "Master's Degree") ? 'selected' : '' ?>>
                                        Master's Degree</option>
                                    <option value="Other"
                                        <?= (($_POST['prev_edu'] ?? '') === 'Other') ? 'selected' : '' ?>>Other</option>
                                </select>
                                <div class="form-error"></div>
                            </div>
                            <div class="form-group">
                                <label for="institution">Institution Name</label>
                                <input type="text" id="institution" name="institution"
                                    placeholder="e.g. Addis Ababa University"
                                    value="<?= htmlspecialchars($_POST['institution'] ?? '') ?>">
                                <div class="form-error"></div>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="grad_year">Graduation Year</label>
                                <input type="number" id="grad_year" name="grad_year" min="1990" max="2030"
                                    placeholder="e.g. 2025" value="<?= htmlspecialchars($_POST['grad_year'] ?? '') ?>">
                                <div class="form-error"></div>
                            </div>
                            <div class="form-group">
                                <label for="major">Field of Study</label>
                                <input type="text" id="major" name="major" placeholder="e.g. Fine Arts, Design, Film"
                                    value="<?= htmlspecialchars($_POST['major'] ?? '') ?>">
                                <div class="form-error"></div>
                            </div>
                        </div>

                        <div class="wizard-nav">
                            <button type="button" class="btn btn-secondary wizard-prev" data-prev="1">← Back</button>
                            <button type="button" class="btn btn-primary wizard-next" data-next="3"><span
                                    class="btn-label">Next Step →</span><span class="btn-spinner"></span></button>
                        </div>
                    </div>

                    <!-- STEP 3 – Program + ID Photos -->
                    <div class="wizard-panel" data-panel="3">
                        <h3 class="panel-title">Program &amp; ID Upload</h3>
                        <p class="panel-desc">Select your course and upload front/back of your ID.</p>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="program">Program of Interest <span class="required">*</span></label>
                                <select id="program" name="program" required>
                                    <option value="">Select a program…</option>
                                    <option value="Filmmaking"
                                        <?= (($_POST['program'] ?? '') === 'Filmmaking') ? 'selected' : '' ?>>Filmmaking
                                    </option>
                                    <option value="Photography"
                                        <?= (($_POST['program'] ?? '') === 'Photography') ? 'selected' : '' ?>>
                                        Photography</option>
                                    <option value="Graphic Design"
                                        <?= (($_POST['program'] ?? '') === 'Graphic Design') ? 'selected' : '' ?>>
                                        Graphic Design</option>
                                    <option value="Animation"
                                        <?= (($_POST['program'] ?? '') === 'Animation') ? 'selected' : '' ?>>Animation
                                    </option>
                                    <option value="Illustration"
                                        <?= (($_POST['program'] ?? '') === 'Illustration') ? 'selected' : '' ?>>
                                        Illustration</option>
                                    <option value="Art Direction"
                                        <?= (($_POST['program'] ?? '') === 'Art Direction') ? 'selected' : '' ?>>Art
                                        Direction</option>
                                </select>
                                <div class="form-error"></div>
                            </div>
                            <div class="form-group">
                                <label for="schedule">Preferred Schedule</label>
                                <select id="schedule" name="schedule">
                                    <option value="">Select…</option>
                                    <option value="Morning"
                                        <?= (($_POST['schedule'] ?? '') === 'Morning') ? 'selected' : '' ?>>Morning (9am
                                        – 12pm)</option>
                                    <option value="Afternoon"
                                        <?= (($_POST['schedule'] ?? '') === 'Afternoon') ? 'selected' : '' ?>>Afternoon
                                        (1pm – 4pm)</option>
                                    <option value="Evening"
                                        <?= (($_POST['schedule'] ?? '') === 'Evening') ? 'selected' : '' ?>>Evening (5pm
                                        – 8pm)</option>
                                    <option value="Weekend"
                                        <?= (($_POST['schedule'] ?? '') === 'Weekend') ? 'selected' : '' ?>>Weekend
                                    </option>
                                    <option value="Flexible"
                                        <?= (($_POST['schedule'] ?? '') === 'Flexible') ? 'selected' : '' ?>>Flexible
                                    </option>
                                </select>
                                <div class="form-error"></div>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="id_front">ID Card – Front <span class="required">*</span></label>
                                <input type="file" id="id_front" name="id_front" accept="image/*" capture="environment"
                                    required>
                                <div class="file-upload-hint">Take a photo of the front side.</div>
                                <div class="file-preview" id="preview_id_front"></div>
                                <div class="form-error"></div>
                            </div>
                            <div class="form-group">
                                <label for="id_back">ID Card – Back <span class="required">*</span></label>
                                <input type="file" id="id_back" name="id_back" accept="image/*" capture="environment"
                                    required>
                                <div class="file-upload-hint">Take a photo of the back side.</div>
                                <div class="file-preview" id="preview_id_back"></div>
                                <div class="form-error"></div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="goals">What are your creative goals? <span
                                    class="form-optional">(optional)</span></label>
                            <textarea id="goals" name="goals" rows="3"
                                placeholder="Tell us what you hope to achieve at Bella…"><?= htmlspecialchars($_POST['goals'] ?? '') ?></textarea>
                            <div class="form-error"></div>
                        </div>

                        <div class="wizard-nav">
                            <button type="button" class="btn btn-secondary wizard-prev" data-prev="2">← Back</button>
                            <button type="button" class="btn btn-primary wizard-next" data-next="4"><span
                                    class="btn-label">Review Application</span><span
                                    class="btn-spinner"></span></button>
                        </div>
                    </div>

                    <!-- STEP 4 – Review & Submit -->
                    <div class="wizard-panel" data-panel="4">
                        <h3 class="panel-title">Review &amp; Submit</h3>
                        <p class="panel-desc">Please verify your information before submitting.</p>

                        <div class="review-grid" id="review-grid"></div>

                        <input type="text" name="website" tabindex="-1" aria-hidden="true" class="form-honeypot">

                        <div class="wizard-nav">
                            <button type="button" class="btn btn-secondary wizard-prev" data-prev="3">← Back</button>
                            <button type="submit" class="btn btn-primary" id="register-submit"><span
                                    class="btn-label">Submit Application</span><span
                                    class="btn-spinner"></span></button>
                        </div>
                        <!-- Hidden feedback (not used; toasts replace it) -->
                        <div class="form-feedback" id="form-feedback" role="alert" aria-live="polite"
                            style="display:none;"></div>
                    </div>

                </form>
            </div>
        </section>
    </main>

    <!-- Toast container -->
    <div id="toast-container" class="toast-container" aria-live="polite" aria-atomic="true"></div>

    <!-- Footer -->
    <footer id="contact" aria-label="Footer">
        <div class="container">
            <div class="footer-grid">
                <div class="footer-brand"><a href="index.html" class="footer-logo"><img src="images/Artboard 4@4x.png"
                            alt="Bella Training Center" decoding="async"></a>
                    <p class="footer-tagline">Visual Arts Training Center</p>
                </div>
                <nav class="footer-nav" aria-label="Footer navigation">
                    <h4>Navigation</h4>
                    <ul>
                        <li><a href="index.html#courses">Programs</a></li>
                        <li><a href="index.html#about">About</a></li>
                        <li><a href="index.html#gallery">Gallery</a></li>
                        <li><a href="register.php">Register</a></li>
                        <li><a href="index.html#contact">Contact</a></li>
                    </ul>
                </nav>
                <div class="footer-contact">
                    <h4>Contact</h4>
                    <address><a href="#" data-contact="phone"></a><a href="#" data-contact="email"></a><span
                            data-contact="address"></span></address>
                    <div class="footer-social" aria-label="Social media links"></div>
                </div>
            </div>
            <p class="footer-bottom">&copy; <span id="footer-year"></span> Bella Training Center. All rights reserved.
            </p>
        </div>
    </footer>

    <script>
        // Nav & footer year (simplified)
        (function() {
            const hamburger = document.querySelector('.nav-hamburger');
            const overlay = document.querySelector('.nav-overlay');
            const closeBtn = document.querySelector('.nav-overlay-close');
            if (hamburger && overlay && closeBtn) {
                const open = () => {
                    overlay.classList.add('open');
                    hamburger.setAttribute('aria-expanded', 'true');
                    document.body.style.overflow = 'hidden';
                };
                const close = () => {
                    overlay.classList.remove('open');
                    hamburger.setAttribute('aria-expanded', 'false');
                    document.body.style.overflow = '';
                };
                hamburger.addEventListener('click', open);
                closeBtn.addEventListener('click', close);
                overlay.addEventListener('click', (e) => {
                    if (e.target === overlay) close();
                });
                document.addEventListener('keydown', (e) => {
                    if (e.key === 'Escape' && overlay.classList.contains('open')) close();
                });
            }
            document.getElementById('footer-year').textContent = new Date().getFullYear();
        })();

        // Device detection for capture attribute
        (function setCapture() {
            const isMobile = /Android|iPhone|iPad|iPod/i.test(navigator.userAgent);
            if (!isMobile) {
                document.querySelectorAll('input[type="file"][capture]').forEach(el => el.removeAttribute('capture'));
            }
        })();

        // Single source of truth for file validation  used by the change
        // listener below, the per-step validator, and the final submit check.
        const FILE_MAX_SIZE = 5 * 1024 * 1024;
        const FILE_ALLOWED_TYPES = ['image/jpeg', 'image/png', 'image/gif'];

        function bellaFileError(file) {
            if (file.size > FILE_MAX_SIZE) return 'File must be smaller than 5MB.';
            if (!FILE_ALLOWED_TYPES.includes(file.type)) return 'Only JPG, PNG, or GIF images are allowed.';
            return null;
        }

        // File preview with size/type validation
        document.querySelectorAll('input[type="file"]').forEach(input => {
            input.addEventListener('change', function() {
                const preview = document.getElementById('preview_' + this.id);
                const errorEl = this.closest('.form-group').querySelector('.form-error');

                if (preview) preview.innerHTML = '';
                if (errorEl) {
                    errorEl.textContent = '';
                    errorEl.style.display = 'none';
                }

                if (this.files && this.files[0]) {
                    const file = this.files[0];
                    const fileErr = bellaFileError(file);

                    if (fileErr) {
                        if (errorEl) {
                            errorEl.textContent = fileErr;
                            errorEl.style.display = 'block';
                        }
                        this.value = '';
                        return;
                    }

                    if (preview) {
                        const reader = new FileReader();
                        reader.onload = function(e) {
                            const img = document.createElement('img');
                            img.src = e.target.result;
                            img.style.maxWidth = '100px';
                            img.style.borderRadius = '4px';
                            preview.appendChild(img);
                        };
                        reader.readAsDataURL(file);
                    }
                }
            });
        });

        // Toast function
        function showToast(message, type = 'success') {
            const container = document.getElementById('toast-container');
            const toast = document.createElement('div');
            toast.className = `toast ${type}`;
            toast.setAttribute('role', 'alert');
            const icon = type === 'success' ? '✓' : '⚠';
            toast.innerHTML = `<span class="toast-icon">${icon}</span><span>${message}</span>`;
            container.appendChild(toast);
            setTimeout(() => {
                toast.remove();
            }, 5000);
        }

        // Wizard logic (unchanged except submit handler)
        (function wizard() {
            const panels = document.querySelectorAll('.wizard-panel');
            const indicators = document.querySelectorAll('.wizard-step-indicator');
            const form = document.getElementById('register-form');
            const reviewGrid = document.getElementById('review-grid');

            let currentStep = 1;
            const totalSteps = 4;

            function showStep(step) {
                panels.forEach((p, i) => {
                    p.classList.toggle('active', (i + 1) === step);
                });
                indicators.forEach((ind, i) => {
                    const num = i + 1;
                    ind.classList.remove('active', 'done');
                    if (num === step) ind.classList.add('active');
                    else if (num < step) ind.classList.add('done');
                });
                const prog = document.querySelector('.wizard-steps');
                if (prog) prog.setAttribute('aria-valuenow', step);
                currentStep = step;
                document.querySelector('.wizard-container').scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }

            function getFormData() {
                const fd = new FormData(form);
                const obj = {};
                for (const [key, val] of fd.entries()) {
                    if (key === 'website' || key === 'csrf_token') continue;
                    obj[key] = typeof val === 'string' ? val.trim() : val;
                }
                return obj;
            }

            function populateReview() {
                const data = getFormData();
                const fileInputs = ['student_photo', 'id_front', 'id_back'];
                fileInputs.forEach(f => {
                    const el = document.getElementById(f);
                    if (el && el.files && el.files[0]) {
                        data[f] = el.files[0].name;
                    } else {
                        data[f] = '';
                    }
                });

                const labels = {
                    full_name: 'Full Name',
                    email: 'Email',
                    phone: 'Phone',
                    dob: 'Date of Birth',
                    gender: 'Gender',
                    nationality: 'Nationality',
                    prev_edu: 'Education Level',
                    institution: 'Institution',
                    grad_year: 'Graduation Year',
                    major: 'Field of Study',
                    program: 'Program of Interest',
                    schedule: 'Preferred Schedule',
                    goals: 'Creative Goals',
                    fyda_id: 'Fyda ID',
                    student_photo: 'Student Photo',
                    id_front: 'ID Front',
                    id_back: 'ID Back'
                };
                let html = '';
                for (const [key, label] of Object.entries(labels)) {
                    const val = data[key] || '';
                    html +=
                        `<div class="review-item"><span class="review-label">${label}</span><span class="review-value">${escapeHtml(val)}</span></div>`;
                }
                reviewGrid.innerHTML = html;
            }

            function escapeHtml(str) {
                const div = document.createElement('div');
                div.textContent = str;
                return div.innerHTML;
            }

            function setFieldError(el, message) {
                const errorEl = el.closest('.form-group')?.querySelector('.form-error');
                if (message) {
                    el.style.borderColor = '#dc6a6a';
                    if (errorEl) {
                        errorEl.textContent = message;
                        errorEl.style.display = 'block';
                    }
                } else {
                    el.style.borderColor = '';
                    if (errorEl) {
                        errorEl.textContent = '';
                        errorEl.style.display = 'none';
                    }
                }
            }

            function validateStep(step) {
                const panel = document.querySelector(`.wizard-panel[data-panel="${step}"]`);
                if (!panel) return true;
                const required = panel.querySelectorAll('[required]');
                let valid = true;

                required.forEach(el => {
                    let val;
                    if (el.type === 'file') {
                        val = el.files.length ? el.files[0].name : '';
                    } else {
                        val = el.value.trim();
                    }

                    if (!val) {
                        setFieldError(el, 'This field is required.');
                        valid = false;
                        return;
                    } else {
                        setFieldError(el, '');
                    }

                    if (el.type === 'email' && val) {
                        const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                        if (!re.test(val)) {
                            setFieldError(el, 'Please enter a valid email address.');
                            valid = false;
                        }
                    }

                    if (el.id === 'fyda_id' && val) {
                        if (!/^[0-9]{16}$/.test(val)) {
                            setFieldError(el, 'Must be exactly 16 digits.');
                            valid = false;
                        }
                    }

                    if (el.type === 'file' && el.files.length > 0) {
                        const fileErr = bellaFileError(el.files[0]);
                        if (fileErr) {
                            setFieldError(el, fileErr);
                            valid = false;
                        }
                    }
                });

                const dob = document.getElementById('dob');
                if (dob && dob.value) {
                    const birth = new Date(dob.value);
                    const now = new Date();
                    const age = (now - birth) / (365.25 * 24 * 60 * 60 * 1000);
                    if (age < 16) {
                        setFieldError(dob, 'You must be at least 16 years old.');
                        valid = false;
                    } else {
                        setFieldError(dob, '');
                    }
                }

                return valid;
            }

            document.querySelectorAll('.wizard-next').forEach(btn => {
                btn.addEventListener('click', function(e) {
                    const next = parseInt(this.dataset.next, 10);
                    if (!validateStep(currentStep)) return;
                    if (next <= totalSteps) {
                        showStep(next);
                        if (next === 4) populateReview();
                    }
                });
            });

            document.querySelectorAll('.wizard-prev').forEach(btn => {
                btn.addEventListener('click', function() {
                    const prev = parseInt(this.dataset.prev, 10);
                    if (prev >= 1) showStep(prev);
                });
            });

            document.querySelectorAll('.register-form [required]').forEach(el => {
                el.addEventListener('blur', function() {
                    const val = this.type === 'file' ? (this.files.length ? this.files[0].name : '') :
                        this.value.trim();
                    if (!val) {
                        setFieldError(this, 'This field is required.');
                        return;
                    } else {
                        setFieldError(this, '');
                    }
                    if (this.type === 'email' && val) {
                        const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                        if (!re.test(val)) {
                            setFieldError(this, 'Please enter a valid email address.');
                        }
                    }
                    if (this.id === 'fyda_id' && val) {
                        if (!/^[0-9]{16}$/.test(val)) {
                            setFieldError(this, 'Must be exactly 16 digits.');
                        }
                    }
                });
            });

            form.addEventListener('submit', function(e) {
                e.preventDefault();

                let allValid = true;
                for (let s = 1; s <= 4; s++) {
                    if (!validateStep(s)) allValid = false;
                }
                if (!allValid) {
                    for (let s = 1; s <= 4; s++) {
                        const panel = document.querySelector(`.wizard-panel[data-panel="${s}"]`);
                        const invalids = panel?.querySelectorAll('[required]');
                        if (invalids) {
                            let hasError = false;
                            invalids.forEach(el => {
                                let val = el.type === 'file' ? (el.files.length ? el.files[0].name :
                                    '') : el.value.trim();
                                if (!val || (el.type === 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(
                                        val)) || (el.id === 'fyda_id' && !/^[0-9]{16}$/.test(val))) {
                                    hasError = true;
                                }
                                if (el.type === 'file' && el.files.length > 0) {
                                    if (bellaFileError(el.files[0])) {
                                        hasError = true;
                                    }
                                }
                            });
                            if (hasError) {
                                showStep(s);
                                break;
                            }
                        }
                    }
                    showToast('Please complete all required fields correctly.', 'error');
                    return;
                }

                const submitBtn = document.getElementById('register-submit');
                submitBtn.classList.add('loading');
                submitBtn.disabled = true;

                const formData = new FormData(form);

                fetch('register.php', {
                        method: 'POST',
                        body: formData
                    })
                    .then(res => res.json())
                    .then(result => {
                        submitBtn.classList.remove('loading');
                        submitBtn.disabled = false;
                        if (result.success) {
                            showToast(result.message || '🎉 Registration successful!', 'success');
                            form.reset();
                            showStep(1);
                            populateReview();
                        } else {
                            showToast(result.message || 'Something went wrong. Please try again.', 'error');
                        }
                    })
                    .catch(err => {
                        submitBtn.classList.remove('loading');
                        submitBtn.disabled = false;
                        showToast('Network error. Please check your connection.', 'error');
                        console.error(err);
                    });
            });

            showStep(1);
        })();
    </script>

</body>

</html>