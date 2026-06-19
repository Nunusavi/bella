<?php
session_start();

define('ADMIN_PASSWORD', 'bella2026'); // ← change before going live
define('DATA_FILE',      __DIR__ . '/data/registrations.json');

/* ---- Auth ---- */
$loginError = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['password'])) {
        if (hash_equals(ADMIN_PASSWORD, $_POST['password'])) {
            $_SESSION['bella_admin'] = true;
        } else {
            $loginError = true;
        }
    }
    if (isset($_POST['logout'])) {
        session_destroy();
        header('Location: admin.php');
        exit;
    }
    if (isset($_POST['delete_id']) && !empty($_SESSION['bella_admin'])) {
        $deleteId = trim($_POST['delete_id']);
        if (file_exists(DATA_FILE)) {
            $rows = json_decode(file_get_contents(DATA_FILE), true) ?? [];
            $rows = array_values(array_filter($rows, fn($r) => $r['id'] !== $deleteId));
            file_put_contents(DATA_FILE, json_encode($rows, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        }
        header('Location: admin.php' . (isset($_GET['course']) ? '?course=' . urlencode($_GET['course']) : ''));
        exit;
    }
}

$isAuth = !empty($_SESSION['bella_admin']);

/* ---- Download ---- */
if ($isAuth && isset($_GET['download'])) {
    $rows = file_exists(DATA_FILE) ? (json_decode(file_get_contents(DATA_FILE), true) ?? []) : [];
    if ($_GET['download'] === 'json') {
        header('Content-Type: application/json');
        header('Content-Disposition: attachment; filename="registrations_' . date('Y-m-d') . '.json"');
        echo json_encode($rows, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        exit;
    }
    if ($_GET['download'] === 'csv') {
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="registrations_' . date('Y-m-d') . '.csv"');
        echo "\xEF\xBB\xBF"; // UTF-8 BOM for Excel
        $out = fopen('php://output', 'w');
        fputcsv($out, ['Name', 'Email', 'Phone', 'Course', 'Message', 'Submitted At']);
        foreach ($rows as $r) {
            fputcsv($out, [$r['name'], $r['email'], $r['phone'], $r['course'], $r['message'], $r['submitted_at']]);
        }
        fclose($out);
        exit;
    }
}

/* ---- Data ---- */
$allRows = [];
if ($isAuth && file_exists(DATA_FILE)) {
    $allRows = array_reverse(json_decode(file_get_contents(DATA_FILE), true) ?? []);
}
$total = count($allRows);

// Course breakdown
$courseCounts = [];
foreach ($allRows as $r) {
    $c = $r['course'] ?? 'Unknown';
    $courseCounts[$c] = ($courseCounts[$c] ?? 0) + 1;
}
arsort($courseCounts);
$topCourse = $courseCounts ? array_key_first($courseCounts) : '—';

// Filter
$filterCourse = $_GET['course'] ?? '';
$rows = $filterCourse
    ? array_values(array_filter($allRows, fn($r) => $r['course'] === $filterCourse))
    : $allRows;

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function fmtDate($iso) {
    try { return (new DateTime($iso))->format('d M Y, H:i'); } catch (Exception $e) { return $iso; }
}
?><!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin — Bella Training Center</title>
  <link rel="icon" type="image/png" href="images/Artboard 7@4x.png">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;600&family=Inter:wght@300;400;500&family=DM+Mono:wght@400;500&display=swap" rel="stylesheet">
  <style>
    :root {
      --bg:      #0D0D0D;
      --surface: #161616;
      --sur2:    #1A1A1A;
      --text:    #F0EDE6;
      --muted:   #8A8580;
      --accent:  #D4873A;
      --danger:  #c0392b;
      --success: #27ae60;
      --font-display: 'Cormorant Garamond', Georgia, serif;
      --font-body:    'Inter', system-ui, sans-serif;
      --font-mono:    'DM Mono', monospace;
    }
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    html { scroll-behavior: smooth; }
    body {
      background: var(--bg);
      color: var(--text);
      font-family: var(--font-body);
      font-size: 14px;
      line-height: 1.6;
      -webkit-font-smoothing: antialiased;
      min-height: 100vh;
    }
    a { color: inherit; text-decoration: none; }
    button, input, select { font-family: inherit; }

    /* ---- Login ---- */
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
    .login-card input[type="password"]:focus { border-color: var(--accent); }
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
    .login-btn:hover { opacity: 0.85; }
    .login-error {
      margin-top: 16px;
      font-family: var(--font-mono);
      font-size: 10px;
      color: #e74c3c;
      letter-spacing: 0.04em;
    }

    /* ---- Admin Layout ---- */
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
      z-index: 10;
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
    .logout-btn:hover { border-color: var(--accent); color: var(--accent); }

    .admin-main {
      padding: clamp(24px, 4vw, 48px);
      max-width: 1280px;
      margin-inline: auto;
    }

    /* ---- Stats ---- */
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

    /* ---- Controls ---- */
    .controls-row {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 16px;
      flex-wrap: wrap;
      margin-bottom: 20px;
    }
    .filter-group {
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
    .dl-group {
      display: flex;
      gap: 8px;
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
    .dl-btn:hover { border-color: var(--accent); color: var(--accent); }

    /* ---- Table ---- */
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
    tbody tr:last-child { border-bottom: none; }
    tbody tr:hover { background: rgba(255,255,255,0.02); }
    tbody td {
      padding: 14px 18px;
      vertical-align: top;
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
    .td-msg {
      max-width: 200px;
      color: var(--muted);
      font-size: 12px;
    }
    .delete-btn {
      background: none;
      border: 1px solid rgba(192, 57, 43, 0.3);
      color: rgba(192, 57, 43, 0.6);
      font-family: var(--font-mono);
      font-size: 9px;
      letter-spacing: 0.1em;
      text-transform: uppercase;
      padding: 5px 10px;
      cursor: pointer;
      transition: border-color 0.2s, color 0.2s, background 0.2s;
    }
    .delete-btn:hover {
      border-color: var(--danger);
      color: #fff;
      background: var(--danger);
    }

    /* ---- Empty state ---- */
    .empty-state {
      padding: 64px;
      text-align: center;
      color: var(--muted);
    }
    .empty-state p { font-family: var(--font-mono); font-size: 12px; letter-spacing: 0.06em; }
  </style>
</head>
<body>

<?php if (!$isAuth): ?>
<!-- ==================== LOGIN ==================== -->
<div class="login-wrap">
  <div class="login-card">
    <img src="images/Artboard 4@4x.png" alt="Bella Training Center" class="login-logo">
    <h1 class="login-title">Admin Panel</h1>
    <p class="login-sub">Bella Training Center</p>
    <form method="POST">
      <label for="pw">Password</label>
      <input type="password" id="pw" name="password" autofocus autocomplete="current-password">
      <button type="submit" class="login-btn">Sign In</button>
    </form>
    <?php if ($loginError): ?>
      <p class="login-error">Incorrect password. Please try again.</p>
    <?php endif; ?>
  </div>
</div>

<?php else: ?>
<!-- ==================== DASHBOARD ==================== -->
<header class="admin-header">
  <div class="admin-header-left">
    <img src="images/Artboard 4@4x.png" alt="Bella Training Center">
    <span class="admin-header-title">Admin Panel</span>
  </div>
  <form method="POST">
    <button type="submit" name="logout" value="1" class="logout-btn">Sign Out</button>
  </form>
</header>

<main class="admin-main">

  <!-- Stats -->
  <div class="stats-row">
    <div class="stat-card">
      <p class="stat-label">Total Registrations</p>
      <p class="stat-value"><?= $total ?></p>
      <p class="stat-sub">All time</p>
    </div>
    <div class="stat-card">
      <p class="stat-label">Top Program</p>
      <p class="stat-value" style="font-size:22px;margin-top:6px"><?= e($topCourse) ?></p>
      <p class="stat-sub"><?= $courseCounts[$topCourse] ?? 0 ?> registration<?= ($courseCounts[$topCourse] ?? 0) !== 1 ? 's' : '' ?></p>
    </div>
    <?php if ($filterCourse): ?>
    <div class="stat-card">
      <p class="stat-label">Filtered — <?= e($filterCourse) ?></p>
      <p class="stat-value"><?= count($rows) ?></p>
      <p class="stat-sub">registration<?= count($rows) !== 1 ? 's' : '' ?></p>
    </div>
    <?php endif; ?>
  </div>

  <!-- Controls -->
  <div class="controls-row">
    <div class="filter-group">
      <span class="filter-label">Filter:</span>
      <a href="admin.php" class="filter-btn <?= !$filterCourse ? 'active' : '' ?>">All</a>
      <?php foreach (array_keys($courseCounts) as $c): ?>
        <a href="admin.php?course=<?= urlencode($c) ?>" class="filter-btn <?= $filterCourse === $c ? 'active' : '' ?>">
          <?= e($c) ?> <span style="opacity:0.5">(<?= $courseCounts[$c] ?>)</span>
        </a>
      <?php endforeach; ?>
    </div>
    <div class="dl-group">
      <a href="admin.php?download=csv" class="dl-btn">
        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
        CSV
      </a>
      <a href="admin.php?download=json" class="dl-btn">
        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
        JSON
      </a>
    </div>
  </div>

  <!-- Table -->
  <div class="table-wrap">
    <?php if (empty($rows)): ?>
      <div class="empty-state">
        <p><?= $filterCourse ? 'No registrations for this program yet.' : 'No registrations yet.' ?></p>
      </div>
    <?php else: ?>
    <table>
      <thead>
        <tr>
          <th>Date</th>
          <th>Name</th>
          <th>Email</th>
          <th>Phone</th>
          <th>Program</th>
          <th>Message</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($rows as $r): ?>
        <tr>
          <td class="td-date"><?= e(fmtDate($r['submitted_at'])) ?></td>
          <td><?= e($r['name']) ?></td>
          <td><a href="mailto:<?= e($r['email']) ?>" style="color:var(--accent)"><?= e($r['email']) ?></a></td>
          <td><?= e($r['phone']) ?></td>
          <td class="td-course"><?= e($r['course']) ?></td>
          <td class="td-msg" title="<?= e($r['message']) ?>">
            <?= e(mb_strlen($r['message']) > 70 ? mb_substr($r['message'], 0, 67) . '…' : $r['message']) ?>
          </td>
          <td>
            <form method="POST" onsubmit="return confirm('Delete this registration?')">
              <input type="hidden" name="delete_id" value="<?= e($r['id']) ?>">
              <button type="submit" class="delete-btn">Delete</button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </div>

</main>
<?php endif; ?>

</body>
</html>
