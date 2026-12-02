<?php
require __DIR__ . '/../includes/bootstrap.php'; require __DIR__ . '/../includes/layout.php';
$u = require_login(); $role = require_role(); $uid = (int)$u['id'];
layout_start('Home');
if ($role === 'seeker') {
    $sp = seeker_profile($uid);
    $jobs = rows("SELECT j.*, ep.company_name, ep.logo FROM jobs j JOIN employer_profiles ep ON ep.id=j.employer_id
        WHERE j.is_deleted=0 AND ep.user_id<>?
        AND NOT EXISTS(SELECT 1 FROM rejections r WHERE r.kind='job' AND r.seeker_id=? AND r.job_id=j.id)
        AND NOT EXISTS(SELECT 1 FROM interests x WHERE x.seeker_id=? AND x.job_id=j.id AND (x.applied=1 OR x.seeker_interested=1))
        ORDER BY j.id DESC LIMIT 40", [$uid, $sp['id'], $sp['id']]);
    echo '<div class="stack" data-action="swipe_job">';
    foreach ($jobs as $j) {
        echo '<div class="swipe-card" data-id="' . (int)$j['id'] . '">' . avatar($j['logo'], $j['company_name'], 'logo')
            . '<h2>' . e($j['title']) . '</h2><div class="muted">' . e($j['company_name']) . '</div><div class="facts">'
            . '<span class="pill">' . e($j['employment_type']) . '</span><span class="pill">' . (int)$j['experience_required'] . ' yr exp</span><span class="pill">' . e(money($j['salary'])) . '</span></div>'
            . '<a class="btn ghost small" href="' . e(url('job_view.php?id=' . (int)$j['id'])) . '">Details</a></div>';
    }
    echo '</div><div id="swipe-empty" hidden>' . empty_state() . '</div>';
} else {
    $ep = employer_profile($uid);
    $c = rows("SELECT sp.*, (SELECT GROUP_CONCAT(i.name SEPARATOR ', ') FROM seeker_industries si JOIN industries i ON i.id=si.industry_id WHERE si.seeker_id=sp.id) AS inds
        FROM seeker_profiles sp WHERE sp.user_id<>? AND sp.is_deleted=0
        AND NOT EXISTS(SELECT 1 FROM rejections r WHERE r.kind='candidate' AND r.employer_id=? AND r.seeker_id=sp.id)
        AND NOT EXISTS(SELECT 1 FROM employer_interests ei WHERE ei.employer_id=? AND ei.seeker_id=sp.id)
        ORDER BY sp.id DESC LIMIT 40", [$uid, $ep['id'], $ep['id']]);
    echo '<div class="stack" data-action="swipe_candidate">';
    foreach ($c as $s) {
        echo '<div class="swipe-card" data-id="' . (int)$s['id'] . '">' . avatar($s['picture'], $s['name'], 'avatar')
            . '<h2>' . e($s['name']) . ', ' . (int)$s['age'] . '</h2><div class="muted">' . e($s['inds'] ?? '') . '</div><div class="facts">'
            . '<span class="pill">' . e($s['employment_type']) . '</span><span class="pill">' . (int)$s['experience'] . ' yr exp</span><span class="pill">Expects ' . e(money($s['expected_salary'])) . '</span></div>'
            . '<a class="btn ghost small" href="' . e(url('candidate_view.php?id=' . (int)$s['id'])) . '">Full profile</a></div>';
    }
    echo '</div><div id="swipe-empty" hidden>' . empty_state() . '</div>';
}
?>
<div class="swipe-actions"><button class="round no" data-swipe="left" aria-label="Reject" title="Reject">&#10006;</button><button class="round yes" data-swipe="right" aria-label="Accept" title="Accept">&#10004;</button></div>
<p class="hint" style="text-align:center">Use the Reject / Accept buttons, or drag the card left or right.</p>
<?php layout_end();
