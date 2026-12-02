<?php
// K3: Edit Basic Details - every field filled during setup (+ optional extras) can be changed.
require __DIR__ . '/../includes/bootstrap.php'; require __DIR__ . '/../includes/layout.php'; require __DIR__ . '/../includes/forms.php';
$u = require_login(); $role = require_role(); $uid = (int)$u['id'];
if ($role === 'employer') { $data = load_employer_data($uid); $sections = array_filter(employer_steps(), fn($s) => $s['edit']) + employer_extras(); }
else { $data = load_seeker_data($uid); $sections = array_filter(seeker_steps(), fn($s) => $s['edit']) + seeker_extras(); }
$errors = []; $view = $data;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $work = $data;
    foreach ($sections as $s) { $errors += $s['validate']($_POST, $_FILES, $work); }
    if (!$errors) {
        if ($role === 'employer') { save_employer($uid, $work); } else { save_seeker($uid, $work); }
        flash('success', msg('profile_updated')); redirect('profile.php');
    }
    $view = array_merge($data, $_POST);
}
layout_start('Edit Basic Details', ['narrow' => 1, 'map' => 1]);
echo '<h1>Edit Basic Details</h1><form method="post" enctype="multipart/form-data" novalidate>' . csrf_field();
foreach ($sections as $s) { echo '<div class="card-box">' . $s['render']($view, $errors) . '</div>'; }
echo '<button class="btn block">Save changes</button> <p style="text-align:center"><a href="' . e(url('profile.php')) . '">Cancel</a></p></form>';
layout_end();
