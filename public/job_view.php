<?php
// D7: full job details
require __DIR__ . '/../includes/bootstrap.php'; require __DIR__ . '/../includes/layout.php';
$u = require_login(); require_role(); $uid = (int)$u['id'];
$j = row('SELECT j.*, ep.company_name, ep.logo, ep.user_id AS e_uid FROM jobs j JOIN employer_profiles ep ON ep.id=j.employer_id WHERE j.id=? AND j.is_deleted=0', [(int)($_GET['id'] ?? 0)]);
if (!$j) { flash('error', msg('no_data')); redirect('home.php'); }
layout_start($j['title'], ['narrow' => 1]);
?>
<div class="card-box"><div class="row"><?= avatar($j['logo'], $j['company_name'], 'logo') ?><div><h1><?= e($j['title']) ?></h1><div class="muted"><?= e($j['company_name']) ?></div></div></div>
<div class="facts"><span class="pill"><?= e($j['employment_type']) ?></span><span class="pill"><?= e($j['job_type']) ?></span><span class="pill"><?= e($j['workplace_type']) ?></span><span class="pill"><?= (int)$j['experience_required'] ?> yr exp</span><span class="pill"><?= e(money($j['salary'])) ?></span></div>
<p><strong>Address:</strong> <?= e($j['address']) ?></p><p><?= nl2br(e($j['description'] ?? '')) ?></p>
<?php if ((int)$j['e_uid'] !== $uid && active_role() === 'seeker'): ?>
<form method="post" action="<?= e(url('action.php')) ?>"><?= csrf_field() . back_field('apply.php?tab=applied') ?><input type="hidden" name="action" value="apply"><input type="hidden" name="job_id" value="<?= (int)$j['id'] ?>"><button class="btn block">Apply</button></form>
<?php endif; ?>
<p style="margin-top:12px"><a class="btn ghost" href="javascript:history.back()">Back</a></p></div>
<?php layout_end();
