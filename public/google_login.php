<?php
// A7: Sign in with Google. Verifies the ID token with Google, creates the account on first use.
require __DIR__ . '/../includes/bootstrap.php';
post_only();
$gid = cfg('google_client_id');
if (!$gid) { json_out(['ok' => false, 'message' => msg('error')], 400); }
$tok = (string)($_POST['credential'] ?? '');
$ctx = stream_context_create(['http' => ['timeout' => 8]]);
$raw = @file_get_contents('https://oauth2.googleapis.com/tokeninfo?id_token=' . rawurlencode($tok), false, $ctx);
$p = $raw ? json_decode($raw, true) : null;
if (!$p || ($p['aud'] ?? '') !== $gid || ($p['email_verified'] ?? '') !== 'true' || empty($p['email'])) { json_out(['ok' => false, 'message' => msg('error')], 401); }
$email = strtolower($p['email']);
$u = row('SELECT id FROM users WHERE email=?', [$email]);
if (!$u) {
    q("INSERT INTO users(email,password_hash,first_name,last_name,signin_method,phone_verified) VALUES(?,?,?,?,'google',0)",
        [$email, password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT), mb_substr($p['given_name'] ?? '', 0, 100), mb_substr($p['family_name'] ?? '', 0, 100)]);
    $uid = (int)db()->lastInsertId();
    q("INSERT INTO subscriptions(user_id,plan,start_date,end_date) VALUES(?,'trial',CURDATE(),DATE_ADD(CURDATE(),INTERVAL 14 DAY))", [$uid]);
} else { $uid = (int)$u['id']; }
login_user($uid);
json_out(['ok' => true, 'redirect' => url(after_login_target())]);
