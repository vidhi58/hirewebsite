<?php
require __DIR__ . '/../includes/bootstrap.php'; require __DIR__ . '/../includes/layout.php'; require __DIR__ . '/../includes/forms.php';
$u = require_login();
if (seeker_profile((int)$u['id'])) { redirect('home.php'); }
wizard_run('seeker', seeker_steps(), function (array $d) use ($u) {
    save_seeker((int)$u['id'], $d); $_SESSION['role'] = 'seeker'; flash('success', 'Your profile is ready!'); redirect('home.php');
}, 'seeker_setup.php', 'Job seeker setup');
