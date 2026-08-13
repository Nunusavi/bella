<?php
session_start();

// ------------------ Configuration ------------------
define('ADMIN_PASSWORD_HASH', password_hash('bella2026', PASSWORD_DEFAULT)); // CHANGE THIS
define('DATA_FILE', __DIR__ . '/data/registrations.json');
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
}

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
$topCourse = $courseCounts ? array_key_first($courseCounts) : '—';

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
    $allRows = array_values(array_filter($allRows, function($r) use ($searchTerm) {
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
usort($allRows, function($a, $b) use ($sortBy, $sortOrder) {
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
                $r['id'] ?? '', $r['full_name'] ?? '', $r['email'] ?? '', $r['phone'] ?? '',
                $r['dob'] ?? '', $r['gender'] ?? '', $r['nationality'] ?? '', $r['prev_edu'] ?? '',
                $r['institution'] ?? '', $r['grad_year'] ?? '', $r['major'] ?? '', $r['program'] ?? '',
                $r['schedule'] ?? '', $r['goals'] ?? '', $r['fyda_id'] ?? '', $r['submitted_at'] ?? ''
            ]);
        }
        fclose($out);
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
            if (($r['id'] ?? '') === $regId) { $single = $r; break; }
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
function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function fmtDate($iso) {
    try { return (new DateTime($iso))->format('d M Y, H:i'); } catch (Exception $e) { return $iso; }
}

function buildUrl($params = []) {
    $current = $_GET;
    foreach ($params as $key => $value) {
        if ($value === null || $value === '') unset($current[$key]);
        else $current[$key] = $value;
    }
    return 'admin.php?' . http_build_query($current);
}

// ------------------ HTML Generators for Print (PDF) ------------------
function generatePrintAllHtml($rows, $filterCourse = '', $searchTerm = '') {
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

function generatePrintSingleHtml($r) {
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
        'Gender' => $r['gender'] ?? '—',
        'Nationality' => $r['nationality'] ?? '—',
        'Highest Education' => $r['prev_edu'] ?? '',
        'Institution' => $r['institution'] ?? '—',
        'Graduation Year' => $r['grad_year'] ?? '—',
        'Field of Study' => $r['major'] ?? '—',
        'Program of Interest' => $r['program'] ?? '',
        'Preferred Schedule' => $r['schedule'] ?? '—',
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
    <title>Admin — Bella Training Center</title>
    <link rel="icon" type="image/png" href="images/Artboard 7@4x.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;600&family=Inter:wght@300;400;500&family=DM+Mono:wght@400;500&display=swap"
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
        --font-display: 'Cormorant Garamond', Georgia, serif;
        --font-body: 'Inter', system-ui, sans-serif;
        --font-mono: 'DM Mono', monospace;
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

    .table-wrap {
        background: var(--surface);
        border: 1px solid var(--sur2);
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
        border-radius: 4px;
        border: 1px solid var(--sur2);
    }

    .thumb-id {
        max-width: 80px;
        max-height: 50px;
        border-radius: 4px;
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
        border-radius: 4px;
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
                                class="thumb-img" alt="Student photo"><?php else: ?>—<?php endif; ?></td>
                        <td><?php if (!empty($r['id_front'])): ?><img src="<?= e($r['id_front']) ?>" class="thumb-id"
                                alt="ID front"><?php else: ?>—<?php endif; ?></td>
                        <td><?php if (!empty($r['id_back'])): ?><img src="<?= e($r['id_back']) ?>" class="thumb-id"
                                alt="ID back"><?php else: ?>—<?php endif; ?></td>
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

    document.addEventListener('DOMContentLoaded', () => {
        const modalOverlay = document.getElementById('modal-overlay');
        const modalBody = document.getElementById('modal-body');
        const modalClose = document.getElementById('modal-close');

        document.querySelectorAll('.view-details-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const id = this.dataset.id;
                const reg = allRegistrations.find(r => r.id === id);
                if (reg) {
                    populateModal(reg);
                    modalOverlay.classList.add('active');
                }
            });
        });

        modalClose.addEventListener('click', () => modalOverlay.classList.remove('active'));
        modalOverlay.addEventListener('click', (e) => {
            if (e.target === modalOverlay) modalOverlay.classList.remove('active');
        });
    });

    function populateModal(reg) {
        const fields = [
            ['Registration ID', reg.id],
            ['Full Name', reg.full_name],
            ['Email', reg.email],
            ['Phone', reg.phone],
            ['Date of Birth', reg.dob],
            ['Gender', reg.gender || '—'],
            ['Nationality', reg.nationality || '—'],
            ['Education Level', reg.prev_edu],
            ['Institution', reg.institution || '—'],
            ['Graduation Year', reg.grad_year || '—'],
            ['Field of Study', reg.major || '—'],
            ['Program', reg.program],
            ['Schedule', reg.schedule || '—'],
            ['Fyda ID', reg.fyda_id],
            ['Submitted At', reg.submitted_at],
            ['Creative Goals', reg.goals || '—']
        ];

        let tableHtml = '<table>';
        fields.forEach(([label, value]) => {
            tableHtml += `<tr><td>${label}</td><td>${value}</td></tr>`;
        });
        tableHtml += '</table>';

        let imagesHtml = '<div class="modal-images">';
        if (reg.student_photo) {
            imagesHtml +=
                `<div><strong>Student Photo</strong><br><img src="${reg.student_photo}" alt="Student Photo"></div>`;
        }
        if (reg.id_front) {
            imagesHtml += `<div><strong>ID Front</strong><br><img src="${reg.id_front}" alt="ID Front"></div>`;
        }
        if (reg.id_back) {
            imagesHtml += `<div><strong>ID Back</strong><br><img src="${reg.id_back}" alt="ID Back"></div>`;
        }
        imagesHtml += '</div>';

        document.getElementById('modal-body').innerHTML = tableHtml + imagesHtml;
    }
    </script>
    <?php endif; ?>

</body>

</html>