<?php
// Central POST handler for swipes, applying, invitations, deleting jobs, uploads and settings.
require __DIR__ . '/../includes/bootstrap.php'; require __DIR__ . '/../includes/forms.php';
post_only();
$u = require_login(); $uid = (int)$u['id']; $act = (string)($_POST['action'] ?? '');
function back_ok(string $m) { flash('success', $m); redirect(safe_back()); }
function back_err(string $m) { flash('error', $m); redirect(safe_back()); }
function fail(string $m = '') { json_out(['ok' => false, 'message' => $m ?: msg('error')], 400); }

switch ($act) {
    case 'swipe_job': {   // D2 / D3
        $sp = seeker_profile($uid); if (!$sp) { fail(msg('user_not_found')); }
        $job = row('SELECT j.id, j.employer_id FROM jobs j JOIN employer_profiles ep ON ep.id=j.employer_id WHERE j.id=? AND j.is_deleted=0 AND ep.user_id<>?', [(int)($_POST['id'] ?? 0), $uid]);
        if (!$job) { fail(msg('no_data')); }
        if (($_POST['dir'] ?? '') === 'left') {
            q("INSERT IGNORE INTO rejections(kind,seeker_id,job_id,employer_id) VALUES('job',?,?,0)", [$sp['id'], $job['id']]);
            json_out(['ok' => true]);
        }
        ensure_interest((int)$sp['id'], (int)$job['employer_id'], (int)$job['id']);
        $emp = val('SELECT COUNT(*) FROM employer_interests WHERE employer_id=? AND seeker_id=?', [$job['employer_id'], $sp['id']]) ? 1 : 0;
        q('UPDATE interests SET seeker_interested=1, employer_interested=GREATEST(employer_interested,?) WHERE seeker_id=? AND job_id=?', [$emp, $sp['id'], $job['id']]);
        $m = try_match((int)$sp['id'], (int)$job['id']);
        json_out(['ok' => true, 'matched' => $m, 'message' => msg('match')]);
    }
    case 'swipe_candidate': {   // F2
        $ep = employer_profile($uid); if (!$ep) { fail(msg('user_not_found')); }
        $sid = (int)($_POST['id'] ?? 0);
        $s = row('SELECT id FROM seeker_profiles WHERE id=? AND user_id<>? AND is_deleted=0', [$sid, $uid]); if (!$s) { fail(msg('user_not_found')); }
        if (($_POST['dir'] ?? '') === 'left') {
            q("INSERT IGNORE INTO rejections(kind,seeker_id,job_id,employer_id) VALUES('candidate',?,0,?)", [$sid, $ep['id']]);
            json_out(['ok' => true]);
        }
        q('INSERT IGNORE INTO employer_interests(employer_id,seeker_id) VALUES(?,?)', [$ep['id'], $sid]);
        q('UPDATE interests SET employer_interested=1 WHERE employer_id=? AND seeker_id=? AND seeker_interested=1', [$ep['id'], $sid]);
        $matched = false;
        foreach (rows('SELECT job_id FROM interests WHERE employer_id=? AND seeker_id=? AND seeker_interested=1 AND employer_interested=1 AND video_link IS NULL', [$ep['id'], $sid]) as $r) { $matched = try_match($sid, (int)$r['job_id']) || $matched; }
        json_out(['ok' => true, 'matched' => $matched, 'message' => msg('match')]);
    }
    case 'apply': {   // E4
        $sp = seeker_profile($uid); if (!$sp) { back_err(msg('user_not_found')); }
        $job = row('SELECT j.id,j.employer_id,j.title FROM jobs j JOIN employer_profiles ep ON ep.id=j.employer_id WHERE j.id=? AND j.is_deleted=0 AND ep.user_id<>?', [(int)($_POST['job_id'] ?? 0), $uid]);
        if (!$job) { back_err(msg('no_data')); }
        ensure_interest((int)$sp['id'], (int)$job['employer_id'], (int)$job['id']);
        if (val('SELECT applied FROM interests WHERE seeker_id=? AND job_id=?', [$sp['id'], $job['id']])) { back_err(msg('applied_dup')); }
        $emp = val('SELECT COUNT(*) FROM employer_interests WHERE employer_id=? AND seeker_id=?', [$job['employer_id'], $sp['id']]) ? 1 : 0;
        q('UPDATE interests SET applied=1, seeker_interested=1, employer_interested=GREATEST(employer_interested,?) WHERE seeker_id=? AND job_id=?', [$emp, $sp['id'], $job['id']]);
        $eu = (int)val('SELECT user_id FROM employer_profiles WHERE id=?', [$job['employer_id']]);
        notify($eu, 'employer', 'applicant', 'New applicant', $sp['name'] . ' applied to ' . $job['title'] . '.');
        $m = try_match((int)$sp['id'], (int)$job['id']);
        back_ok($m ? msg('match') : msg('applied'));
    }
    case 'invite': {   // H3 / H7
        $ep = employer_profile($uid); if (!$ep) { back_err(msg('user_not_found')); }
        $sid = (int)($_POST['seeker_id'] ?? 0); $jid = (int)($_POST['job_id'] ?? 0);
        $s = row('SELECT id,user_id,name FROM seeker_profiles WHERE id=? AND user_id<>?', [$sid, $uid]); if (!$s) { back_err(msg('user_not_found')); }
        $job = row('SELECT id,title FROM jobs WHERE id=? AND employer_id=? AND is_deleted=0', [$jid, $ep['id']]);
        if (!$job) { back_err(msg('invite_nojob')); }
        if (val('SELECT COUNT(*) FROM invitations WHERE employer_id=? AND seeker_id=? AND job_id=?', [$ep['id'], $sid, $jid])) { back_err(msg('invite_dup')); }
        q('INSERT INTO invitations(employer_id,seeker_id,job_id) VALUES(?,?,?)', [$ep['id'], $sid, $jid]);
        notify((int)$s['user_id'], 'seeker', 'invitation', 'New invitation', $ep['company_name'] . ' invited you to ' . $job['title'] . '.');
        back_ok(msg('invite_ok'));
    }
    case 'respond_invite': {   // E2
        $sp = seeker_profile($uid); if (!$sp) { back_err(msg('user_not_found')); }
        $inv = row("SELECT i.*, j.is_deleted, j.title FROM invitations i JOIN jobs j ON j.id=i.job_id WHERE i.id=? AND i.seeker_id=? AND i.status='pending'", [(int)($_POST['id'] ?? 0), $sp['id']]);
        if (!$inv) { back_err(msg('no_data')); }
        if (($_POST['decision'] ?? '') === 'accept' && !$inv['is_deleted']) {
            q("UPDATE invitations SET status='accepted' WHERE id=?", [$inv['id']]);
            ensure_interest((int)$sp['id'], (int)$inv['employer_id'], (int)$inv['job_id']);
            q('UPDATE interests SET seeker_interested=1, employer_interested=1 WHERE seeker_id=? AND job_id=?', [$sp['id'], $inv['job_id']]);
            try_match((int)$sp['id'], (int)$inv['job_id']);
            back_ok(msg('accepted'));
        }
        q("UPDATE invitations SET status='declined' WHERE id=?", [$inv['id']]);
        back_ok(msg('declined'));
    }
    case 'employer_interest': {   // H6
        $ep = employer_profile($uid); if (!$ep) { back_err(msg('user_not_found')); }
        $i = row('SELECT seeker_id, job_id FROM interests WHERE id=? AND employer_id=? AND applied=1', [(int)($_POST['id'] ?? 0), $ep['id']]);
        if (!$i) { back_err(msg('no_data')); }
        q('UPDATE interests SET employer_interested=1 WHERE seeker_id=? AND job_id=?', [$i['seeker_id'], $i['job_id']]);
        back_ok(try_match((int)$i['seeker_id'], (int)$i['job_id']) ? msg('match') : msg('interest_ok'));
    }
    case 'delete_job': {   // G7 soft delete
        $ep = employer_profile($uid); if (!$ep) { back_err(msg('user_not_found')); }
        q('UPDATE jobs SET is_deleted=1 WHERE id=? AND employer_id=?', [(int)($_POST['id'] ?? 0), $ep['id']]);
        back_ok(msg('job_deleted'));
    }
    case 'upload_picture': {   // K2
        $role = active_role(); $prof = $role === 'employer' ? employer_profile($uid) : seeker_profile($uid);
        if (!$prof || !has_upload($_FILES['picture'] ?? null)) { back_err($role === 'employer' ? msg('upload_logo') : msg('upload_picture')); }
        try { $f = save_upload($_FILES['picture'], 'image', 1048576); } catch (RuntimeException $x) { back_err(msg('upload_bad')); }
        if ($role === 'employer') { remove_file($prof['logo']); q('UPDATE employer_profiles SET logo=? WHERE id=?', [$f['name'], $prof['id']]); }
        else { remove_file($prof['picture']); q('UPDATE seeker_profiles SET picture=? WHERE id=?', [$f['name'], $prof['id']]); }
        back_ok(msg('pic_updated'));
    }
    case 'upload_cv': {   // K4
        $sp = seeker_profile($uid); if (!$sp) { back_err(msg('user_not_found')); }
        if (!has_upload($_FILES['cv'] ?? null)) { back_err(msg('upload_cv')); }
        try { $f = save_upload($_FILES['cv'], 'pdf', 5242880); } catch (RuntimeException $x) { back_err(msg('upload_bad')); }
        remove_file($sp['cv_file']);
        q('UPDATE seeker_profiles SET cv_file=?, cv_name=?, cv_size=? WHERE id=?', [$f['name'], $f['orig'], $f['size'], $sp['id']]);
        back_ok(msg('cv_updated'));
    }
    case 'save_settings': {   // J2 / J4
        $s = user_settings($uid);
        foreach (array_keys(SETTING_DEFAULTS) as $k) { if (isset($_POST['present_' . $k])) { $s[$k] = isset($_POST[$k]) ? 1 : 0; } }
        q('UPDATE users SET settings=? WHERE id=?', [json_encode($s), $uid]);
        back_ok(msg('settings_saved'));
    }
    case 'read_all': {
        q('UPDATE notifications SET is_read=1 WHERE user_id=?', [$uid]);
        redirect('notifications.php');
    }
    default: if (is_ajax()) { fail(); } back_err(msg('error'));
}
