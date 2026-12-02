<?php
define('ROOT', dirname(__DIR__));
define('UPLOAD_DIR', ROOT . '/storage/uploads');
const PER_PAGE = 10;

$cfgFile = ROOT . '/config/config.php';
if (!is_file($cfgFile)) { http_response_code(500); exit('Missing config/config.php - copy config/config.sample.php to config/config.php and edit it.'); }
$GLOBALS['CONFIG'] = require $cfgFile;
$GLOBALS['MSG'] = require __DIR__ . '/messages.php';

ini_set('display_errors', '0');   // never show raw PHP errors to users
error_reporting(E_ALL);
ini_set('log_errors', '1');
@mkdir(ROOT . '/storage/logs', 0775, true);
@mkdir(UPLOAD_DIR, 0775, true);
ini_set('error_log', ROOT . '/storage/logs/php_errors.log');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: same-origin');
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();

function cfg(string $k, $d = null) { return $GLOBALS['CONFIG'][$k] ?? $d; }
function msg(string $k, array $r = []): string {
    $t = $GLOBALS['MSG'][$k] ?? $k;
    foreach ($r as $a => $b) { $t = str_replace(':' . $a, (string)$b, $t); }
    return $t;
}
function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function is_ajax(): bool { return ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch'; }
function base_url(): string { return rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/'); }
function url(string $p = ''): string { return base_url() . '/' . ltrim($p, '/'); }
function redirect(string $p) { header('Location: ' . (preg_match('#^https?://#', $p) ? $p : url($p))); exit; }
function json_out(array $d, int $code = 200) { http_response_code($code); header('Content-Type: application/json'); echo json_encode($d); exit; }
function safe_back(string $default = 'home.php'): string {
    $b = $_POST['back'] ?? '';
    return preg_match('/^[a-z_]+\.php(\?[A-Za-z0-9_=&%.\-]*)?$/', $b) ? $b : $default;
}

set_exception_handler(function (Throwable $ex) {
    error_log((string)$ex);
    http_response_code(500);
    if (is_ajax()) { header('Content-Type: application/json'); echo json_encode(['ok' => false, 'message' => msg('error')]); return; }
    echo '<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><link rel="stylesheet" href="' . e(url('assets/css/style.css')) . '"><div class="center-box"><h1>Oops</h1><p>' . e(msg('error')) . '</p><a class="btn" href="' . e(url('index.php')) . '">Go home</a></div>';
});

/* ---------- database ---------- */
function db(): PDO {
    static $pdo = null;
    if (!$pdo) {
        $c = cfg('db');
        $pdo = new PDO("mysql:host={$c['host']};port={$c['port']};dbname={$c['name']};charset=utf8mb4", $c['user'], $c['pass'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }
    return $pdo;
}
function q(string $sql, array $p = []): PDOStatement { $s = db()->prepare($sql); $s->execute($p); return $s; }
function row(string $sql, array $p = []) { $r = q($sql, $p)->fetch(); return $r ?: null; }
function rows(string $sql, array $p = []): array { return q($sql, $p)->fetchAll(); }
function val(string $sql, array $p = []) { return q($sql, $p)->fetchColumn(); }
function like(string $s): string { return '%' . addcslashes($s, '%_\\') . '%'; }

/* ---------- flash + CSRF ---------- */
function flash(string $type, string $m): void { $_SESSION['flash'][] = [$type, $m]; }
function pull_flash(): array { $f = $_SESSION['flash'] ?? []; unset($_SESSION['flash']); return $f; }
function csrf_token(): string { if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(32)); } return $_SESSION['csrf']; }
function csrf_field(): string { return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">'; }
function csrf_check(): void {
    $t = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!hash_equals(csrf_token(), (string)$t)) {
        if (is_ajax()) { json_out(['ok' => false, 'message' => msg('error')], 419); }
        flash('error', msg('error')); redirect('index.php');
    }
}
function post_only(): void { if ($_SERVER['REQUEST_METHOD'] !== 'POST') { redirect('index.php'); } csrf_check(); }

/* ---------- auth / roles ---------- */
function current_user(): ?array {
    static $u = false;
    if ($u === false) {
        $u = null;
        if (!empty($_SESSION['uid'])) { $u = row('SELECT * FROM users WHERE id=?', [$_SESSION['uid']]); if (!$u) { unset($_SESSION['uid']); } }
    }
    return $u;
}
function require_login(): array { $u = current_user(); if (!$u) { redirect('signin.php'); } return $u; }
function seeker_profile(int $uid): ?array { return row('SELECT * FROM seeker_profiles WHERE user_id=?', [$uid]); }
function employer_profile(int $uid): ?array { return row('SELECT * FROM employer_profiles WHERE user_id=?', [$uid]); }
function active_role(): ?string {
    $u = current_user(); if (!$u) { return null; }
    $s = seeker_profile((int)$u['id']); $e = employer_profile((int)$u['id']);
    $r = $_SESSION['role'] ?? null;
    if ($r === 'seeker' && $s) { return 'seeker'; }
    if ($r === 'employer' && $e) { return 'employer'; }
    if ($e) { $_SESSION['role'] = 'employer'; return 'employer'; }   // A4: both -> employer
    if ($s) { $_SESSION['role'] = 'seeker'; return 'seeker'; }
    return null;
}
function require_role(?string $need = null): string {
    require_login();
    $r = active_role();
    if (!$r) { redirect('choose_role.php'); }
    if ($need && $r !== $need) { redirect('home.php'); }
    return $r;
}
function login_user(int $uid): void {
    session_regenerate_id(true);
    $_SESSION['uid'] = $uid; unset($_SESSION['role']);
}
function after_login_target(): string { return active_role() ? 'home.php' : 'choose_role.php'; }

/* ---------- settings / notifications ---------- */
const SETTING_DEFAULTS = ['push_all' => 1, 'relevant_jobs' => 1, 'match_found' => 1, 'invitations' => 1, 'meetings' => 1,
    'meeting_reminders' => 1, 'pending_invites' => 1, 'applicant' => 1, 'pending_applicants' => 1, 'promo' => 1, 'plan_renewal' => 1];
function user_settings(int $uid): array {
    $j = val('SELECT settings FROM users WHERE id=?', [$uid]);
    $s = $j ? json_decode($j, true) : [];
    return array_merge(SETTING_DEFAULTS, is_array($s) ? $s : []);
}
function notify(int $uid, string $role, string $type, string $title, string $message): void {
    $map = ['match' => 'match_found', 'invitation' => 'invitations', 'applicant' => 'applicant', 'interview' => 'meetings'];
    $s = user_settings($uid);
    if (!$s['push_all'] || (isset($map[$type]) && !$s[$map[$type]])) { return; }
    q('INSERT INTO notifications(user_id,role,title,message,type) VALUES(?,?,?,?,?)', [$uid, $role, $title, $message, $type]);
}
function unread_count(int $uid, string $role): int { return (int)val('SELECT COUNT(*) FROM notifications WHERE user_id=? AND role=? AND is_read=0', [$uid, $role]); }

/* ---------- subscription ---------- */
function subscription(int $uid): ?array { return row('SELECT * FROM subscriptions WHERE user_id=? ORDER BY id DESC LIMIT 1', [$uid]); }
function trial_expired(int $uid): bool { $s = subscription($uid); return $s && $s['end_date'] < date('Y-m-d'); }

/* ---------- misc helpers ---------- */
function money($n): string { return cfg('currency', '') . number_format((float)$n); }
function money_in($v): ?int { $v = str_replace([',', ' '], '', trim((string)$v)); return preg_match('/^\d{1,9}$/', $v) ? (int)$v : null; }
function time_ago(string $dt): string {
    $d = time() - strtotime($dt);
    if ($d < 60) { return 'just now'; } if ($d < 3600) { return floor($d / 60) . ' min ago'; }
    if ($d < 86400) { return floor($d / 3600) . ' h ago'; } if ($d < 604800) { return floor($d / 86400) . ' d ago'; }
    return date('d M Y', strtotime($dt));
}
function file_url(?string $f): string { return $f ? url('file.php?f=' . rawurlencode($f)) : ''; }
function avatar(?string $file, string $name, string $cls = 'avatar'): string {
    if ($file) { return '<img class="' . $cls . '" src="' . e(file_url($file)) . '" alt="' . e($name) . '">'; }
    return '<div class="' . $cls . ' ph">' . e(mb_strtoupper(mb_substr($name, 0, 1))) . '</div>';
}
function industries(): array { static $i = null; if ($i === null) { $i = rows('SELECT id,name FROM industries ORDER BY name'); } return $i; }
function company_prefs(): array { static $i = null; if ($i === null) { $i = rows('SELECT id,name FROM company_preferences ORDER BY id'); } return $i; }
const JOB_TYPES = ['Full time', 'Part time', 'Casual', 'Contract', 'Temporary', 'Internship', 'Volunteer', 'Other'];
const WORKPLACE_TYPES = ['On-site', 'Hybrid', 'Remote'];
const EMPLOYER_EMP_TYPES = ['Full time', 'Part time', 'Internship'];
const SEEKER_EMP_TYPES = ['Full time', 'Half time', 'Casual'];

/* ---------- file uploads ---------- */
function has_upload(?array $f): bool { return $f && !is_array($f['error']) && $f['error'] !== UPLOAD_ERR_NO_FILE; }
function save_upload(array $f, string $kind, int $max): array {
    if (is_array($f['error']) || $f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) { throw new RuntimeException('upload'); }
    if ($f['size'] <= 0 || $f['size'] > $max) { throw new RuntimeException('size'); }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    $map = $kind === 'image' ? ['image/jpeg' => 'jpg', 'image/png' => 'png'] : ['application/pdf' => 'pdf'];
    if (!isset($map[$mime])) { throw new RuntimeException('type'); }
    if ($kind === 'image' && !@getimagesize($f['tmp_name'])) { throw new RuntimeException('type'); }
    $name = bin2hex(random_bytes(16)) . '.' . $map[$mime];
    if (!move_uploaded_file($f['tmp_name'], UPLOAD_DIR . '/' . $name)) { throw new RuntimeException('move'); }
    return ['name' => $name, 'size' => (int)$f['size'], 'orig' => mb_substr(basename((string)$f['name']), 0, 200)];
}
function remove_file(?string $n): void { if ($n && preg_match('/^[a-f0-9]{32}\.(jpg|png|pdf)$/', $n) && is_file(UPLOAD_DIR . '/' . $n)) { @unlink(UPLOAD_DIR . '/' . $n); } }

/* ---------- matching / interviews ---------- */
function ensure_interest(int $sid, int $eid, int $jid): void {
    q('INSERT INTO interests(seeker_id,employer_id,job_id) VALUES(?,?,?) ON DUPLICATE KEY UPDATE id=id', [$sid, $eid, $jid]);
}
/** Creates the interview (video link) when both sides are interested. Returns true when newly created. */
function try_match(int $sid, int $jid): bool {
    $r = row('SELECT i.*, j.title, ep.company_name, ep.user_id AS e_uid, sp.user_id AS s_uid, sp.name AS s_name
              FROM interests i JOIN jobs j ON j.id=i.job_id JOIN employer_profiles ep ON ep.id=i.employer_id JOIN seeker_profiles sp ON sp.id=i.seeker_id
              WHERE i.seeker_id=? AND i.job_id=?', [$sid, $jid]);
    if (!$r || !$r['seeker_interested'] || !$r['employer_interested'] || $r['video_link']) { return false; }
    $link = 'https://meet.jit.si/HireSwipe-' . bin2hex(random_bytes(6));
    q('UPDATE interests SET video_link=? WHERE id=?', [$link, $r['id']]);
    notify((int)$r['s_uid'], 'seeker', 'match', "It's a match!", "You and {$r['company_name']} are interested in each other for {$r['title']}.");
    notify((int)$r['s_uid'], 'seeker', 'interview', 'Interview scheduled', "Your interview for {$r['title']} at {$r['company_name']} is ready. Open the Interview tab to join.");
    notify((int)$r['e_uid'], 'employer', 'match', "It's a match!", "You and {$r['s_name']} are interested in each other for {$r['title']}.");
    notify((int)$r['e_uid'], 'employer', 'interview', 'Interview scheduled', "Interview with {$r['s_name']} for {$r['title']} is ready. Open the Interview tab to join.");
    return true;
}
