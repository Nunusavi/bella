<?php
session_start();

require_once __DIR__ . '/logger.php';

// ------------------ Configuration ------------------
define('ADMIN_PASSWORD_HASH', password_hash('bella2026', PASSWORD_DEFAULT)); // CHANGE THIS
define('DATA_FILE', __DIR__ . '/data/registrations.json');
define('ENROLL_FILE', __DIR__ . '/data/enrollments.json');
define('AD_REQUEST_FILE', __DIR__ . '/data/ad_requests.json');
define('UPLOAD_DIR', __DIR__ . '/uploads/registrations/');

// ------------------ Security: Session & CSRF ------------------
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_samesite', 'Strict');
session_regenerate_id(false); // safe

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];

// ------------------ Brute Force Protection ------------------
$maxAttempts = 5;
$lockoutTime = 600; // 10 minutes
if (!isset($_SESSION['login_attempts'])) {
    $_SESSION['login_attempts'] = 0;
    $_SESSION['last_attempt_time'] = time();
}
$lockedOut = false;
if ($_SESSION['login_attempts'] >= $maxAttempts && (time() - $_SESSION['last_attempt_time']) < $lockoutTime) {
    $lockedOut = true;
} elseif ($_SESSION['login_attempts'] >= $maxAttempts && (time() - $_SESSION['last_attempt_time']) >= $lockoutTime) {
    $_SESSION['login_attempts'] = 0;
}

// ------------------ Auth Logic ------------------
$loginError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Login
    if (isset($_POST['password'])) {
        if ($lockedOut) {
            $loginError = 'Too many failed attempts. Try again in ' . ceil(($lockoutTime - (time() - $_SESSION['last_attempt_time'])) / 60) . ' minutes.';
        } elseif (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
            $loginError = 'Invalid session. Please refresh the page.';
        } else {
            if (password_verify($_POST['password'], ADMIN_PASSWORD_HASH)) {
                $_SESSION['bella_admin'] = true;
                session_regenerate_id(true); // prevent fixation
                $_SESSION['login_attempts'] = 0;
                header('Location: admin.php');
                exit;
            } else {
                $_SESSION['login_attempts']++;
                $_SESSION['last_attempt_time'] = time();
                $loginError = 'Incorrect password. Attempts remaining: ' . max(0, $maxAttempts - $_SESSION['login_attempts']) . '.';
                bella_log('warning', 'admin.php', 'Failed admin login attempt', ['attempt' => $_SESSION['login_attempts']]);
                if ($_SESSION['login_attempts'] >= $maxAttempts) {
                    bella_log('warning', 'admin.php', 'Admin login locked out after repeated failures');
                }
            }
        }
    }

    // Logout
    if (isset($_POST['logout'])) {
        if (isset($_POST['csrf_token']) && hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
            session_destroy();
            header('Location: admin.php');
            exit;
        }
    }

    // Delete registration
    if (isset($_POST['delete_id']) && !empty($_SESSION['bella_admin'])) {
        if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
            die('Invalid CSRF token');
        }
        $deleteId = trim($_POST['delete_id']);
        if (preg_match('/^reg_[a-f0-9]{24}$/', $deleteId)) {
            $rows = file_exists(DATA_FILE) ? json_decode(file_get_contents(DATA_FILE), true) ?? [] : [];
            foreach ($rows as $idx => $r) {
                if (($r['id'] ?? '') === $deleteId) {
                    $regFolder = UPLOAD_DIR . $deleteId . '/';
                    if (is_dir($regFolder)) {
                        array_map('unlink', glob($regFolder . '*'));
                        rmdir($regFolder);
                    }
                    unset($rows[$idx]);
                    break;
                }
            }
            $rows = array_values($rows);
            file_put_contents(DATA_FILE, json_encode($rows, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        }
        // Redirect to same filter
        $redirect = 'admin.php';
        if (!empty($_GET['course'])) $redirect .= '?course=' . urlencode($_GET['course']);
        if (!empty($_GET['search'])) $redirect .= (strpos($redirect, '?') === false ? '?' : '&') . 'search=' . urlencode($_GET['search']);
        header('Location: ' . $redirect);
        exit;
    }

    // Delete enrollment (quick homepage inquiry)
    if (isset($_POST['delete_enroll_id']) && !empty($_SESSION['bella_admin'])) {
        if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
            die('Invalid CSRF token');
        }
        $deleteId = trim($_POST['delete_enroll_id']);
        if (preg_match('/^enr_[a-f0-9]{24}$/', $deleteId)) {
            $erows = file_exists(ENROLL_FILE) ? json_decode(file_get_contents(ENROLL_FILE), true) ?? [] : [];
            foreach ($erows as $idx => $r) {
                if (($r['id'] ?? '') === $deleteId) {
                    unset($erows[$idx]);
                    break;
                }
            }
            $erows = array_values($erows);
            file_put_contents(ENROLL_FILE, json_encode($erows, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        }
        $redirect = 'admin.php?view=enrollments';
        if (!empty($_GET['ecourse'])) $redirect .= '&ecourse=' . urlencode($_GET['ecourse']);
        if (!empty($_GET['esearch'])) $redirect .= '&esearch=' . urlencode($_GET['esearch']);
        header('Location: ' . $redirect);
        exit;
    }

    // Delete ad request (social media ad service request)
    if (isset($_POST['delete_ad_id']) && !empty($_SESSION['bella_admin'])) {
        if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
            die('Invalid CSRF token');
        }
        $deleteId = trim($_POST['delete_ad_id']);
        if (preg_match('/^ad_[a-f0-9]{24}$/', $deleteId)) {
            $arows = file_exists(AD_REQUEST_FILE) ? json_decode(file_get_contents(AD_REQUEST_FILE), true) ?? [] : [];
            foreach ($arows as $idx => $r) {
                if (($r['id'] ?? '') === $deleteId) {
                    unset($arows[$idx]);
                    break;
                }
            }
            $arows = array_values($arows);
            file_put_contents(AD_REQUEST_FILE, json_encode($arows, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        }
        $redirect = 'admin.php?view=ad_requests';
        if (!empty($_GET['apackage'])) $redirect .= '&apackage=' . urlencode($_GET['apackage']);
        if (!empty($_GET['asearch'])) $redirect .= '&asearch=' . urlencode($_GET['asearch']);
        header('Location: ' . $redirect);
        exit;
    }

    // Clear the log
    if (isset($_POST['clear_logs']) && !empty($_SESSION['bella_admin'])) {
        if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
            die('Invalid CSRF token');
        }
        file_put_contents(BELLA_LOG_FILE, json_encode([]));
        header('Location: admin.php?view=logs');
        exit;
    }
}

$view = in_array($_GET['view'] ?? '', ['enrollments', 'ad_requests', 'logs'], true) ? $_GET['view'] : 'registrations';

$isAuth = !empty($_SESSION['bella_admin']);

// ------------------ Data Loading ------------------
$allRows = [];
if ($isAuth && file_exists(DATA_FILE)) {
    $allRows = array_reverse(json_decode(file_get_contents(DATA_FILE), true) ?? []);
}
$totalAll = count($allRows);

// Course breakdown (before filtering)
$courseCounts = [];
foreach ($allRows as $r) {
    $c = $r['program'] ?? 'Unknown';
    $courseCounts[$c] = ($courseCounts[$c] ?? 0) + 1;
}
arsort($courseCounts);
$topCourse = $courseCounts ? array_key_first($courseCounts) : '';

// Today's registrations
$todayCount = 0;
$today = date('Y-m-d');
foreach ($allRows as $r) {
    if (substr($r['submitted_at'] ?? '', 0, 10) === $today) $todayCount++;
}

// Filter by course
$filterCourse = $_GET['course'] ?? '';
if ($filterCourse) {
    $allRows = array_values(array_filter($allRows, fn($r) => ($r['program'] ?? '') === $filterCourse));
}

// Search
$searchTerm = trim($_GET['search'] ?? '');
if ($searchTerm) {
    $allRows = array_values(array_filter($allRows, function ($r) use ($searchTerm) {
        $haystack = strtolower(implode(' ', [
            $r['full_name'] ?? '',
            $r['email'] ?? '',
            $r['phone'] ?? '',
            $r['fyda_id'] ?? '',
            $r['id'] ?? '',
            $r['program'] ?? '',
            $r['institution'] ?? '',
            $r['major'] ?? '',
        ]));
        return strpos($haystack, strtolower($searchTerm)) !== false;
    }));
}

// Sorting
$sortBy = $_GET['sort'] ?? 'submitted_at';
$sortOrder = $_GET['order'] ?? 'desc';
$allowedSorts = ['submitted_at', 'full_name', 'email', 'phone', 'program', 'fyda_id'];
if (!in_array($sortBy, $allowedSorts)) $sortBy = 'submitted_at';
if (!in_array($sortOrder, ['asc', 'desc'])) $sortOrder = 'desc';
usort($allRows, function ($a, $b) use ($sortBy, $sortOrder) {
    $valA = $a[$sortBy] ?? '';
    $valB = $b[$sortBy] ?? '';
    if ($sortBy === 'submitted_at') {
        $valA = strtotime($valA);
        $valB = strtotime($valB);
    } else {
        $valA = strtolower($valA);
        $valB = strtolower($valB);
    }
    if ($valA == $valB) return 0;
    $cmp = ($valA < $valB) ? -1 : 1;
    return ($sortOrder === 'asc') ? $cmp : -$cmp;
});

// Pagination
$perPage = 10;
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$totalRows = count($allRows);
$totalPages = max(1, ceil($totalRows / $perPage));
$offset = ($page - 1) * $perPage;
$rows = array_slice($allRows, $offset, $perPage);

// ------------------ Enrollment Data (quick homepage inquiries  kept separate from registrations) ------------------
$allEnrollRows = [];
if ($isAuth && file_exists(ENROLL_FILE)) {
    $allEnrollRows = array_reverse(json_decode(file_get_contents(ENROLL_FILE), true) ?? []);
}
$totalEnrollAll = count($allEnrollRows);

$enrollCourseCounts = [];
foreach ($allEnrollRows as $r) {
    $c = $r['course'] ?? 'Unknown';
    $enrollCourseCounts[$c] = ($enrollCourseCounts[$c] ?? 0) + 1;
}
arsort($enrollCourseCounts);
$topEnrollCourse = $enrollCourseCounts ? array_key_first($enrollCourseCounts) : '';

$todayEnrollCount = 0;
foreach ($allEnrollRows as $r) {
    if (substr($r['submitted_at'] ?? '', 0, 10) === $today) $todayEnrollCount++;
}

$filterEnrollCourse = $_GET['ecourse'] ?? '';
if ($filterEnrollCourse) {
    $allEnrollRows = array_values(array_filter($allEnrollRows, fn($r) => ($r['course'] ?? '') === $filterEnrollCourse));
}

$enrollSearchTerm = trim($_GET['esearch'] ?? '');
if ($enrollSearchTerm) {
    $allEnrollRows = array_values(array_filter($allEnrollRows, function ($r) use ($enrollSearchTerm) {
        $haystack = strtolower(implode(' ', [
            $r['name'] ?? '',
            $r['email'] ?? '',
            $r['phone'] ?? '',
            $r['id'] ?? '',
            $r['course'] ?? '',
            $r['message'] ?? '',
        ]));
        return strpos($haystack, strtolower($enrollSearchTerm)) !== false;
    }));
}

$enrollSortBy = $_GET['esort'] ?? 'submitted_at';
$enrollSortOrder = $_GET['eorder'] ?? 'desc';
$allowedEnrollSorts = ['submitted_at', 'name', 'email', 'phone', 'course'];
if (!in_array($enrollSortBy, $allowedEnrollSorts)) $enrollSortBy = 'submitted_at';
if (!in_array($enrollSortOrder, ['asc', 'desc'])) $enrollSortOrder = 'desc';
usort($allEnrollRows, function ($a, $b) use ($enrollSortBy, $enrollSortOrder) {
    $valA = $a[$enrollSortBy] ?? '';
    $valB = $b[$enrollSortBy] ?? '';
    if ($enrollSortBy === 'submitted_at') {
        $valA = strtotime($valA);
        $valB = strtotime($valB);
    } else {
        $valA = strtolower($valA);
        $valB = strtolower($valB);
    }
    if ($valA == $valB) return 0;
    $cmp = ($valA < $valB) ? -1 : 1;
    return ($enrollSortOrder === 'asc') ? $cmp : -$cmp;
});

$enrollPerPage = 10;
$enrollPage = isset($_GET['epage']) ? max(1, (int)$_GET['epage']) : 1;
$totalEnrollRows = count($allEnrollRows);
$totalEnrollPages = max(1, ceil($totalEnrollRows / $enrollPerPage));
$enrollOffset = ($enrollPage - 1) * $enrollPerPage;
$enrollRows = array_slice($allEnrollRows, $enrollOffset, $enrollPerPage);

function buildEnrollUrl($params = [])
{
    $current = $_GET;
    $current['view'] = 'enrollments';
    foreach ($params as $key => $value) {
        if ($value === null || $value === '') unset($current[$key]);
        else $current[$key] = $value;
    }
    return 'admin.php?' . http_build_query($current);
}

// ------------------ Ad Request Data (social media ad service requests  kept separate from enrollments/registrations) ------------------
$allAdRows = [];
if ($isAuth && file_exists(AD_REQUEST_FILE)) {
    $allAdRows = array_reverse(json_decode(file_get_contents(AD_REQUEST_FILE), true) ?? []);
}
$totalAdAll = count($allAdRows);

$adPackageCounts = [];
foreach ($allAdRows as $r) {
    $c = $r['package'] ?? 'Unknown';
    $adPackageCounts[$c] = ($adPackageCounts[$c] ?? 0) + 1;
}
arsort($adPackageCounts);
$topAdPackage = $adPackageCounts ? array_key_first($adPackageCounts) : '';

$todayAdCount = 0;
foreach ($allAdRows as $r) {
    if (substr($r['submitted_at'] ?? '', 0, 10) === $today) $todayAdCount++;
}

$filterAdPackage = $_GET['apackage'] ?? '';
if ($filterAdPackage) {
    $allAdRows = array_values(array_filter($allAdRows, fn($r) => ($r['package'] ?? '') === $filterAdPackage));
}

$adSearchTerm = trim($_GET['asearch'] ?? '');
if ($adSearchTerm) {
    $allAdRows = array_values(array_filter($allAdRows, function ($r) use ($adSearchTerm) {
        $haystack = strtolower(implode(' ', [
            $r['name'] ?? '',
            $r['email'] ?? '',
            $r['phone'] ?? '',
            $r['id'] ?? '',
            $r['package'] ?? '',
            $r['message'] ?? '',
        ]));
        return strpos($haystack, strtolower($adSearchTerm)) !== false;
    }));
}

$adSortBy = $_GET['asort'] ?? 'submitted_at';
$adSortOrder = $_GET['aorder'] ?? 'desc';
$allowedAdSorts = ['submitted_at', 'name', 'email', 'phone', 'package'];
if (!in_array($adSortBy, $allowedAdSorts)) $adSortBy = 'submitted_at';
if (!in_array($adSortOrder, ['asc', 'desc'])) $adSortOrder = 'desc';
usort($allAdRows, function ($a, $b) use ($adSortBy, $adSortOrder) {
    $valA = $a[$adSortBy] ?? '';
    $valB = $b[$adSortBy] ?? '';
    if ($adSortBy === 'submitted_at') {
        $valA = strtotime($valA);
        $valB = strtotime($valB);
    } else {
        $valA = strtolower($valA);
        $valB = strtolower($valB);
    }
    if ($valA == $valB) return 0;
    $cmp = ($valA < $valB) ? -1 : 1;
    return ($adSortOrder === 'asc') ? $cmp : -$cmp;
});

$adPerPage = 10;
$adPage = isset($_GET['apage']) ? max(1, (int)$_GET['apage']) : 1;
$totalAdRows = count($allAdRows);
$totalAdPages = max(1, ceil($totalAdRows / $adPerPage));
$adOffset = ($adPage - 1) * $adPerPage;
$adRows = array_slice($allAdRows, $adOffset, $adPerPage);

function buildAdUrl($params = [])
{
    $current = $_GET;
    $current['view'] = 'ad_requests';
    foreach ($params as $key => $value) {
        if ($value === null || $value === '') unset($current[$key]);
        else $current[$key] = $value;
    }
    return 'admin.php?' . http_build_query($current);
}

// ------------------ Log Data (errors/warnings from every PHP feature) ------------------
$allLogRows = [];
if ($isAuth && file_exists(BELLA_LOG_FILE)) {
    $allLogRows = array_reverse(json_decode(file_get_contents(BELLA_LOG_FILE), true) ?? []);
}
$totalLogAll = count($allLogRows);

$logLevelCounts = ['error' => 0, 'warning' => 0, 'info' => 0];
foreach ($allLogRows as $r) {
    $lvl = $r['level'] ?? 'info';
    if (isset($logLevelCounts[$lvl])) $logLevelCounts[$lvl]++;
}

$todayLogCount = 0;
foreach ($allLogRows as $r) {
    if (substr($r['logged_at'] ?? '', 0, 10) === $today) $todayLogCount++;
}

$logSources = [];
foreach ($allLogRows as $r) {
    $s = $r['source'] ?? 'unknown';
    $logSources[$s] = ($logSources[$s] ?? 0) + 1;
}
ksort($logSources);

$filterLogLevel = $_GET['llevel'] ?? '';
if ($filterLogLevel) {
    $allLogRows = array_values(array_filter($allLogRows, fn($r) => ($r['level'] ?? '') === $filterLogLevel));
}

$filterLogSource = $_GET['lsource'] ?? '';
if ($filterLogSource) {
    $allLogRows = array_values(array_filter($allLogRows, fn($r) => ($r['source'] ?? '') === $filterLogSource));
}

$logSearchTerm = trim($_GET['lsearch'] ?? '');
if ($logSearchTerm) {
    $allLogRows = array_values(array_filter($allLogRows, function ($r) use ($logSearchTerm) {
        $haystack = strtolower(implode(' ', [
            $r['message'] ?? '',
            $r['source'] ?? '',
            $r['ip'] ?? '',
            json_encode($r['context'] ?? []),
        ]));
        return strpos($haystack, strtolower($logSearchTerm)) !== false;
    }));
}

// Logs are stored newest-last, already reversed to newest-first above 
// only date direction is worth offering here, no other sortable columns.
$logSortOrder = ($_GET['lorder'] ?? 'desc') === 'asc' ? 'asc' : 'desc';
if ($logSortOrder === 'asc') {
    $allLogRows = array_reverse($allLogRows);
}

$logPerPage = 20;
$logPage = isset($_GET['lpage']) ? max(1, (int)$_GET['lpage']) : 1;
$totalLogRows = count($allLogRows);
$totalLogPages = max(1, ceil($totalLogRows / $logPerPage));
$logOffset = ($logPage - 1) * $logPerPage;
$logRows = array_slice($allLogRows, $logOffset, $logPerPage);

function buildLogUrl($params = [])
{
    $current = $_GET;
    $current['view'] = 'logs';
    foreach ($params as $key => $value) {
        if ($value === null || $value === '') unset($current[$key]);
        else $current[$key] = $value;
    }
    return 'admin.php?' . http_build_query($current);
}

// ------------------ Export / Download ------------------
if ($isAuth && isset($_GET['action'])) {
    $action = $_GET['action'];
    $data = $allRows; // already filtered

    if ($action === 'json') {
        header('Content-Type: application/json');
        header('Content-Disposition: attachment; filename="registrations_' . date('Y-m-d') . '.json"');
        echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'csv') {
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="registrations_' . date('Y-m-d') . '.csv"');
        echo "\xEF\xBB\xBF";
        $out = fopen('php://output', 'w');
        $headers = ['Reg ID', 'Name', 'Email', 'Phone', 'DOB', 'Gender', 'Nationality', 'Education', 'Institution', 'Grad Year', 'Major', 'Program', 'Schedule', 'Goals', 'Fyda ID', 'Submitted At'];
        fputcsv($out, $headers);
        foreach ($data as $r) {
            fputcsv($out, [
                $r['id'] ?? '',
                $r['full_name'] ?? '',
                $r['email'] ?? '',
                $r['phone'] ?? '',
                $r['dob'] ?? '',
                $r['gender'] ?? '',
                $r['nationality'] ?? '',
                $r['prev_edu'] ?? '',
                $r['institution'] ?? '',
                $r['grad_year'] ?? '',
                $r['major'] ?? '',
                $r['program'] ?? '',
                $r['schedule'] ?? '',
                $r['goals'] ?? '',
                $r['fyda_id'] ?? '',
                $r['submitted_at'] ?? ''
            ]);
        }
        fclose($out);
        exit;
    }

    if ($action === 'enroll_json') {
        header('Content-Type: application/json');
        header('Content-Disposition: attachment; filename="enrollments_' . date('Y-m-d') . '.json"');
        echo json_encode($allEnrollRows, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'enroll_csv') {
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="enrollments_' . date('Y-m-d') . '.csv"');
        echo "\xEF\xBB\xBF";
        $out = fopen('php://output', 'w');
        fputcsv($out, ['Request ID', 'Name', 'Email', 'Phone', 'Course', 'Message', 'Submitted At', 'IP']);
        foreach ($allEnrollRows as $r) {
            fputcsv($out, [
                $r['id'] ?? '',
                $r['name'] ?? '',
                $r['email'] ?? '',
                $r['phone'] ?? '',
                $r['course'] ?? '',
                $r['message'] ?? '',
                $r['submitted_at'] ?? '',
                $r['ip'] ?? '',
            ]);
        }
        fclose($out);
        exit;
    }

    if ($action === 'ad_json') {
        header('Content-Type: application/json');
        header('Content-Disposition: attachment; filename="ad_requests_' . date('Y-m-d') . '.json"');
        echo json_encode($allAdRows, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'ad_csv') {
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="ad_requests_' . date('Y-m-d') . '.csv"');
        echo "\xEF\xBB\xBF";
        $out = fopen('php://output', 'w');
        fputcsv($out, ['Request ID', 'Name', 'Email', 'Phone', 'Package', 'Message', 'Submitted At', 'IP']);
        foreach ($allAdRows as $r) {
            fputcsv($out, [
                $r['id'] ?? '',
                $r['name'] ?? '',
                $r['email'] ?? '',
                $r['phone'] ?? '',
                $r['package'] ?? '',
                $r['message'] ?? '',
                $r['submitted_at'] ?? '',
                $r['ip'] ?? '',
            ]);
        }
        fclose($out);
        exit;
    }

    if ($action === 'logs_json') {
        header('Content-Type: application/json');
        header('Content-Disposition: attachment; filename="logs_' . date('Y-m-d') . '.json"');
        echo json_encode($allLogRows, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'zip_images') {
        if (!class_exists('ZipArchive')) {
            die('ZipArchive not available on server.');
        }
        $zip = new ZipArchive();
        $zipName = 'registration_images_' . date('Y-m-d') . '.zip';
        $zipPath = sys_get_temp_dir() . '/' . $zipName;
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== TRUE) {
            die('Cannot create zip file.');
        }
        foreach ($data as $r) {
            $regId = $r['id'] ?? '';
            $folder = UPLOAD_DIR . $regId . '/';
            if (is_dir($folder)) {
                $files = glob($folder . '*');
                foreach ($files as $file) {
                    $zip->addFile($file, $regId . '/' . basename($file));
                }
            }
        }
        $zip->close();
        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="' . $zipName . '"');
        header('Content-Length: ' . filesize($zipPath));
        readfile($zipPath);
        unlink($zipPath);
        exit;
    }

    // Print views (PDF-friendly)
    if ($action === 'print_all') {
        // Generate full HTML for printing
        $html = generatePrintAllHtml($data, $filterCourse, $searchTerm);
        echo $html;
        exit;
    }

    if ($action === 'print_single' && isset($_GET['reg'])) {
        $regId = $_GET['reg'];
        $single = null;
        foreach ($data as $r) {
            if (($r['id'] ?? '') === $regId) {
                $single = $r;
                break;
            }
        }
        if (!$single) {
            die('Registration not found.');
        }
        $html = generatePrintSingleHtml($single);
        echo $html;
        exit;
    }
}

// ------------------ Helper Functions ------------------
function e($s)
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

function fmtDate($iso)
{
    try {
        return (new DateTime($iso))->format('d M Y, H:i');
    } catch (Exception $e) {
        return $iso;
    }
}

function buildUrl($params = [])
{
    $current = $_GET;
    foreach ($params as $key => $value) {
        if ($value === null || $value === '') unset($current[$key]);
        else $current[$key] = $value;
    }
    return 'admin.php?' . http_build_query($current);
}

// ------------------ HTML Generators for Print (PDF) ------------------
function generatePrintAllHtml($rows, $filterCourse = '', $searchTerm = '')
{
    $title = 'Bella Training Center - Registration Report';
    $html = '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>' . htmlspecialchars($title) . '</title>';
    $html .= '<style>
        body { font-family: Arial, sans-serif; font-size: 12px; color: #222; }
        .header { text-align: center; border-bottom: 2px solid #b88e4d; padding-bottom: 10px; margin-bottom: 20px; }
        .header h1 { color: #b88e4d; margin: 0; font-size: 24px; }
        .header p { margin: 5px 0 0; color: #666; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th { background: #b88e4d; color: #fff; padding: 8px; text-align: left; font-size: 11px; }
        td { padding: 6px; border-bottom: 1px solid #ccc; vertical-align: top; }
        .photo { max-width: 50px; max-height: 70px; }
        .id-img { max-width: 60px; max-height: 40px; }
        .footer { margin-top: 30px; text-align: right; font-size: 10px; color: #888; }
        @media print { .no-print { display: none; } }
    </style></head><body>';
    $html .= '<div class="header"><h1>Bella Training Center</h1><p>Registration Report</p><p>Generated: ' . date('Y-m-d H:i') . '</p>';
    if ($filterCourse) $html .= '<p>Program Filter: ' . htmlspecialchars($filterCourse) . '</p>';
    if ($searchTerm) $html .= '<p>Search: ' . htmlspecialchars($searchTerm) . '</p>';
    $html .= '</div>';
    if (empty($rows)) {
        $html .= '<p>No registrations found.</p>';
    } else {
        $html .= '<table><thead><tr><th>Reg ID</th><th>Date</th><th>Name</th><th>Email</th><th>Phone</th><th>Program</th><th>Fyda ID</th><th>Photo</th><th>ID Front</th><th>ID Back</th></tr></thead><tbody>';
        foreach ($rows as $r) {
            $photo = !empty($r['student_photo']) ? '<img src="' . htmlspecialchars($r['student_photo']) . '" class="photo">' : '';
            $front = !empty($r['id_front']) ? '<img src="' . htmlspecialchars($r['id_front']) . '" class="id-img">' : '';
            $back = !empty($r['id_back']) ? '<img src="' . htmlspecialchars($r['id_back']) . '" class="id-img">' : '';
            $html .= '<tr>';
            $html .= '<td>' . htmlspecialchars($r['id'] ?? '') . '</td>';
            $html .= '<td>' . htmlspecialchars(fmtDate($r['submitted_at'] ?? '')) . '</td>';
            $html .= '<td>' . htmlspecialchars($r['full_name'] ?? '') . '</td>';
            $html .= '<td>' . htmlspecialchars($r['email'] ?? '') . '</td>';
            $html .= '<td>' . htmlspecialchars($r['phone'] ?? '') . '</td>';
            $html .= '<td>' . htmlspecialchars($r['program'] ?? '') . '</td>';
            $html .= '<td>' . htmlspecialchars($r['fyda_id'] ?? '') . '</td>';
            $html .= '<td>' . $photo . '</td>';
            $html .= '<td>' . $front . '</td>';
            $html .= '<td>' . $back . '</td>';
            $html .= '</tr>';
        }
        $html .= '</tbody></table>';
    }
    $html .= '<div class="footer">Bella Training Center - Official Registration Document</div>';
    $html .= '<div class="no-print" style="text-align:center; margin-top:20px;"><button onclick="window.print()">Print / Save as PDF</button></div>';
    $html .= '</body></html>';
    return $html;
}

function generatePrintSingleHtml($r)
{
    $html = '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Student Registration - ' . htmlspecialchars($r['full_name'] ?? '') . '</title>';
    $html .= '<style>
        body { font-family: Arial, sans-serif; font-size: 13px; line-height: 1.6; color: #222; }
        .container { max-width: 800px; margin: 0 auto; padding: 20px; }
        .header { text-align: center; border-bottom: 2px solid #b88e4d; padding-bottom: 15px; margin-bottom: 25px; }
        .header h1 { color: #b88e4d; margin: 0; font-size: 28px; }
        .header p { margin: 5px 0 0; color: #666; }
        .detail-table { width: 100%; border-collapse: collapse; margin-bottom: 30px; }
        .detail-table td { padding: 8px 10px; border-bottom: 1px solid #ddd; }
        .detail-table td:first-child { font-weight: bold; width: 180px; color: #555; }
        .images { display: flex; gap: 30px; flex-wrap: wrap; margin-top: 20px; }
        .image-box { text-align: center; }
        .image-box img { max-width: 200px; max-height: 250px; border: 1px solid #ccc; border-radius: 4px; }
        .image-box .caption { font-size: 11px; color: #888; margin-top: 5px; }
        .footer { margin-top: 40px; text-align: right; font-size: 11px; color: #888; }
        .no-print { text-align: center; margin-top: 30px; }
        @media print { .no-print { display: none; } }
    </style></head><body>';
    $html .= '<div class="container">';
    $html .= '<div class="header"><h1>Bella Training Center</h1><p>Student Registration Details</p><p>Document ID: ' . htmlspecialchars($r['id'] ?? '') . '</p></div>';
    $html .= '<table class="detail-table">';
    $fields = [
        'Registration ID' => $r['id'] ?? '',
        'Full Name' => $r['full_name'] ?? '',
        'Email' => $r['email'] ?? '',
        'Phone' => $r['phone'] ?? '',
        'Date of Birth' => $r['dob'] ?? '',
        'Gender' => $r['gender'] ?? '',
        'Nationality' => $r['nationality'] ?? '',
        'Highest Education' => $r['prev_edu'] ?? '',
        'Institution' => $r['institution'] ?? '',
        'Graduation Year' => $r['grad_year'] ?? '',
        'Field of Study' => $r['major'] ?? '',
        'Program of Interest' => $r['program'] ?? '',
        'Preferred Schedule' => $r['schedule'] ?? '',
        'Fyda ID' => $r['fyda_id'] ?? '',
        'Submitted At' => $r['submitted_at'] ?? '',
    ];
    foreach ($fields as $label => $value) {
        $html .= '<tr><td>' . htmlspecialchars($label) . '</td><td>' . htmlspecialchars($value) . '</td></tr>';
    }
    if (!empty($r['goals'])) {
        $html .= '<tr><td>Creative Goals</td><td>' . nl2br(htmlspecialchars($r['goals'])) . '</td></tr>';
    }
    $html .= '</table>';
    $html .= '<div class="images">';
    if (!empty($r['student_photo'])) {
        $html .= '<div class="image-box"><img src="' . htmlspecialchars($r['student_photo']) . '" alt="Student Photo"><div class="caption">Student Photo</div></div>';
    }
    if (!empty($r['id_front'])) {
        $html .= '<div class="image-box"><img src="' . htmlspecialchars($r['id_front']) . '" alt="ID Front"><div class="caption">ID Front</div></div>';
    }
    if (!empty($r['id_back'])) {
        $html .= '<div class="image-box"><img src="' . htmlspecialchars($r['id_back']) . '" alt="ID Back"><div class="caption">ID Back</div></div>';
    }
    $html .= '</div>';
    $html .= '<div class="footer">Bella Training Center - Official Document</div>';
    $html .= '<div class="no-print" style="text-align:center; margin-top:30px;"><button onclick="window.print()">Print / Save as PDF</button></div>';
    $html .= '</div></body></html>';
    return $html;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Bella Training Center</title>
    <link rel="icon" type="image/png" href="images/Artboard 7@4x.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,400;9..144,600&family=Public+Sans:wght@300;400;500&family=IBM+Plex+Mono:wght@400;500&display=swap"
        rel="stylesheet">
    <style>
        :root {
            --bg: #0D0D0D;
            --surface: #161616;
            --sur2: #1A1A1A;
            --text: #F0EDE6;
            --muted: #8A8580;
            --accent: #D4873A;
            --danger: #c0392b;
            --success: #27ae60;
            --font-display: 'Fraunces', Georgia, serif;
            --font-body: 'Public Sans', system-ui, sans-serif;
            --font-mono: 'IBM Plex Mono', monospace;
            --radius-sm: 6px;
            --radius-md: 10px;
            --radius-lg: 16px;
            --radius-pill: 100px;
        }

        *,
        *::before,
        *::after {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        html {
            scroll-behavior: smooth;
        }

        body {
            background: var(--bg);
            color: var(--text);
            font-family: var(--font-body);
            font-size: 14px;
            line-height: 1.6;
            -webkit-font-smoothing: antialiased;
            min-height: 100vh;
        }

        a {
            color: inherit;
            text-decoration: none;
        }

        button,
        input,
        select {
            font-family: inherit;
        }

        .login-wrap {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }

        .login-card {
            width: 100%;
            max-width: 360px;
            background: var(--surface);
            border: 1px solid var(--sur2);
            border-radius: var(--radius-lg);
            padding: 48px 40px;
        }

        .login-logo {
            display: block;
            height: 28px;
            mix-blend-mode: screen;
            margin-bottom: 32px;
        }

        .login-title {
            font-family: var(--font-display);
            font-size: 28px;
            margin-bottom: 6px;
        }

        .login-sub {
            font-family: var(--font-mono);
            font-size: 10px;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            color: var(--muted);
            margin-bottom: 36px;
        }

        .login-card label {
            display: block;
            font-family: var(--font-mono);
            font-size: 10px;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            color: var(--muted);
            margin-bottom: 8px;
        }

        .login-card input[type="password"] {
            width: 100%;
            background: var(--bg);
            border: 1px solid var(--sur2);
            border-radius: var(--radius-sm);
            color: var(--text);
            padding: 12px 14px;
            font-size: 14px;
            outline: none;
            transition: border-color 0.2s;
            margin-bottom: 20px;
        }

        .login-card input[type="password"]:focus {
            border-color: var(--accent);
        }

        .login-btn {
            width: 100%;
            padding: 13px;
            background: var(--accent);
            color: var(--bg);
            border: none;
            border-radius: var(--radius-pill);
            font-family: var(--font-mono);
            font-size: 11px;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            cursor: pointer;
            transition: opacity 0.2s;
        }

        .login-btn:hover {
            opacity: 0.85;
        }

        .login-error {
            margin-top: 16px;
            font-family: var(--font-mono);
            font-size: 10px;
            color: #e74c3c;
            letter-spacing: 0.04em;
        }

        .admin-header {
            background: var(--surface);
            border-bottom: 1px solid var(--sur2);
            padding: 0 clamp(20px, 4vw, 48px);
            height: 60px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .admin-header-left {
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .admin-header img {
            height: 24px;
            mix-blend-mode: screen;
        }

        .admin-header-title {
            font-family: var(--font-mono);
            font-size: 10px;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            color: var(--muted);
        }

        .logout-form {
            display: inline;
        }

        .logout-btn {
            background: none;
            border: 1px solid var(--sur2);
            border-radius: var(--radius-pill);
            color: var(--muted);
            font-family: var(--font-mono);
            font-size: 10px;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            padding: 7px 14px;
            cursor: pointer;
            transition: border-color 0.2s, color 0.2s;
        }

        .logout-btn:hover {
            border-color: var(--accent);
            color: var(--accent);
        }

        .admin-main {
            padding: clamp(24px, 4vw, 48px);
            max-width: 1280px;
            margin-inline: auto;
        }

        .stats-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
            gap: 16px;
            margin-bottom: 32px;
        }

        .stat-card {
            background: var(--surface);
            border: 1px solid var(--sur2);
            border-radius: var(--radius-lg);
            padding: 20px 24px;
        }

        .stat-label {
            font-family: var(--font-mono);
            font-size: 10px;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            color: var(--muted);
            margin-bottom: 8px;
        }

        .stat-value {
            font-family: var(--font-display);
            font-size: 36px;
            font-weight: 600;
            line-height: 1;
            color: var(--accent);
        }

        .stat-sub {
            font-size: 12px;
            color: var(--muted);
            margin-top: 4px;
        }

        .controls-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
            margin-bottom: 20px;
        }

        .filter-group,
        .search-group {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        .filter-label {
            font-family: var(--font-mono);
            font-size: 10px;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            color: var(--muted);
        }

        .filter-btn {
            padding: 6px 14px;
            background: none;
            border: 1px solid var(--sur2);
            border-radius: var(--radius-pill);
            color: var(--muted);
            font-family: var(--font-mono);
            font-size: 10px;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            cursor: pointer;
            transition: border-color 0.2s, color 0.2s, background 0.2s;
            text-decoration: none;
            display: inline-block;
        }

        .filter-btn:hover,
        .filter-btn.active {
            border-color: var(--accent);
            color: var(--text);
            background: rgba(212, 135, 58, 0.08);
        }

        .search-input {
            padding: 7px 12px;
            background: var(--bg);
            border: 1px solid var(--sur2);
            border-radius: var(--radius-pill);
            color: var(--text);
            outline: none;
            width: 200px;
            font-size: 12px;
        }

        .search-input:focus {
            border-color: var(--accent);
        }

        .search-btn {
            padding: 7px 14px;
            background: var(--accent);
            color: var(--bg);
            border: none;
            border-radius: var(--radius-pill);
            font-family: var(--font-mono);
            font-size: 10px;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            cursor: pointer;
        }

        .dl-group {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        .dl-btn {
            padding: 7px 16px;
            border: 1px solid var(--sur2);
            border-radius: var(--radius-pill);
            color: var(--muted);
            font-family: var(--font-mono);
            font-size: 10px;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            cursor: pointer;
            transition: border-color 0.2s, color 0.2s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .dl-btn:hover {
            border-color: var(--accent);
            color: var(--accent);
        }

        .pill-level {
            display: inline-block;
            padding: 3px 10px;
            border-radius: var(--radius-pill);
            font-family: var(--font-mono);
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 0.06em;
        }

        .pill-error {
            background: rgba(192, 57, 43, 0.15);
            color: #e0685a;
        }

        .pill-warning {
            background: rgba(217, 164, 65, 0.15);
            color: #d9a441;
        }

        .pill-info {
            background: rgba(138, 133, 128, 0.15);
            color: var(--muted);
        }

        .table-wrap {
            background: var(--surface);
            border: 1px solid var(--sur2);
            border-radius: var(--radius-lg);
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        thead th {
            font-family: var(--font-mono);
            font-size: 9px;
            letter-spacing: 0.14em;
            text-transform: uppercase;
            color: var(--muted);
            padding: 14px 18px;
            text-align: left;
            border-bottom: 1px solid var(--sur2);
            white-space: nowrap;
        }

        tbody tr {
            border-bottom: 1px solid var(--sur2);
            transition: background 0.15s;
        }

        tbody tr:last-child {
            border-bottom: none;
        }

        tbody tr:hover {
            background: rgba(255, 255, 255, 0.02);
        }

        tbody td {
            padding: 14px 18px;
            vertical-align: middle;
            font-size: 13px;
            color: var(--text);
        }

        .td-date {
            font-family: var(--font-mono);
            font-size: 11px;
            color: var(--muted);
            white-space: nowrap;
        }

        .td-course {
            font-family: var(--font-mono);
            font-size: 10px;
            letter-spacing: 0.06em;
            color: var(--accent);
            white-space: nowrap;
        }

        .thumb-img {
            max-width: 60px;
            max-height: 80px;
            border-radius: var(--radius-sm);
            border: 1px solid var(--sur2);
        }

        .thumb-id {
            max-width: 80px;
            max-height: 50px;
            border-radius: var(--radius-sm);
            border: 1px solid var(--sur2);
        }

        .action-btns {
            display: flex;
            gap: 4px;
            flex-wrap: wrap;
        }

        .action-btn {
            background: none;
            border: 1px solid var(--sur2);
            border-radius: var(--radius-pill);
            color: var(--muted);
            font-family: var(--font-mono);
            font-size: 8px;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            padding: 4px 8px;
            cursor: pointer;
            transition: border-color 0.2s, color 0.2s;
            text-decoration: none;
        }

        .action-btn:hover {
            border-color: var(--accent);
            color: var(--accent);
        }

        .delete-btn {
            border-color: rgba(192, 57, 43, 0.3);
            color: rgba(192, 57, 43, 0.6);
        }

        .delete-btn:hover {
            border-color: var(--danger);
            color: #fff;
            background: var(--danger);
        }

        .empty-state {
            padding: 64px;
            text-align: center;
            color: var(--muted);
        }

        .empty-state p {
            font-family: var(--font-mono);
            font-size: 12px;
            letter-spacing: 0.06em;
        }

        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 8px;
            margin-top: 24px;
            flex-wrap: wrap;
        }

        .page-link {
            padding: 6px 12px;
            border: 1px solid var(--sur2);
            border-radius: var(--radius-pill);
            color: var(--muted);
            font-family: var(--font-mono);
            font-size: 10px;
            text-decoration: none;
            transition: border-color 0.2s, color 0.2s;
        }

        .page-link.active {
            border-color: var(--accent);
            color: var(--accent);
            background: rgba(212, 135, 58, 0.08);
        }

        .page-link:hover {
            border-color: var(--accent);
            color: var(--accent);
        }

        /* Modal Styles */
        .modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.8);
            z-index: 200;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .modal-overlay.active {
            display: flex;
        }

        .modal-content {
            background: var(--surface);
            border: 1px solid var(--sur2);
            border-radius: var(--radius-lg);
            max-width: 800px;
            width: 100%;
            max-height: 90vh;
            overflow-y: auto;
            padding: 30px;
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            border-bottom: 1px solid var(--sur2);
            padding-bottom: 10px;
        }

        .modal-title {
            font-family: var(--font-display);
            font-size: 24px;
            color: var(--accent);
        }

        .modal-close {
            background: none;
            border: none;
            color: var(--muted);
            font-size: 24px;
            cursor: pointer;
        }

        .modal-body table {
            margin-bottom: 20px;
        }

        .modal-body td {
            padding: 8px 12px;
            border-bottom: 1px solid var(--sur2);
        }

        .modal-body td:first-child {
            font-weight: bold;
            color: var(--muted);
            width: 150px;
        }

        .modal-images {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
            margin-top: 20px;
        }

        .modal-images div {
            text-align: center;
        }

        .modal-images img {
            max-width: 200px;
            max-height: 250px;
            border: 1px solid var(--sur2);
            border-radius: var(--radius-sm);
        }
    </style>
</head>

<body>

    <?php if (!$isAuth): ?>
        <div class="login-wrap">
            <div class="login-card">
                <img src="images/Artboard 4@4x.png" alt="Bella Training Center" class="login-logo">
                <h1 class="login-title">Admin Panel</h1>
                <p class="login-sub">Bella Training Center</p>
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?= e($csrf_token) ?>">
                    <label for="pw">Password</label>
                    <input type="password" id="pw" name="password" autofocus autocomplete="current-password"
                        <?= $lockedOut ? 'disabled' : '' ?>>
                    <button type="submit" class="login-btn" <?= $lockedOut ? 'disabled' : '' ?>>Sign In</button>
                </form>
                <?php if ($loginError): ?>
                    <p class="login-error"><?= e($loginError) ?></p>
                <?php endif; ?>
                <?php if ($lockedOut): ?>
                    <p class="login-error">Too many attempts. Please wait.</p>
                <?php endif; ?>
            </div>
        </div>

    <?php else: ?>

        <header class="admin-header">
            <div class="admin-header-left">
                <img src="images/Artboard 4@4x.png" alt="Bella Training Center">
                <span class="admin-header-title">Admin Panel</span>
            </div>
            <form method="POST" class="logout-form">
                <input type="hidden" name="csrf_token" value="<?= e($csrf_token) ?>">
                <button type="submit" name="logout" value="1" class="logout-btn">Sign Out</button>
            </form>
        </header>

        <main class="admin-main">

            <!-- Section tabs -->
            <div class="filter-group" style="margin-bottom:20px;">
                <a href="admin.php?view=registrations" class="filter-btn <?= $view === 'registrations' ? 'active' : '' ?>">Registrations <span style="opacity:0.5">(<?= $totalAll ?>)</span></a>
                <a href="admin.php?view=enrollments" class="filter-btn <?= $view === 'enrollments' ? 'active' : '' ?>">Info Requests <span style="opacity:0.5">(<?= $totalEnrollAll ?>)</span></a>
                <a href="admin.php?view=ad_requests" class="filter-btn <?= $view === 'ad_requests' ? 'active' : '' ?>">Ad Requests <span style="opacity:0.5">(<?= $totalAdAll ?>)</span></a>
                <a href="admin.php?view=logs" class="filter-btn <?= $view === 'logs' ? 'active' : '' ?>">Logs <span style="opacity:0.5">(<?= $totalLogAll ?>)</span><?php if ($logLevelCounts['error'] > 0): ?><span style="color:var(--danger); margin-left:6px;">● <?= $logLevelCounts['error'] ?></span><?php endif; ?></a>
            </div>

            <?php if ($view === 'registrations'): ?>

                <!-- Stats -->
                <div class="stats-row">
                    <div class="stat-card">
                        <p class="stat-label">Total Registrations</p>
                        <p class="stat-value"><?= $totalAll ?></p>
                        <p class="stat-sub">All time</p>
                    </div>
                    <div class="stat-card">
                        <p class="stat-label">Top Program</p>
                        <p class="stat-value" style="font-size:22px;margin-top:6px"><?= e($topCourse) ?></p>
                        <p class="stat-sub"><?= $courseCounts[$topCourse] ?? 0 ?>
                            registration<?= ($courseCounts[$topCourse] ?? 0) != 1 ? 's' : '' ?></p>
                    </div>
                    <div class="stat-card">
                        <p class="stat-label">Today</p>
                        <p class="stat-value"><?= $todayCount ?></p>
                        <p class="stat-sub">new today</p>
                    </div>
                    <?php if ($filterCourse || $searchTerm): ?>
                        <div class="stat-card">
                            <p class="stat-label">Filtered / Search</p>
                            <p class="stat-value"><?= count($allRows) ?></p>
                            <p class="stat-sub">results</p>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Controls -->
                <div class="controls-row">
                    <div class="filter-group">
                        <span class="filter-label">Filter:</span>
                        <a href="<?= e(buildUrl(['course' => null, 'page' => null])) ?>"
                            class="filter-btn <?= !$filterCourse ? 'active' : '' ?>">All</a>
                        <?php foreach (array_keys($courseCounts) as $c): ?>
                            <a href="<?= e(buildUrl(['course' => $c, 'page' => null])) ?>"
                                class="filter-btn <?= $filterCourse === $c ? 'active' : '' ?>">
                                <?= e($c) ?> <span style="opacity:0.5">(<?= $courseCounts[$c] ?>)</span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                    <form method="GET" class="search-group" style="display:flex; gap:8px; align-items:center;">
                        <input type="hidden" name="course" value="<?= e($filterCourse) ?>">
                        <input type="text" name="search" value="<?= e($searchTerm) ?>" placeholder="Search..."
                            class="search-input">
                        <button type="submit" class="search-btn">Search</button>
                    </form>
                    <div class="dl-group">
                        <a href="admin.php?action=print_all<?= $filterCourse ? '&course=' . urlencode($filterCourse) : '' ?><?= $searchTerm ? '&search=' . urlencode($searchTerm) : '' ?>"
                            class="dl-btn" target="_blank">🖨️ Print All</a>
                        <a href="admin.php?action=csv<?= $filterCourse ? '&course=' . urlencode($filterCourse) : '' ?><?= $searchTerm ? '&search=' . urlencode($searchTerm) : '' ?>"
                            class="dl-btn">CSV</a>
                        <a href="admin.php?action=json<?= $filterCourse ? '&course=' . urlencode($filterCourse) : '' ?><?= $searchTerm ? '&search=' . urlencode($searchTerm) : '' ?>"
                            class="dl-btn">JSON</a>
                        <?php if (class_exists('ZipArchive')): ?>
                            <a href="admin.php?action=zip_images<?= $filterCourse ? '&course=' . urlencode($filterCourse) : '' ?><?= $searchTerm ? '&search=' . urlencode($searchTerm) : '' ?>"
                                class="dl-btn">📦 ZIP Images</a>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Table -->
                <div class="table-wrap">
                    <?php if (empty($rows)): ?>
                        <div class="empty-state">
                            <p><?= $filterCourse || $searchTerm ? 'No registrations match your criteria.' : 'No registrations yet.' ?>
                            </p>
                        </div>
                    <?php else: ?>
                        <table>
                            <thead>
                                <tr>
                                    <th><a
                                            href="<?= e(buildUrl(['sort' => 'id', 'order' => ($sortBy == 'id' && $sortOrder == 'asc') ? 'desc' : 'asc', 'page' => null])) ?>">Reg
                                            ID</a></th>
                                    <th><a
                                            href="<?= e(buildUrl(['sort' => 'submitted_at', 'order' => ($sortBy == 'submitted_at' && $sortOrder == 'asc') ? 'desc' : 'asc', 'page' => null])) ?>">Date</a>
                                    </th>
                                    <th><a
                                            href="<?= e(buildUrl(['sort' => 'full_name', 'order' => ($sortBy == 'full_name' && $sortOrder == 'asc') ? 'desc' : 'asc', 'page' => null])) ?>">Name</a>
                                    </th>
                                    <th><a
                                            href="<?= e(buildUrl(['sort' => 'email', 'order' => ($sortBy == 'email' && $sortOrder == 'asc') ? 'desc' : 'asc', 'page' => null])) ?>">Email</a>
                                    </th>
                                    <th><a
                                            href="<?= e(buildUrl(['sort' => 'phone', 'order' => ($sortBy == 'phone' && $sortOrder == 'asc') ? 'desc' : 'asc', 'page' => null])) ?>">Phone</a>
                                    </th>
                                    <th><a
                                            href="<?= e(buildUrl(['sort' => 'program', 'order' => ($sortBy == 'program' && $sortOrder == 'asc') ? 'desc' : 'asc', 'page' => null])) ?>">Program</a>
                                    </th>
                                    <th><a
                                            href="<?= e(buildUrl(['sort' => 'fyda_id', 'order' => ($sortBy == 'fyda_id' && $sortOrder == 'asc') ? 'desc' : 'asc', 'page' => null])) ?>">Fyda
                                            ID</a></th>
                                    <th>Photo</th>
                                    <th>ID Front</th>
                                    <th>ID Back</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($rows as $r): ?>
                                    <tr>
                                        <td><strong><?= e($r['id'] ?? '') ?></strong></td>
                                        <td class="td-date"><?= e(fmtDate($r['submitted_at'] ?? '')) ?></td>
                                        <td><?= e($r['full_name'] ?? '') ?></td>
                                        <td><a href="mailto:<?= e($r['email'] ?? '') ?>"
                                                style="color:var(--accent)"><?= e($r['email'] ?? '') ?></a></td>
                                        <td><?= e($r['phone'] ?? '') ?></td>
                                        <td class="td-course"><?= e($r['program'] ?? '') ?></td>
                                        <td><?= e($r['fyda_id'] ?? '') ?></td>
                                        <td><?php if (!empty($r['student_photo'])): ?><img src="<?= e($r['student_photo']) ?>"
                                                    class="thumb-img" alt="Student photo"><?php else: ?><?php endif; ?></td>
                                        <td><?php if (!empty($r['id_front'])): ?><img src="<?= e($r['id_front']) ?>" class="thumb-id"
                                                    alt="ID front"><?php else: ?><?php endif; ?></td>
                                        <td><?php if (!empty($r['id_back'])): ?><img src="<?= e($r['id_back']) ?>" class="thumb-id"
                                                    alt="ID back"><?php else: ?><?php endif; ?></td>
                                        <td>
                                            <div class="action-btns">
                                                <button type="button" class="action-btn view-details-btn"
                                                    data-id="<?= e($r['id']) ?>">View</button>
                                                <a href="admin.php?action=print_single&reg=<?= urlencode($r['id']) ?><?= $filterCourse ? '&course=' . urlencode($filterCourse) : '' ?><?= $searchTerm ? '&search=' . urlencode($searchTerm) : '' ?>"
                                                    class="action-btn" target="_blank"
                                                    style="border-color:var(--accent);color:var(--accent);">PDF</a>
                                                <form method="POST" onsubmit="return confirm('Delete this registration?')"
                                                    style="display:inline;">
                                                    <input type="hidden" name="csrf_token" value="<?= e($csrf_token) ?>">
                                                    <input type="hidden" name="delete_id" value="<?= e($r['id']) ?>">
                                                    <button type="submit" class="action-btn delete-btn">Delete</button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>

                <!-- Pagination -->
                <?php if ($totalPages > 1): ?>
                    <div class="pagination">
                        <?php if ($page > 1): ?>
                            <a href="<?= e(buildUrl(['page' => $page - 1])) ?>" class="page-link">‹ Prev</a>
                        <?php endif; ?>
                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <a href="<?= e(buildUrl(['page' => $i])) ?>"
                                class="page-link <?= $i == $page ? 'active' : '' ?>"><?= $i ?></a>
                        <?php endfor; ?>
                        <?php if ($page < $totalPages): ?>
                            <a href="<?= e(buildUrl(['page' => $page + 1])) ?>" class="page-link">Next ›</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

            <?php elseif ($view === 'enrollments'): ?>

                <!-- Stats -->
                <div class="stats-row">
                    <div class="stat-card">
                        <p class="stat-label">Total Info Requests</p>
                        <p class="stat-value"><?= $totalEnrollAll ?></p>
                        <p class="stat-sub">All time</p>
                    </div>
                    <div class="stat-card">
                        <p class="stat-label">Top Course</p>
                        <p class="stat-value" style="font-size:22px;margin-top:6px"><?= e($topEnrollCourse) ?></p>
                        <p class="stat-sub"><?= $enrollCourseCounts[$topEnrollCourse] ?? 0 ?>
                            inquir<?= ($enrollCourseCounts[$topEnrollCourse] ?? 0) == 1 ? 'y' : 'ies' ?></p>
                    </div>
                    <div class="stat-card">
                        <p class="stat-label">Today</p>
                        <p class="stat-value"><?= $todayEnrollCount ?></p>
                        <p class="stat-sub">new today</p>
                    </div>
                    <?php if ($filterEnrollCourse || $enrollSearchTerm): ?>
                        <div class="stat-card">
                            <p class="stat-label">Filtered / Search</p>
                            <p class="stat-value"><?= count($allEnrollRows) ?></p>
                            <p class="stat-sub">results</p>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Controls -->
                <div class="controls-row">
                    <div class="filter-group">
                        <span class="filter-label">Filter:</span>
                        <a href="<?= e(buildEnrollUrl(['ecourse' => null, 'epage' => null])) ?>"
                            class="filter-btn <?= !$filterEnrollCourse ? 'active' : '' ?>">All</a>
                        <?php foreach (array_keys($enrollCourseCounts) as $c): ?>
                            <a href="<?= e(buildEnrollUrl(['ecourse' => $c, 'epage' => null])) ?>"
                                class="filter-btn <?= $filterEnrollCourse === $c ? 'active' : '' ?>">
                                <?= e($c) ?> <span style="opacity:0.5">(<?= $enrollCourseCounts[$c] ?>)</span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                    <form method="GET" class="search-group" style="display:flex; gap:8px; align-items:center;">
                        <input type="hidden" name="view" value="enrollments">
                        <input type="hidden" name="ecourse" value="<?= e($filterEnrollCourse) ?>">
                        <input type="text" name="esearch" value="<?= e($enrollSearchTerm) ?>" placeholder="Search..."
                            class="search-input">
                        <button type="submit" class="search-btn">Search</button>
                    </form>
                    <div class="dl-group">
                        <a href="admin.php?action=enroll_csv<?= $filterEnrollCourse ? '&ecourse=' . urlencode($filterEnrollCourse) : '' ?><?= $enrollSearchTerm ? '&esearch=' . urlencode($enrollSearchTerm) : '' ?>"
                            class="dl-btn">CSV</a>
                        <a href="admin.php?action=enroll_json<?= $filterEnrollCourse ? '&ecourse=' . urlencode($filterEnrollCourse) : '' ?><?= $enrollSearchTerm ? '&esearch=' . urlencode($enrollSearchTerm) : '' ?>"
                            class="dl-btn">JSON</a>
                    </div>
                </div>

                <!-- Table -->
                <div class="table-wrap">
                    <?php if (empty($enrollRows)): ?>
                        <div class="empty-state">
                            <p><?= $filterEnrollCourse || $enrollSearchTerm ? 'No info requests match your criteria.' : 'No info requests yet.' ?>
                            </p>
                        </div>
                    <?php else: ?>
                        <table>
                            <thead>
                                <tr>
                                    <th><a href="<?= e(buildEnrollUrl(['esort' => 'submitted_at', 'eorder' => ($enrollSortBy == 'submitted_at' && $enrollSortOrder == 'asc') ? 'desc' : 'asc', 'epage' => null])) ?>">Date</a></th>
                                    <th><a href="<?= e(buildEnrollUrl(['esort' => 'name', 'eorder' => ($enrollSortBy == 'name' && $enrollSortOrder == 'asc') ? 'desc' : 'asc', 'epage' => null])) ?>">Name</a></th>
                                    <th><a href="<?= e(buildEnrollUrl(['esort' => 'email', 'eorder' => ($enrollSortBy == 'email' && $enrollSortOrder == 'asc') ? 'desc' : 'asc', 'epage' => null])) ?>">Email</a></th>
                                    <th><a href="<?= e(buildEnrollUrl(['esort' => 'phone', 'eorder' => ($enrollSortBy == 'phone' && $enrollSortOrder == 'asc') ? 'desc' : 'asc', 'epage' => null])) ?>">Phone</a></th>
                                    <th><a href="<?= e(buildEnrollUrl(['esort' => 'course', 'eorder' => ($enrollSortBy == 'course' && $enrollSortOrder == 'asc') ? 'desc' : 'asc', 'epage' => null])) ?>">Course</a></th>
                                    <th>Message</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($enrollRows as $r): ?>
                                    <tr>
                                        <td class="td-date"><?= e(fmtDate($r['submitted_at'] ?? '')) ?></td>
                                        <td><?= e($r['name'] ?? '') ?></td>
                                        <td><a href="mailto:<?= e($r['email'] ?? '') ?>" style="color:var(--accent)"><?= e($r['email'] ?? '') ?></a></td>
                                        <td><?= e($r['phone'] ?? '') ?></td>
                                        <td class="td-course"><?= e($r['course'] ?? '') ?></td>
                                        <td style="max-width:240px;"><?= e(mb_strimwidth($r['message'] ?? '', 0, 80, '…')) ?></td>
                                        <td>
                                            <div class="action-btns">
                                                <button type="button" class="action-btn view-enroll-btn" data-id="<?= e($r['id']) ?>">View</button>
                                                <form method="POST" onsubmit="return confirm('Delete this info request?')" style="display:inline;">
                                                    <input type="hidden" name="csrf_token" value="<?= e($csrf_token) ?>">
                                                    <input type="hidden" name="delete_enroll_id" value="<?= e($r['id']) ?>">
                                                    <button type="submit" class="action-btn delete-btn">Delete</button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>

                <!-- Pagination -->
                <?php if ($totalEnrollPages > 1): ?>
                    <div class="pagination">
                        <?php if ($enrollPage > 1): ?>
                            <a href="<?= e(buildEnrollUrl(['epage' => $enrollPage - 1])) ?>" class="page-link">‹ Prev</a>
                        <?php endif; ?>
                        <?php for ($i = 1; $i <= $totalEnrollPages; $i++): ?>
                            <a href="<?= e(buildEnrollUrl(['epage' => $i])) ?>"
                                class="page-link <?= $i == $enrollPage ? 'active' : '' ?>"><?= $i ?></a>
                        <?php endfor; ?>
                        <?php if ($enrollPage < $totalEnrollPages): ?>
                            <a href="<?= e(buildEnrollUrl(['epage' => $enrollPage + 1])) ?>" class="page-link">Next ›</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

            <?php elseif ($view === 'ad_requests'): ?>

                <!-- Stats -->
                <div class="stats-row">
                    <div class="stat-card">
                        <p class="stat-label">Total Ad Requests</p>
                        <p class="stat-value"><?= $totalAdAll ?></p>
                        <p class="stat-sub">All time</p>
                    </div>
                    <div class="stat-card">
                        <p class="stat-label">Top Package</p>
                        <p class="stat-value" style="font-size:22px;margin-top:6px"><?= e($topAdPackage) ?></p>
                        <p class="stat-sub"><?= $adPackageCounts[$topAdPackage] ?? 0 ?>
                            request<?= ($adPackageCounts[$topAdPackage] ?? 0) == 1 ? '' : 's' ?></p>
                    </div>
                    <div class="stat-card">
                        <p class="stat-label">Today</p>
                        <p class="stat-value"><?= $todayAdCount ?></p>
                        <p class="stat-sub">new today</p>
                    </div>
                    <?php if ($filterAdPackage || $adSearchTerm): ?>
                        <div class="stat-card">
                            <p class="stat-label">Filtered / Search</p>
                            <p class="stat-value"><?= count($allAdRows) ?></p>
                            <p class="stat-sub">results</p>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Controls -->
                <div class="controls-row">
                    <div class="filter-group">
                        <span class="filter-label">Filter:</span>
                        <a href="<?= e(buildAdUrl(['apackage' => null, 'apage' => null])) ?>"
                            class="filter-btn <?= !$filterAdPackage ? 'active' : '' ?>">All</a>
                        <?php foreach (array_keys($adPackageCounts) as $c): ?>
                            <a href="<?= e(buildAdUrl(['apackage' => $c, 'apage' => null])) ?>"
                                class="filter-btn <?= $filterAdPackage === $c ? 'active' : '' ?>">
                                <?= e($c) ?> <span style="opacity:0.5">(<?= $adPackageCounts[$c] ?>)</span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                    <form method="GET" class="search-group" style="display:flex; gap:8px; align-items:center;">
                        <input type="hidden" name="view" value="ad_requests">
                        <input type="hidden" name="apackage" value="<?= e($filterAdPackage) ?>">
                        <input type="text" name="asearch" value="<?= e($adSearchTerm) ?>" placeholder="Search..."
                            class="search-input">
                        <button type="submit" class="search-btn">Search</button>
                    </form>
                    <div class="dl-group">
                        <a href="admin.php?action=ad_csv<?= $filterAdPackage ? '&apackage=' . urlencode($filterAdPackage) : '' ?><?= $adSearchTerm ? '&asearch=' . urlencode($adSearchTerm) : '' ?>"
                            class="dl-btn">CSV</a>
                        <a href="admin.php?action=ad_json<?= $filterAdPackage ? '&apackage=' . urlencode($filterAdPackage) : '' ?><?= $adSearchTerm ? '&asearch=' . urlencode($adSearchTerm) : '' ?>"
                            class="dl-btn">JSON</a>
                    </div>
                </div>

                <!-- Table -->
                <div class="table-wrap">
                    <?php if (empty($adRows)): ?>
                        <div class="empty-state">
                            <p><?= $filterAdPackage || $adSearchTerm ? 'No ad requests match your criteria.' : 'No ad requests yet.' ?>
                            </p>
                        </div>
                    <?php else: ?>
                        <table>
                            <thead>
                                <tr>
                                    <th><a href="<?= e(buildAdUrl(['asort' => 'submitted_at', 'aorder' => ($adSortBy == 'submitted_at' && $adSortOrder == 'asc') ? 'desc' : 'asc', 'apage' => null])) ?>">Date</a></th>
                                    <th><a href="<?= e(buildAdUrl(['asort' => 'name', 'aorder' => ($adSortBy == 'name' && $adSortOrder == 'asc') ? 'desc' : 'asc', 'apage' => null])) ?>">Name</a></th>
                                    <th><a href="<?= e(buildAdUrl(['asort' => 'email', 'aorder' => ($adSortBy == 'email' && $adSortOrder == 'asc') ? 'desc' : 'asc', 'apage' => null])) ?>">Email</a></th>
                                    <th><a href="<?= e(buildAdUrl(['asort' => 'phone', 'aorder' => ($adSortBy == 'phone' && $adSortOrder == 'asc') ? 'desc' : 'asc', 'apage' => null])) ?>">Phone</a></th>
                                    <th><a href="<?= e(buildAdUrl(['asort' => 'package', 'aorder' => ($adSortBy == 'package' && $adSortOrder == 'asc') ? 'desc' : 'asc', 'apage' => null])) ?>">Package</a></th>
                                    <th>Message</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($adRows as $r): ?>
                                    <tr>
                                        <td class="td-date"><?= e(fmtDate($r['submitted_at'] ?? '')) ?></td>
                                        <td><?= e($r['name'] ?? '') ?></td>
                                        <td><a href="mailto:<?= e($r['email'] ?? '') ?>" style="color:var(--accent)"><?= e($r['email'] ?? '') ?></a></td>
                                        <td><?= e($r['phone'] ?? '') ?></td>
                                        <td class="td-course"><?= e($r['package'] ?? '') ?></td>
                                        <td style="max-width:240px;"><?= e(mb_strimwidth($r['message'] ?? '', 0, 80, '…')) ?></td>
                                        <td>
                                            <div class="action-btns">
                                                <button type="button" class="action-btn view-ad-btn" data-id="<?= e($r['id']) ?>">View</button>
                                                <form method="POST" onsubmit="return confirm('Delete this ad request?')" style="display:inline;">
                                                    <input type="hidden" name="csrf_token" value="<?= e($csrf_token) ?>">
                                                    <input type="hidden" name="delete_ad_id" value="<?= e($r['id']) ?>">
                                                    <button type="submit" class="action-btn delete-btn">Delete</button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>

                <!-- Pagination -->
                <?php if ($totalAdPages > 1): ?>
                    <div class="pagination">
                        <?php if ($adPage > 1): ?>
                            <a href="<?= e(buildAdUrl(['apage' => $adPage - 1])) ?>" class="page-link">‹ Prev</a>
                        <?php endif; ?>
                        <?php for ($i = 1; $i <= $totalAdPages; $i++): ?>
                            <a href="<?= e(buildAdUrl(['apage' => $i])) ?>"
                                class="page-link <?= $i == $adPage ? 'active' : '' ?>"><?= $i ?></a>
                        <?php endfor; ?>
                        <?php if ($adPage < $totalAdPages): ?>
                            <a href="<?= e(buildAdUrl(['apage' => $adPage + 1])) ?>" class="page-link">Next ›</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

            <?php else: /* $view === 'logs' */ ?>

                <!-- Stats -->
                <div class="stats-row">
                    <div class="stat-card">
                        <p class="stat-label">Total Events</p>
                        <p class="stat-value"><?= $totalLogAll ?></p>
                        <p class="stat-sub">All time</p>
                    </div>
                    <div class="stat-card">
                        <p class="stat-label">Errors</p>
                        <p class="stat-value" style="color:var(--danger)"><?= $logLevelCounts['error'] ?></p>
                        <p class="stat-sub">need attention</p>
                    </div>
                    <div class="stat-card">
                        <p class="stat-label">Warnings</p>
                        <p class="stat-value" style="color:#d9a441"><?= $logLevelCounts['warning'] ?></p>
                        <p class="stat-sub">worth a look</p>
                    </div>
                    <div class="stat-card">
                        <p class="stat-label">Today</p>
                        <p class="stat-value"><?= $todayLogCount ?></p>
                        <p class="stat-sub">new today</p>
                    </div>
                </div>

                <!-- Controls -->
                <div class="controls-row">
                    <div class="filter-group">
                        <span class="filter-label">Level:</span>
                        <a href="<?= e(buildLogUrl(['llevel' => null, 'lpage' => null])) ?>" class="filter-btn <?= !$filterLogLevel ? 'active' : '' ?>">All</a>
                        <a href="<?= e(buildLogUrl(['llevel' => 'error', 'lpage' => null])) ?>" class="filter-btn <?= $filterLogLevel === 'error' ? 'active' : '' ?>">Error <span style="opacity:0.5">(<?= $logLevelCounts['error'] ?>)</span></a>
                        <a href="<?= e(buildLogUrl(['llevel' => 'warning', 'lpage' => null])) ?>" class="filter-btn <?= $filterLogLevel === 'warning' ? 'active' : '' ?>">Warning <span style="opacity:0.5">(<?= $logLevelCounts['warning'] ?>)</span></a>
                        <a href="<?= e(buildLogUrl(['llevel' => 'info', 'lpage' => null])) ?>" class="filter-btn <?= $filterLogLevel === 'info' ? 'active' : '' ?>">Info <span style="opacity:0.5">(<?= $logLevelCounts['info'] ?>)</span></a>
                    </div>
                    <div class="filter-group">
                        <span class="filter-label">Feature:</span>
                        <a href="<?= e(buildLogUrl(['lsource' => null, 'lpage' => null])) ?>" class="filter-btn <?= !$filterLogSource ? 'active' : '' ?>">All</a>
                        <?php foreach (array_keys($logSources) as $s): ?>
                            <a href="<?= e(buildLogUrl(['lsource' => $s, 'lpage' => null])) ?>" class="filter-btn <?= $filterLogSource === $s ? 'active' : '' ?>"><?= e($s) ?> <span style="opacity:0.5">(<?= $logSources[$s] ?>)</span></a>
                        <?php endforeach; ?>
                    </div>
                    <form method="GET" class="search-group" style="display:flex; gap:8px; align-items:center;">
                        <input type="hidden" name="view" value="logs">
                        <input type="hidden" name="llevel" value="<?= e($filterLogLevel) ?>">
                        <input type="hidden" name="lsource" value="<?= e($filterLogSource) ?>">
                        <input type="text" name="lsearch" value="<?= e($logSearchTerm) ?>" placeholder="Search..." class="search-input">
                        <button type="submit" class="search-btn">Search</button>
                    </form>
                    <div class="dl-group">
                        <a href="<?= e(buildLogUrl(['lorder' => $logSortOrder === 'asc' ? 'desc' : 'asc'])) ?>" class="dl-btn"><?= $logSortOrder === 'asc' ? 'Oldest First' : 'Newest First' ?></a>
                        <a href="admin.php?action=logs_json<?= $filterLogLevel ? '&llevel=' . urlencode($filterLogLevel) : '' ?><?= $filterLogSource ? '&lsource=' . urlencode($filterLogSource) : '' ?>" class="dl-btn">JSON</a>
                        <form method="POST" onsubmit="return confirm('Permanently clear the entire log? This cannot be undone.')" style="display:inline;">
                            <input type="hidden" name="csrf_token" value="<?= e($csrf_token) ?>">
                            <input type="hidden" name="clear_logs" value="1">
                            <button type="submit" class="dl-btn" style="border-color:var(--danger);color:var(--danger);">Clear Log</button>
                        </form>
                    </div>
                </div>

                <!-- Table -->
                <div class="table-wrap">
                    <?php if (empty($logRows)): ?>
                        <div class="empty-state">
                            <p><?= $filterLogLevel || $filterLogSource || $logSearchTerm ? 'No log entries match your criteria.' : 'No errors or warnings logged yet.' ?></p>
                        </div>
                    <?php else: ?>
                        <table>
                            <thead>
                                <tr>
                                    <th>Time</th>
                                    <th>Level</th>
                                    <th>Feature</th>
                                    <th>Message</th>
                                    <th>IP</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($logRows as $r): ?>
                                    <tr>
                                        <td class="td-date"><?= e(fmtDate($r['logged_at'] ?? '')) ?></td>
                                        <td><span class="pill-level pill-<?= e($r['level'] ?? 'info') ?>"><?= e($r['level'] ?? 'info') ?></span></td>
                                        <td class="td-course"><?= e($r['source'] ?? '') ?></td>
                                        <td style="max-width:340px;"><?= e($r['message'] ?? '') ?></td>
                                        <td><?= e($r['ip'] ?? '') ?></td>
                                        <td>
                                            <div class="action-btns">
                                                <?php if (!empty($r['context'])): ?>
                                                    <button type="button" class="action-btn view-log-btn" data-id="<?= e($r['id']) ?>">Context</button>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>

                <!-- Pagination -->
                <?php if ($totalLogPages > 1): ?>
                    <div class="pagination">
                        <?php if ($logPage > 1): ?>
                            <a href="<?= e(buildLogUrl(['lpage' => $logPage - 1])) ?>" class="page-link">‹ Prev</a>
                        <?php endif; ?>
                        <?php for ($i = 1; $i <= $totalLogPages; $i++): ?>
                            <a href="<?= e(buildLogUrl(['lpage' => $i])) ?>" class="page-link <?= $i == $logPage ? 'active' : '' ?>"><?= $i ?></a>
                        <?php endfor; ?>
                        <?php if ($logPage < $totalLogPages): ?>
                            <a href="<?= e(buildLogUrl(['lpage' => $logPage + 1])) ?>" class="page-link">Next ›</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

            <?php endif; ?>

        </main>

        <!-- Modal -->
        <div class="modal-overlay" id="modal-overlay">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title" id="modal-title">Registration Details</h2>
                    <button class="modal-close" id="modal-close">&times;</button>
                </div>
                <div class="modal-body" id="modal-body">
                    <!-- Filled by JS -->
                </div>
            </div>
        </div>

        <script>
            const allRegistrations = <?= json_encode($allRows, JSON_UNESCAPED_SLASHES) ?>;
            const allEnrollments = <?= json_encode($allEnrollRows, JSON_UNESCAPED_SLASHES) ?>;
            const allAdRequests = <?= json_encode($allAdRows, JSON_UNESCAPED_SLASHES) ?>;
            const allLogs = <?= json_encode($allLogRows, JSON_UNESCAPED_SLASHES) ?>;

            // Registration/enrollment field values are visitor-submitted, so they
            // must be escaped before landing in innerHTML  a name or message
            // containing markup would otherwise execute in the admin's browser.
            function escapeHtml(str) {
                const div = document.createElement('div');
                div.textContent = str ?? '';
                return div.innerHTML;
            }

            document.addEventListener('DOMContentLoaded', () => {
                const modalOverlay = document.getElementById('modal-overlay');
                const modalTitle = document.getElementById('modal-title');
                const modalClose = document.getElementById('modal-close');

                document.querySelectorAll('.view-details-btn').forEach(btn => {
                    btn.addEventListener('click', function() {
                        const reg = allRegistrations.find(r => r.id === this.dataset.id);
                        if (reg) {
                            modalTitle.textContent = 'Registration Details';
                            populateModal(reg);
                            modalOverlay.classList.add('active');
                        }
                    });
                });

                document.querySelectorAll('.view-enroll-btn').forEach(btn => {
                    btn.addEventListener('click', function() {
                        const enroll = allEnrollments.find(r => r.id === this.dataset.id);
                        if (enroll) {
                            modalTitle.textContent = 'Info Request Details';
                            populateEnrollModal(enroll);
                            modalOverlay.classList.add('active');
                        }
                    });
                });

                document.querySelectorAll('.view-ad-btn').forEach(btn => {
                    btn.addEventListener('click', function() {
                        const ad = allAdRequests.find(r => r.id === this.dataset.id);
                        if (ad) {
                            modalTitle.textContent = 'Ad Request Details';
                            populateAdModal(ad);
                            modalOverlay.classList.add('active');
                        }
                    });
                });

                document.querySelectorAll('.view-log-btn').forEach(btn => {
                    btn.addEventListener('click', function() {
                        const log = allLogs.find(r => r.id === this.dataset.id);
                        if (log) {
                            modalTitle.textContent = 'Log Context';
                            populateLogModal(log);
                            modalOverlay.classList.add('active');
                        }
                    });
                });

                modalClose.addEventListener('click', () => modalOverlay.classList.remove('active'));
                modalOverlay.addEventListener('click', (e) => {
                    if (e.target === modalOverlay) modalOverlay.classList.remove('active');
                });
            });

            function renderFieldTable(fields) {
                let html = '<table>';
                fields.forEach(([label, value]) => {
                    html += `<tr><td>${escapeHtml(label)}</td><td>${escapeHtml(value)}</td></tr>`;
                });
                html += '</table>';
                return html;
            }

            function populateModal(reg) {
                const tableHtml = renderFieldTable([
                    ['Registration ID', reg.id],
                    ['Full Name', reg.full_name],
                    ['Email', reg.email],
                    ['Phone', reg.phone],
                    ['Date of Birth', reg.dob],
                    ['Gender', reg.gender || ''],
                    ['Nationality', reg.nationality || ''],
                    ['Education Level', reg.prev_edu],
                    ['Institution', reg.institution || ''],
                    ['Graduation Year', reg.grad_year || ''],
                    ['Field of Study', reg.major || ''],
                    ['Program', reg.program],
                    ['Schedule', reg.schedule || ''],
                    ['Fyda ID', reg.fyda_id],
                    ['Submitted At', reg.submitted_at],
                    ['Creative Goals', reg.goals || '']
                ]);

                let imagesHtml = '<div class="modal-images">';
                if (reg.student_photo) {
                    imagesHtml +=
                        `<div><strong>Student Photo</strong><br><img src="${escapeHtml(reg.student_photo)}" alt="Student Photo"></div>`;
                }
                if (reg.id_front) {
                    imagesHtml += `<div><strong>ID Front</strong><br><img src="${escapeHtml(reg.id_front)}" alt="ID Front"></div>`;
                }
                if (reg.id_back) {
                    imagesHtml += `<div><strong>ID Back</strong><br><img src="${escapeHtml(reg.id_back)}" alt="ID Back"></div>`;
                }
                imagesHtml += '</div>';

                document.getElementById('modal-body').innerHTML = tableHtml + imagesHtml;
            }

            function populateEnrollModal(enroll) {
                const tableHtml = renderFieldTable([
                    ['Request ID', enroll.id],
                    ['Name', enroll.name],
                    ['Email', enroll.email],
                    ['Phone', enroll.phone],
                    ['Course', enroll.course],
                    ['Message', enroll.message || ''],
                    ['Submitted At', enroll.submitted_at],
                    ['IP Address', enroll.ip || '']
                ]);
                document.getElementById('modal-body').innerHTML = tableHtml;
            }

            function populateAdModal(ad) {
                const tableHtml = renderFieldTable([
                    ['Request ID', ad.id],
                    ['Name', ad.name],
                    ['Email', ad.email],
                    ['Phone', ad.phone],
                    ['Package', ad.package],
                    ['Message', ad.message || ''],
                    ['Submitted At', ad.submitted_at],
                    ['IP Address', ad.ip || '']
                ]);
                document.getElementById('modal-body').innerHTML = tableHtml;
            }

            function populateLogModal(log) {
                const tableHtml = renderFieldTable([
                    ['Log ID', log.id],
                    ['Level', log.level],
                    ['Feature', log.source],
                    ['Message', log.message],
                    ['IP Address', log.ip || ''],
                    ['Logged At', log.logged_at]
                ]);
                const contextJson = JSON.stringify(log.context || {}, null, 2);
                const contextHtml = `<pre style="white-space:pre-wrap;word-break:break-word;background:var(--sur2);padding:12px;border-radius:4px;font-family:var(--font-mono);font-size:12px;margin-top:16px;">${escapeHtml(contextJson)}</pre>`;
                document.getElementById('modal-body').innerHTML = tableHtml + contextHtml;
            }
        </script>
    <?php endif; ?>

</body>

</html>