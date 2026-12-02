<?php
require __DIR__ . '/../includes/bootstrap.php'; require __DIR__ . '/../includes/layout.php';
$u = require_login(); $role = require_role(); $uid = (int)$u['id'];
if ($role === 'seeker') {
    $sp = seeker_profile($uid);
    $items = rows('SELECT i.video_link, j.title, ep.company_name AS who, ep.logo AS pic FROM interests i JOIN jobs j ON j.id=i.job_id JOIN employer_profiles ep ON ep.id=i.employer_id WHERE i.seeker_id=? AND i.video_link IS NOT NULL ORDER BY i.updated_at DESC', [$sp['id']]);
} else {
    $ep = employer_profile($uid);
    $items = rows('SELECT i.video_link, j.title, sp.name AS who, sp.picture AS pic FROM interests i JOIN jobs j ON j.id=i.job_id JOIN seeker_profiles sp ON sp.id=i.seeker_id WHERE i.employer_id=? AND i.video_link IS NOT NULL ORDER BY i.updated_at DESC', [$ep['id']]);
}
layout_start('Interview');
echo '<h1>Schedule</h1>';
if (!$items) { echo empty_state(); }
foreach ($items as $r) {
    echo '<div class="list-row">' . avatar($r['pic'], $r['who']) . '<div class="grow"><strong>' . e($r['who']) . '</strong><br><small>' . e($r['title']) . '</small></div>'
        . '<a class="btn small" target="_blank" rel="noopener noreferrer" href="' . e($r['video_link']) . '">Join</a></div>';
}
layout_end();
