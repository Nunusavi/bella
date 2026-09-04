<?php

/**
 * bella_log()  shared, structured event log for every PHP feature on the
 * site (register.php, save.php, admin.php, captcha.php). Written to
 * data/logs.json (same directory .htaccess that already blocks direct web
 * access to data/) and surfaced in admin.php under the "Logs" tab, so
 * failures don't just disappear into a server error log nobody checks.
 */

define('BELLA_LOG_FILE', __DIR__ . '/data/logs.json');
define('BELLA_LOG_MAX_ENTRIES', 2000); // bounded so the file can't grow forever

/**
 * @param string $level   'error' | 'warning' | 'info'
 * @param string $source  which feature logged this, e.g. 'register.php'
 * @param string $message short human-readable summary
 * @param array  $context optional extra detail (ids, field names, etc.)
 */
function bella_log(string $level, string $source, string $message, array $context = []): void
{
    $dir = dirname(BELLA_LOG_FILE);
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }

    $entry = [
        'id'        => 'log_' . bin2hex(random_bytes(8)),
        'level'     => in_array($level, ['error', 'warning', 'info'], true) ? $level : 'info',
        'source'    => $source,
        'message'   => $message,
        'context'   => $context,
        'ip'        => $_SERVER['REMOTE_ADDR'] ?? 'cli',
        'logged_at' => date('c'),
    ];

    $fp = fopen(BELLA_LOG_FILE, 'c+');
    if ($fp === false) {
        error_log('[bella_log] Cannot open log file: ' . BELLA_LOG_FILE);
        return;
    }
    if (!flock($fp, LOCK_EX)) {
        fclose($fp);
        error_log('[bella_log] Could not acquire lock on log file');
        return;
    }

    $raw = stream_get_contents($fp);
    $data = json_decode($raw, true);
    if (!is_array($data)) $data = [];

    $data[] = $entry;
    if (count($data) > BELLA_LOG_MAX_ENTRIES) {
        $data = array_slice($data, -BELLA_LOG_MAX_ENTRIES); // drop oldest
    }

    $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    ftruncate($fp, 0);
    rewind($fp);
    fwrite($fp, $json);
    fflush($fp);
    flock($fp, LOCK_UN);
    fclose($fp);
}
