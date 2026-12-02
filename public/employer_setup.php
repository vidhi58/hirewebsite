<?php
require __DIR__ . '/../includes/bootstrap.php'; require __DIR__ . '/../includes/layout.php'; require __DIR__ . '/../includes/forms.php';
$u = require_login();
if (employer_profile((int)$u['id'])) { redirect('home.php'); }
wizard_run('employer', employer_steps(), function (array $d) use ($u) {
    save_employer((int)$u['id'], $d); $_SESSION['role'] = 'employer'; flash('success', 'Your employer profile is ready!'); redirect('home.php');
}, 'employer_setup.php', 'Employer setup');
