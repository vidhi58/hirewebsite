<?php
require __DIR__ . '/../includes/bootstrap.php'; require __DIR__ . '/../includes/layout.php';
$u = require_login(); require_role('employer'); $uid = (int)$u['id'];
$ep = employer_profile($uid); $eid = (int)$ep['id'];
$tab = in_array($_GET['tab'] ?? '', ['people', 'job', 'invited', 'applied'], true) ? $_GET['tab'] : 'people';
$page = max(1, (int)($_GET['page'] ?? 1)); $off = ($page - 1) * PER_PAGE; $lim = PER_PAGE + 1; $self = 'search.php?tab=' . $tab;
$myJobs = rows('SELECT id,title FROM jobs WHERE employer_id=? AND is_deleted=0 ORDER BY id DESC', [$eid]);

function srow(array $r, string $tab, string $self, array $myJobs): string {
    if ($tab === 'people') {
        $h = '<div class="list-row">' . avatar($r['picture'], $r['name']) . '<div class="grow"><a href="' . e(url('candidate_view.php?id=' . (int)$r['id'])) . '"><strong>' . e($r['name']) . '</strong></a>, ' . (int)$r['age']
            . '<br><small>' . e($r['inds'] ?? '') . ' &middot; ' . (int)$r['experience'] . ' yr exp &middot; ' . e($r['address']) . '</small></div>';
        if ($myJobs) {
            $h .= '<form method="post" action="' . e(url('action.php')) . '">' . csrf_field() . back_field($self) . '<input type="hidden" name="action" value="invite"><input type="hidden" name="seeker_id" value="' . (int)$r['id'] . '"><select class="inp" name="job_id" style="width:auto">';
            foreach ($myJobs as $j) { $h .= '<option value="' . (int)$j['id'] . '">' . e($j['title']) . '</option>'; }
            $h .= '</select><button class="btn small">Invite</button></form>';
        } else { $h .= '<a class="btn small" href="' . e(url('post_job.php')) . '">Post a job to invite</a>'; }
        return $h . '</div>';
    }
    if ($tab === 'job') {
        return '<div class="list-row"><div class="grow"><strong>' . e($r['title']) . '</strong> <span class="pill">' . e($r['employment_type']) . '</span><br><small>' . e(money($r['salary'])) . ' &middot; ' . e($r['address']) . '</small></div>'
            . '<a class="btn ghost small" href="' . e(url('post_job.php?id=' . (int)$r['id'])) . '">Edit</a> <form method="post" action="' . e(url('action.php')) . '" data-confirm="' . e(msg('confirm_delete')) . '">'
            . csrf_field() . back_field($self) . '<input type="hidden" name="action" value="delete_job"><input type="hidden" name="id" value="' . (int)$r['id'] . '"><button class="btn small danger">Delete</button></form></div>';
    }
    if ($tab === 'invited') {
        return '<div class="list-row">' . avatar($r['picture'], $r['name']) . '<div class="grow"><strong>' . e($r['name']) . '</strong><br><small>' . e($r['title']) . '</small></div><span class="pill ' . e($r['status']) . '">' . e(ucfirst($r['status'])) . '</span></div>';
    }
    $act = $r['video_link'] ? '<span class="pill accepted">Interview scheduled</span>' : ($r['employer_interested'] ? '<span class="pill">Interested</span>'
        : '<form method="post" action="' . e(url('action.php')) . '">' . csrf_field() . back_field($self) . '<input type="hidden" name="action" value="employer_interest"><input type="hidden" name="id" value="' . (int)$r['id'] . '"><button class="btn small ok">Show interest</button></form>');
    return '<div class="list-row">' . avatar($r['picture'], $r['name']) . '<div class="grow"><a href="' . e(url('candidate_view.php?id=' . (int)$r['sid'])) . '"><strong>' . e($r['name']) . '</strong></a><br><small>Applied for ' . e($r['title']) . '</small></div>' . $act . '</div>';
}
$ind = (int)($_GET['industry'] ?? 0); $minexp = ($_GET['exp'] ?? '') !== '' ? (int)$_GET['exp'] : null; $loc = trim((string)($_GET['loc'] ?? '')); $qtxt = trim((string)($_GET['q'] ?? ''));
if ($tab === 'people') {
    $w = ''; $p = [$uid];
    if ($qtxt !== '') { $w .= ' AND sp.name LIKE ?'; $p[] = like($qtxt); }
    if ($ind) { $w .= ' AND EXISTS(SELECT 1 FROM seeker_industries si2 WHERE si2.seeker_id=sp.id AND si2.industry_id=?)'; $p[] = $ind; }
    if ($minexp !== null) { $w .= ' AND sp.experience>=?'; $p[] = $minexp; }
    if ($loc !== '') { $w .= ' AND sp.address LIKE ?'; $p[] = like($loc); }
    $items = rows("SELECT sp.*, (SELECT GROUP_CONCAT(i.name SEPARATOR ', ') FROM seeker_industries si JOIN industries i ON i.id=si.industry_id WHERE si.seeker_id=sp.id) AS inds
        FROM seeker_profiles sp WHERE sp.user_id<>? AND sp.is_deleted=0$w ORDER BY sp.id DESC LIMIT $lim OFFSET $off", $p);
} elseif ($tab === 'job') {
    $items = rows("SELECT * FROM jobs WHERE employer_id=? AND is_deleted=0 ORDER BY id DESC LIMIT $lim OFFSET $off", [$eid]);
} elseif ($tab === 'invited') {
    $items = rows("SELECT i.status, sp.name, sp.picture, j.title FROM invitations i JOIN seeker_profiles sp ON sp.id=i.seeker_id JOIN jobs j ON j.id=i.job_id WHERE i.employer_id=? ORDER BY i.id DESC LIMIT $lim OFFSET $off", [$eid]);
} else {
    $items = rows("SELECT i.id, i.video_link, i.employer_interested, sp.id AS sid, sp.name, sp.picture, j.title FROM interests i JOIN seeker_profiles sp ON sp.id=i.seeker_id JOIN jobs j ON j.id=i.job_id WHERE i.employer_id=? AND i.applied=1 ORDER BY i.id DESC LIMIT $lim OFFSET $off", [$eid]);
}
$more = count($items) > PER_PAGE; $items = array_slice($items, 0, PER_PAGE);
$html = function () use ($items, $tab, $self, $myJobs) { $h = ''; foreach ($items as $r) { $h .= srow($r, $tab, $self, $myJobs); } return $h; };
if (is_ajax()) { json_out(['html' => $items || $page > 1 ? $html() : empty_state(), 'more' => $more]); }
layout_start('Search');
echo '<div class="chips">';
foreach (['people' => 'People', 'job' => 'Job', 'invited' => 'Invited', 'applied' => 'Applied'] as $k => $l) { echo '<a class="chip' . ($tab === $k ? ' on' : '') . '" href="' . e(url('search.php?tab=' . $k)) . '">' . e($l) . '</a>'; }
echo '</div>';
if ($tab === 'people') {
    echo '<input class="inp" type="search" name="q" data-live placeholder="Search people by name" autofocus value="' . e($qtxt) . '"><div class="row"><select class="inp" name="industry" data-live><option value="">All industries</option>';
    foreach (industries() as $i) { echo '<option value="' . (int)$i['id'] . '">' . e($i['name']) . '</option>'; }
    echo '</select><input class="inp" type="number" min="0" max="60" name="exp" data-live placeholder="Min. years exp"><input class="inp" type="search" name="loc" data-live placeholder="Location"></div>';
}
echo '<div id="list" data-list="' . e(url('search.php?tab=' . $tab)) . '">' . ($items ? $html() : empty_state()) . '</div>';
echo '<div style="text-align:center"><button class="btn ghost" id="load-more" type="button"' . ($more ? '' : ' hidden') . '>Load more</button></div>';
layout_end();
