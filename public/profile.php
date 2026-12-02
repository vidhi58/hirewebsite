<?php
require __DIR__ . '/../includes/bootstrap.php'; require __DIR__ . '/../includes/layout.php';
$u = require_login(); $role = require_role(); $uid = (int)$u['id'];
$p = $role === 'employer' ? employer_profile($uid) : seeker_profile($uid);
$name = $role === 'employer' ? $p['company_name'] : $p['name']; $pic = $role === 'employer' ? $p['logo'] : $p['picture'];
$other = $role === 'employer' ? 'job seeker' : 'employer'; $sub = subscription($uid);
layout_start('Profile', ['narrow' => 1]);
?>
<div class="card-box" style="text-align:center">
<?= avatar($pic, $name, 'avatar big') ?><h1><?= e($name) ?></h1><p class="muted"><?= $role === 'employer' ? 'Employer' : 'Job seeker' ?> &middot; <?= e($u['email']) ?></p>
<?php if ($sub): ?><p class="hint">Plan: <?= e(ucfirst($sub['plan'])) ?> (until <?= e($sub['end_date']) ?>)</p><?php endif; ?>
<form method="post" action="<?= e(url('action.php')) ?>" enctype="multipart/form-data"><?= csrf_field() . back_field('profile.php') ?><input type="hidden" name="action" value="upload_picture">
<input class="img-crop" type="file" name="picture" accept="image/png,image/jpeg"> <button class="btn small"><?= $role === 'employer' ? 'Update logo' : 'Update picture' ?></button><p class="hint file-meta"></p></form>
<?php if ($role === 'seeker'): ?>
<form method="post" action="<?= e(url('action.php')) ?>" enctype="multipart/form-data" style="margin-top:10px"><?= csrf_field() . back_field('profile.php') ?><input type="hidden" name="action" value="upload_cv">
<input class="file-info" type="file" name="cv" accept="application/pdf"> <button class="btn small">Update CV</button>
<p class="hint file-meta"><?= $p['cv_name'] ? 'Current CV: ' . e($p['cv_name']) . ' (' . ($p['cv_size'] >= 1048576 ? number_format($p['cv_size'] / 1048576, 2) . ' MB' : max(1, round($p['cv_size'] / 1024)) . ' KB') . ')' : '' ?></p></form>
<?php endif; ?></div>
<div class="menu">
<a href="<?= e(url('edit_profile.php')) ?>">Edit profile <span>&rsaquo;</span></a>
<a href="<?= e(url('notification_center.php')) ?>">Push notification <span>&rsaquo;</span></a>
<a href="<?= e(url('plan.php')) ?>">Update plan <span>&rsaquo;</span></a>
<form method="post" action="<?= e(url('switch_user.php')) ?>"><?= csrf_field() ?><button>Switch user (to <?= e($other) ?>) <span>&rsaquo;</span></button></form>
<form method="post" action="<?= e(url('signout.php')) ?>"><?= csrf_field() ?><button>Sign out <span>&rsaquo;</span></button></form>
</div>
<?php layout_end();
