<?php
require __DIR__ . '/../includes/bootstrap.php'; require __DIR__ . '/../includes/layout.php';
$u = require_login(); require_role('seeker'); $uid = (int)$u['id'];
$sp = seeker_profile($uid); $sid = (int)$sp['id'];
$tab = in_array($_GET['tab'] ?? '', ['invited', 'applied', 'more'], true) ? $_GET['tab'] : 'invited';
$qtxt = trim((string)($_GET['q'] ?? '')); $page = max(1, (int)($_GET['page'] ?? 1)); $off = ($page - 1) * PER_PAGE; $self = 'apply.php?tab=' . $tab;

function rows_html(array $items, string $tab, string $self): string {
    $h = '';
    foreach ($items as $r) {
        $h .= '<div class="list-row">' . avatar($r['logo'], $r['company_name'], 'logo') . '<div class="grow"><strong>' . e($r['company_name']) . '</strong><br>';
        if ($tab === 'invited') {
            $h .= '<span>' . e($r['title']) . '</span> <span class="pill">' . e($r['employment_type']) . '</span><br><small>' . e($r['address']) . '</small></div>';
            if ($r['status'] === 'pending') {
                $h .= '<form method="post" action="' . e(url('action.php')) . '">' . csrf_field() . back_field($self) . '<input type="hidden" name="action" value="respond_invite"><input type="hidden" name="id" value="' . (int)$r['inv_id'] . '">'
                    . '<button class="btn small ok" name="decision" value="accept">Accept</button> <button class="btn small danger" name="decision" value="decline">Decline</button></form>';
            } else { $h .= '<span class="pill ' . e($r['status']) . '">' . e(ucfirst($r['status'])) . '</span>'; }
        } elseif ($tab === 'applied') {
            $h .= '<span>' . e($r['title']) . '</span> <span class="pill">' . e($r['employment_type']) . '</span></div>'
                . ($r['video_link'] ? '<span class="pill accepted">Interview</span>' : '<span class="pill">Applied</span>');
        } else {
            $h .= '<span>' . e($r['title']) . '</span> <span class="pill">' . e($r['employment_type']) . '</span><br><small>' . e(money($r['salary'])) . ' &middot; ' . e($r['address']) . '</small></div>'
                . '<a class="btn ghost small" href="' . e(url('job_view.php?id=' . (int)$r['id'])) . '">View</a> '
                . '<form method="post" action="' . e(url('action.php')) . '">' . csrf_field() . back_field($self) . '<input type="hidden" name="action" value="apply"><input type="hidden" name="job_id" value="' . (int)$r['id'] . '"><button class="btn small">Apply</button></form>';
        }
        $h .= '</div>';
    }
    return $h;
}
$lim = PER_PAGE + 1;
if ($tab === 'invited') {
    $items = rows("SELECT i.id AS inv_id, i.status, j.title, j.employment_type, j.address, ep.company_name, ep.logo FROM invitations i
        JOIN jobs j ON j.id=i.job_id JOIN employer_profiles ep ON ep.id=i.employer_id WHERE i.seeker_id=? ORDER BY i.id DESC LIMIT $lim OFFSET $off", [$sid]);
} elseif ($tab === 'applied') {
    $items = rows("SELECT j.id, j.title, j.employment_type, i.video_link, ep.company_name, ep.logo FROM interests i
        JOIN jobs j ON j.id=i.job_id JOIN employer_profiles ep ON ep.id=i.employer_id WHERE i.seeker_id=? AND i.applied=1 ORDER BY i.id DESC LIMIT $lim OFFSET $off", [$sid]);
} else {
    $w = ''; $p = [$uid, $sid, $sid];
    if ($qtxt !== '') { $w = ' AND (j.title LIKE ? OR j.description LIKE ? OR j.position LIKE ? OR ep.company_name LIKE ? OR j.address LIKE ?)'; $l = like($qtxt); array_push($p, $l, $l, $l, $l, $l); }
    $items = rows("SELECT j.*, ep.company_name, ep.logo FROM jobs j JOIN employer_profiles ep ON ep.id=j.employer_id
        WHERE j.is_deleted=0 AND ep.user_id<>? AND NOT EXISTS(SELECT 1 FROM rejections r WHERE r.kind='job' AND r.seeker_id=? AND r.job_id=j.id)
        AND NOT EXISTS(SELECT 1 FROM interests x WHERE x.seeker_id=? AND x.job_id=j.id AND x.applied=1)$w ORDER BY j.id DESC LIMIT $lim OFFSET $off", $p);
}
$more = count($items) > PER_PAGE; $items = array_slice($items, 0, PER_PAGE);
if (is_ajax()) { json_out(['html' => $items || $page > 1 ? rows_html($items, $tab, $self) : empty_state(), 'more' => $more]); }
layout_start('Apply');
echo '<div class="chips">';
foreach (['invited' => 'Invited', 'applied' => 'Applied', 'more' => 'More jobs for you'] as $k => $l) { echo '<a class="chip' . ($tab === $k ? ' on' : '') . '" href="' . e(url('apply.php?tab=' . $k)) . '">' . e($l) . '</a>'; }
echo '</div>';
if ($tab === 'more') { echo '<input class="inp" type="search" name="q" data-live placeholder="Search jobs by keyword" autofocus value="' . e($qtxt) . '">'; }
echo '<div id="list" data-list="' . e(url('apply.php?tab=' . $tab)) . '">' . ($items ? rows_html($items, $tab, $self) : empty_state()) . '</div>';
echo '<div style="text-align:center"><button class="btn ghost" id="load-more" type="button"' . ($more ? '' : ' hidden') . '>Load more</button></div>';
layout_end();
