<?php
// K5: switch between employer and job seeker.
require __DIR__ . '/../includes/bootstrap.php';
post_only(); $u = require_login(); $uid = (int)$u['id'];
$cur = active_role(); $target = $cur === 'employer' ? 'seeker' : 'employer';
if ($target === 'employer' ? employer_profile($uid) : seeker_profile($uid)) {
    $_SESSION['role'] = $target; flash('success', 'Switched to ' . ($target === 'employer' ? 'employer' : 'job seeker') . '.'); redirect('home.php');
}
flash('error', msg($target === 'employer' ? 'create_employer' : 'create_employee'));
redirect($target === 'employer' ? 'employer_setup.php?restart=1' : 'seeker_setup.php?restart=1');
