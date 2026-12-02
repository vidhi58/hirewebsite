<?php
// F5: candidate full profile + CV download (employers only)
require __DIR__ . '/../includes/bootstrap.php'; require __DIR__ . '/../includes/layout.php';
$u = require_login(); require_role('employer');
$s = row('SELECT * FROM seeker_profiles WHERE id=? AND is_deleted=0', [(int)($_GET['id'] ?? 0)]);
if (!$s) { flash('error', msg('user_not_found')); redirect('home.php'); }
$inds = rows('SELECT i.name FROM seeker_industries si JOIN industries i ON i.id=si.industry_id WHERE si.seeker_id=?', [$s['id']]);
$tix = rows('SELECT name,pdf_file FROM seeker_tickets WHERE seeker_id=?', [$s['id']]);
$prefs = rows('SELECT c.name FROM seeker_preferences sp JOIN company_preferences c ON c.id=sp.pref_id WHERE sp.seeker_id=?', [$s['id']]);
layout_start($s['name'], ['narrow' => 1]);
?>
<div class="card-box"><div class="row"><?= avatar($s['picture'], $s['name'], 'avatar big') ?><div><h1><?= e($s['name']) ?>, <?= (int)$s['age'] ?></h1><div class="muted"><?= e($s['address']) ?></div></div></div>
<div class="facts"><span class="pill"><?= e($s['employment_type']) ?></span><span class="pill"><?= (int)$s['experience'] ?> yr exp</span><span class="pill">Expects <?= e(money($s['expected_salary'])) ?></span><?php if ($s['work_type']): ?><span class="pill"><?= e($s['work_type']) ?></span><?php endif; ?></div>
<p><strong>Nationality:</strong> <?= e($s['nationality']) ?><br><strong>Qualification:</strong> <?= e($s['qualification']) ?></p>
<p><strong>Industries:</strong> <?= e(implode(', ', array_column($inds, 'name'))) ?></p>
<p><strong>Tickets:</strong> <?php foreach ($tix as $t): ?><span class="pill"><?= e($t['name']) ?><?php if ($t['pdf_file']): ?> <a href="<?= e(file_url($t['pdf_file'])) ?>" target="_blank" rel="noopener">PDF</a><?php endif; ?></span><?php endforeach; ?></p>
<?php if ($s['about']): ?><p><?= nl2br(e($s['about'])) ?></p><?php endif; ?>
<?php if ($prefs): ?><p><strong>Looks for:</strong> <?= e(implode(', ', array_column($prefs, 'name'))) ?></p><?php endif; ?>
<?php if ($s['cv_file']): ?><a class="btn block" href="<?= e(file_url($s['cv_file']) . '&dl=1') ?>">Download CV (<?= e($s['cv_name']) ?>)</a><?php endif; ?>
<p style="margin-top:12px"><a class="btn ghost" href="javascript:history.back()">Back</a></p></div>
<?php layout_end();
