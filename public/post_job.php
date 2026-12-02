<?php
// G1-G6: post a new job, or edit one (?id=).
require __DIR__ . '/../includes/bootstrap.php'; require __DIR__ . '/../includes/layout.php'; require __DIR__ . '/../includes/forms.php';
$u = require_login(); require_role('employer'); $uid = (int)$u['id']; $ep = employer_profile($uid);
$id = (int)($_GET['id'] ?? 0); $job = null;
if ($id) { $job = row('SELECT * FROM jobs WHERE id=? AND employer_id=? AND is_deleted=0', [$id, $ep['id']]); if (!$job) { flash('error', msg('no_data')); redirect('search.php?tab=job'); } }
$d = $job ?: []; $er = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $d = [];
    vtext($_POST, 'title', 'job title', $er, $d);
    vchoice($_POST, 'employment_type', 'employment type', EMPLOYER_EMP_TYPES, $er, $d);
    vint($_POST, 'experience_required', 'experience', $er, $d, 0, 60);
    vint($_POST, 'salary', 'salary', $er, $d);
    vlocation($_POST, $er, $d);
    vchoice($_POST, 'job_type', 'job type', JOB_TYPES, $er, $d);
    vchoice($_POST, 'workplace_type', 'workplace type', WORKPLACE_TYPES, $er, $d);
    vlong($_POST, 'description', 'description', $er, $d, true);
    if (!$er) {
        $v = [$d['title'], $d['description'] ?: null, $ep['position'], $d['employment_type'], $d['job_type'], $d['workplace_type'], $d['experience_required'], $d['salary'], $d['address'], $d['latitude'], $d['longitude']];
        if ($job) { q('UPDATE jobs SET title=?,description=?,position=?,employment_type=?,job_type=?,workplace_type=?,experience_required=?,salary=?,address=?,latitude=?,longitude=? WHERE id=? AND employer_id=?', array_merge($v, [$id, $ep['id']])); flash('success', msg('job_updated')); redirect('search.php?tab=job'); }
        q('INSERT INTO jobs(title,description,position,employment_type,job_type,workplace_type,experience_required,salary,address,latitude,longitude,employer_id) VALUES(?,?,?,?,?,?,?,?,?,?,?,?)', array_merge($v, [$ep['id']]));
        flash('success', msg('job_created')); redirect('post_job.php');
    }
}
layout_start($job ? 'Edit Job Details' : 'Post Job', ['map' => 1, 'narrow' => 1]);
?>
<div class="card-box"><h1><?= $job ? 'Edit Job Details' : 'Post a Job' ?></h1>
<form method="post" novalidate><?= csrf_field() ?>
<label class="lbl">Company</label><input class="inp" type="text" value="<?= e($ep['company_name']) ?>" readonly disabled>
<label class="lbl">Job title</label><input class="inp" type="text" name="title" maxlength="255" value="<?= e($d['title'] ?? '') ?>"><?= err($er, 'title') ?>
<?= fld_select('employment_type', 'Employment type', EMPLOYER_EMP_TYPES, $d, $er, true) ?>
<h2 class="q">Experience required (years)</h2><input class="inp" type="text" inputmode="numeric" maxlength="2" name="experience_required" value="<?= e($d['experience_required'] ?? '') ?>"><?= err($er, 'experience_required') ?>
<h2 class="q">Expected salary</h2><input class="inp money" type="text" inputmode="numeric" name="salary" value="<?= e($d['salary'] ?? '') ?>"><?= err($er, 'salary') ?>
<?= fld_location('Job location', $d, $er) ?>
<?= fld_select('job_type', 'Job type', JOB_TYPES, $d, $er, true) ?>
<?= fld_select('workplace_type', 'Workplace type', WORKPLACE_TYPES, $d, $er, true) ?>
<?= fld_area('description', 'Description', $d, $er) ?>
<button class="btn block" style="margin-top:16px"><?= $job ? 'Update Job' : 'Post Job' ?></button></form></div>
<?php layout_end();
