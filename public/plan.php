<?php
// L1-L3: plans (no real payment in Phase 1).
require __DIR__ . '/../includes/bootstrap.php'; require __DIR__ . '/../includes/layout.php';
$u = require_login(); $uid = (int)$u['id']; $plans = cfg('plans');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $k = (string)($_POST['plan'] ?? '');
    if (isset($plans[$k])) {
        q('INSERT INTO subscriptions(user_id,plan,start_date,end_date) VALUES(?,?,CURDATE(),DATE_ADD(CURDATE(),INTERVAL ? DAY))', [$uid, $k, (int)$plans[$k]['days']]);
        flash('success', msg('plan_chosen'));
    } else { flash('error', msg('error')); }
    redirect('plan.php');
}
$sub = subscription($uid);
layout_start('Update Plan');
echo '<h1>Update Plan</h1>';
if ($sub) { echo '<p class="muted">Current plan: <strong>' . e(ucfirst($sub['plan'])) . '</strong> &middot; ' . e($sub['start_date']) . ' to ' . e($sub['end_date']) . ($sub['end_date'] < date('Y-m-d') ? ' (expired)' : '') . '</p>'; }
echo '<div class="plans">';
foreach ($plans as $k => $p) {
    echo '<form method="post" class="panel plan">' . csrf_field() . '<input type="hidden" name="plan" value="' . e($k) . '"><h2>' . e($p['label']) . '</h2><p class="muted">' . e($p['price']) . '</p><p class="hint">' . (int)$p['days'] . ' days</p><button class="btn block">Get Started</button></form>';
}
echo '</div>';
layout_end();
