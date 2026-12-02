<?php
require __DIR__ . '/../includes/bootstrap.php'; require __DIR__ . '/../includes/layout.php';
$u = require_login(); $role = require_role(); $uid = (int)$u['id'];
$items = rows('SELECT * FROM notifications WHERE user_id=? AND role=? ORDER BY id DESC LIMIT 100', [$uid, $role]);
q('UPDATE notifications SET is_read=1 WHERE user_id=? AND role=?', [$uid, $role]);
layout_start('Notifications');
$icons = ['match' => '&#10084;&#65039;', 'invitation' => '&#9993;&#65039;', 'applicant' => '&#128100;', 'interview' => '&#127909;'];
echo '<h1>Notifications</h1><p><a href="' . e(url('notification_center.php')) . '">Notification settings</a></p>';
if (!$items) { echo empty_state(); }
foreach ($items as $n) {
    echo '<div class="list-row"><div class="avatar ph" style="background:#ffedd5">' . ($icons[$n['type']] ?? '&#128276;') . '</div><div class="grow"><strong>' . e($n['title']) . '</strong><br><small>' . e($n['message']) . '</small></div><small class="muted">' . e(time_ago($n['created_at'])) . '</small></div>';
}
layout_end();
