<?php
// Serves uploaded files from storage (outside the code folder) with permission checks.
require __DIR__ . '/../includes/bootstrap.php';
$u = require_login(); $uid = (int)$u['id'];
$f = (string)($_GET['f'] ?? '');
if (!preg_match('/^[a-f0-9]{32}\.(jpg|png|pdf)$/', $f) || !is_file(UPLOAD_DIR . '/' . $f)) { http_response_code(404); exit('Not found'); }
$ext = substr($f, -3);
if ($ext === 'pdf') {   // CVs and tickets: owner, or any employer (to review candidates)
    $owner = (int)val('SELECT sp.user_id FROM seeker_profiles sp WHERE sp.cv_file=? UNION SELECT sp.user_id FROM seeker_tickets t JOIN seeker_profiles sp ON sp.id=t.seeker_id WHERE t.pdf_file=? LIMIT 1', [$f, $f]);
    if (!$owner || ($owner !== $uid && !employer_profile($uid))) { http_response_code(403); exit('Forbidden'); }
    $name = val('SELECT cv_name FROM seeker_profiles WHERE cv_file=?', [$f]) ?: 'ticket.pdf';
    header('Content-Type: application/pdf');
    header('Content-Disposition: ' . (isset($_GET['dl']) ? 'attachment' : 'inline') . '; filename="' . preg_replace('/[^A-Za-z0-9._ -]/', '_', $name) . '"');
} else { header('Content-Type: ' . ($ext === 'png' ? 'image/png' : 'image/jpeg')); header('Cache-Control: private, max-age=86400'); }
header('Content-Length: ' . filesize(UPLOAD_DIR . '/' . $f));
readfile(UPLOAD_DIR . '/' . $f);
