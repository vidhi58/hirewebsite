<?php
require __DIR__ . '/../includes/bootstrap.php'; require __DIR__ . '/../includes/layout.php';
$u = require_login();
if (active_role()) { redirect('home.php'); }
layout_start('Choose role', ['app' => false, 'narrow' => 1]);
?>
<div class="card-box" style="text-align:center"><h1>How will you use HireSwipe?</h1>
<a class="btn role-btn" href="<?= e(url('employer_setup.php?restart=1')) ?>">Looking for an Employee</a>
<a class="btn ghost role-btn" href="<?= e(url('seeker_setup.php?restart=1')) ?>">Looking for Work</a>
<form method="post" action="<?= e(url('signout.php')) ?>"><?= csrf_field() ?><button class="btn ghost small">Sign out</button></form></div>
<?php layout_end();
