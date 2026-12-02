<?php
// J2 / J4: notification switches, remembered per user.
require __DIR__ . '/../includes/bootstrap.php'; require __DIR__ . '/../includes/layout.php';
$u = require_login(); $role = require_role(); $uid = (int)$u['id']; $s = user_settings($uid);
$groups = $role === 'seeker'
    ? ['relevant_jobs' => 'Relevant job notifications', 'match_found' => 'Match found', 'invitations' => 'Invitation notifications', 'meetings' => 'Meeting notifications', 'meeting_reminders' => 'Meeting reminders', 'pending_invites' => 'Pending invitation reminders']
    : ['applicant' => 'Someone applied to my job', 'match_found' => 'Match found', 'meetings' => 'Meeting notifications', 'meeting_reminders' => 'Meeting reminders', 'pending_applicants' => 'Pending applicants reminders'];
$groups += ['promo' => 'Promotional notifications', 'plan_renewal' => 'Plan renewal reminders'];
layout_start('Notification Center', ['narrow' => 1]);
echo '<h1>Notification Center</h1><form method="post" action="' . e(url('action.php')) . '" class="card-box">' . csrf_field() . back_field('notification_center.php') . '<input type="hidden" name="action" value="save_settings">';
echo '<div class="switch"><strong>All push notifications</strong><input type="hidden" name="present_push_all" value="1"><input type="checkbox" name="push_all" value="1"' . ($s['push_all'] ? ' checked' : '') . '></div>';
foreach ($groups as $k => $l) { echo '<div class="switch"><span>' . e($l) . '</span><input type="hidden" name="present_' . $k . '" value="1"><input type="checkbox" name="' . $k . '" value="1"' . ($s[$k] ? ' checked' : '') . '></div>'; }
echo '<button class="btn block" style="margin-top:14px">Save</button></form>';
layout_end();
