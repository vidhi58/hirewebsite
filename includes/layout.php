<?php
function layout_start(string $title, array $o = []): void {
    $app = $o['app'] ?? true;
    $u = $app ? current_user() : null;
    $role = $u ? active_role() : null;
    $page = basename($_SERVER['SCRIPT_NAME']);
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">';
    echo '<meta name="csrf" content="' . e(csrf_token()) . '"><title>' . e($title) . ' | HireSwipe</title>';
    echo '<link rel="stylesheet" href="' . e(url('assets/css/style.css')) . '">';
    if (!empty($o['map'])) {
        echo '<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"><script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" defer></script>';
    }
    echo '</head><body class="' . ($role ? 'has-nav' : '') . '">';
    echo '<header class="top"><a class="brand" href="' . e(url('index.php')) . '">Hire<span>Swipe</span></a>';
    if ($u && $role) {
        $search = $role === 'employer' ? 'search.php' : 'apply.php?tab=more&focus=1';
        $n = unread_count((int)$u['id'], $role);
        echo '<nav class="tools"><a href="' . e(url($search)) . '" title="Search">&#128269;</a><a href="' . e(url('notifications.php')) . '" title="Notifications" class="bell">&#128276;' . ($n ? '<b>' . $n . '</b>' : '') . '</a></nav>';
        $tabs = $role === 'employer'
            ? ['home.php' => ['Home', '&#127968;'], 'post_job.php' => ['Post Job', '&#10133;'], 'interview.php' => ['Interview', '&#127909;'], 'profile.php' => ['Profile', '&#128100;']]
            : ['home.php' => ['Home', '&#127968;'], 'apply.php' => ['Apply', '&#128221;'], 'interview.php' => ['Interview', '&#127909;'], 'profile.php' => ['Profile', '&#128100;']];
        echo '<nav class="tabs">';
        foreach ($tabs as $f => [$l, $i]) {
            $on = $page === $f || ($f === 'home.php' && in_array($page, ['search.php', 'job_view.php', 'candidate_view.php'], true) && $role === 'employer' && $page !== 'job_view.php');
            echo '<a class="' . ($on ? 'on' : '') . '" href="' . e(url($f)) . '"><span>' . $i . '</span>' . e($l) . '</a>';
        }
        echo '</nav>';
    }
    echo '</header><main class="wrap' . (!empty($o['narrow']) ? ' narrow' : '') . '">';
    if ($u && $role && trial_expired((int)$u['id']) && $page !== 'plan.php') {
        echo '<div class="alert warn">' . e(msg('trial_expired')) . ' <a href="' . e(url('plan.php')) . '">Update plan</a></div>';
    }
    foreach (pull_flash() as [$t, $m]) { echo '<div class="alert ' . e($t) . '">' . e($m) . '</div>'; }
}
function layout_end(): void {
    echo '</main><div id="toast" class="toast" hidden></div><script src="' . e(url('assets/js/app.js')) . '"></script></body></html>';
}
function err(array $er, string $k): string { return isset($er[$k]) ? '<p class="err">' . e($er[$k]) . '</p>' : ''; }
function back_field(string $to): string { return '<input type="hidden" name="back" value="' . e($to) . '">'; }
function empty_state(string $t = ''): string { return '<div class="empty">' . e($t ?: msg('no_data')) . '</div>'; }
