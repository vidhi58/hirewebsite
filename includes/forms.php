<?php
/* Field renderers + validators shared by setup wizards, edit profile and post job */
function fld_text(string $k, string $label, array $d, array $er, array $a = []): string {
    $cls = $a['class'] ?? '';
    return '<h2 class="q">' . e($label) . '</h2><input class="inp ' . $cls . '" type="text" name="' . $k . '" value="' . e($d[$k] ?? '') . '" maxlength="' . ($a['max'] ?? 255) . '"'
        . (!empty($a['num']) ? ' inputmode="numeric"' : '') . (!empty($a['auto']) ? ' autofocus' : '') . '>' . err($er, $k);
}
function fld_area(string $k, string $label, array $d, array $er, int $max = 1000): string {
    return '<h2 class="q">' . e($label) . '</h2><textarea class="inp" rows="5" name="' . $k . '" maxlength="' . $max . '">' . e($d[$k] ?? '') . '</textarea>' . err($er, $k);
}
function fld_select(string $k, string $label, array $opts, array $d, array $er, bool $blank = false): string {
    $h = '<h2 class="q">' . e($label) . '</h2><select class="inp" name="' . $k . '">';
    if ($blank) { $h .= '<option value="">- Select -</option>'; }
    $list = $opts === [] || array_keys($opts) === range(0, count($opts) - 1);
    foreach ($opts as $v => $t) {
        if ($list) { $v = $t; }
        $h .= '<option value="' . e($v) . '"' . (($d[$k] ?? '') == $v ? ' selected' : '') . '>' . e($t) . '</option>';
    }
    return $h . '</select>' . err($er, $k);
}
function fld_radio(string $k, string $label, array $opts, array $d, array $er): string {
    $h = '<h2 class="q">' . e($label) . '</h2><div class="choices">';
    foreach ($opts as $o) { $h .= '<label class="choice"><input type="radio" name="' . $k . '" value="' . e($o) . '"' . (($d[$k] ?? '') === $o ? ' checked' : '') . '> ' . e($o) . '</label>'; }
    return $h . '</div>' . err($er, $k);
}
function fld_checks(string $k, string $label, array $opts, array $d, array $er): string {
    $sel = array_map('intval', $d[$k] ?? []);
    $h = '<h2 class="q">' . e($label) . '</h2><div class="choices wrapc">';
    foreach ($opts as $o) { $h .= '<label class="choice"><input type="checkbox" name="' . $k . '[]" value="' . (int)$o['id'] . '"' . (in_array((int)$o['id'], $sel, true) ? ' checked' : '') . '> ' . e($o['name']) . '</label>'; }
    return $h . '</div>' . err($er, $k);
}
function fld_location(string $label, array $d, array $er): string {
    return '<h2 class="q">' . e($label) . '</h2><div class="map-field"><div class="row"><input class="inp addr" type="text" name="address" maxlength="255" placeholder="Type an address" value="' . e($d['address'] ?? '') . '"><button type="button" class="btn small find">Find</button></div>'
        . err($er, 'address') . '<div class="map"></div><p class="hint">Click the map to pin the place (or edit the coordinates).</p><div class="row"><input class="inp lat" name="latitude" placeholder="Latitude" value="' . e($d['latitude'] ?? '') . '"><input class="inp lng" name="longitude" placeholder="Longitude" value="' . e($d['longitude'] ?? '') . '"></div>' . err($er, 'latitude') . '</div>';
}
function fld_file(string $k, string $label, string $accept, bool $crop, ?string $current, array $er, string $hint = ''): string {
    $h = '<h2 class="q">' . e($label) . '</h2>';
    if ($crop) { $h .= '<div class="preview">' . ($current ? '<img src="' . e(file_url($current)) . '" alt="">' : '') . '</div>'; }
    $h .= '<input class="inp' . ($crop ? ' img-crop' : ' file-info') . '" type="file" name="' . $k . '" accept="' . $accept . '"><p class="hint file-meta">' . e($hint) . '</p>';
    return $h . err($er, $k);
}

function vtext(array $p, string $k, string $label, array &$er, array &$d, bool $optional = false): void {
    $v = trim((string)($p[$k] ?? ''));
    if ($v === '' && $optional) { $d[$k] = ''; return; }
    if ($v === '' || mb_strlen($v) > 255 || !preg_match('/^[\p{L}\p{N} .,_&\'()\/-]+$/u', $v)) { $er[$k] = msg('invalid_field', ['field' => $label]); return; }
    $d[$k] = $v;
}
function vlong(array $p, string $k, string $label, array &$er, array &$d, bool $optional = false, int $max = 1000): void {
    $v = trim((string)($p[$k] ?? ''));
    if (($v === '' && !$optional) || mb_strlen($v) > $max) { $er[$k] = msg('invalid_field', ['field' => $label]); return; }
    $d[$k] = $v;
}
function vint(array $p, string $k, string $label, array &$er, array &$d, int $min = 0, int $max = 999999999): ?int {
    $v = money_in($p[$k] ?? '');
    if ($v === null || $v < $min || $v > $max) { $er[$k] = msg('invalid_field', ['field' => $label]); return null; }
    $d[$k] = $v; return $v;
}
function vchoice(array $p, string $k, string $label, array $allowed, array &$er, array &$d): void {
    $v = (string)($p[$k] ?? '');
    if (!in_array($v, $allowed, true)) { $er[$k] = msg('invalid_field', ['field' => $label]); return; }
    $d[$k] = $v;
}
function vlocation(array $p, array &$er, array &$d): void {
    $a = trim((string)($p['address'] ?? '')); $la = trim((string)($p['latitude'] ?? '')); $lo = trim((string)($p['longitude'] ?? ''));
    if ($a === '' || mb_strlen($a) > 255) { $er['address'] = msg('invalid_field', ['field' => 'location']); }
    if (!is_numeric($la) || !is_numeric($lo) || abs((float)$la) > 90 || abs((float)$lo) > 180) { $er['latitude'] = msg('pin_map'); }
    if (!isset($er['address']) && !isset($er['latitude'])) { $d['address'] = $a; $d['latitude'] = round((float)$la, 7); $d['longitude'] = round((float)$lo, 7); }
}
function vids(array $p, string $k, array $valid, array &$er, array &$d, string $label, bool $required): void {
    $ids = array_values(array_unique(array_map('intval', (array)($p[$k] ?? []))));
    $ids = array_values(array_intersect($ids, array_map('intval', array_column($valid, 'id'))));
    if ($required && !$ids) { $er[$k] = 'Choose at least one ' . $label . '.'; return; }
    $d[$k] = $ids;
}
/** Upload an image/pdf into $d[$k]; returns error text or null. */
function vimage(array $files, string $k, array &$d, string $missingMsg, array &$er, bool $required = true): void {
    $old = $d[$k] ?? null;
    if (has_upload($files[$k] ?? null)) {
        try { $u = save_upload($files[$k], 'image', 1048576); if ($old && ($d['_new_' . $k] ?? false)) { remove_file($old); } $d[$k] = $u['name']; $d['_new_' . $k] = true; }
        catch (RuntimeException $x) { $er[$k] = msg('upload_bad'); }
    } elseif ($required && !$old) { $er[$k] = $missingMsg; }
}

/* ---------- step definitions ---------- */
function employer_steps(): array {
    return [
        'company' => ['edit' => true,
            'render' => fn($d, $er) => fld_text('company_name', 'What is your company name?', $d, $er, ['auto' => 1]),
            'validate' => function (array $p, array $f, array &$d): array { $er = []; vtext($p, 'company_name', 'company name', $er, $d); return $er; }],
        'location' => ['edit' => true,
            'render' => fn($d, $er) => fld_location('Where is your company located?', $d, $er),
            'validate' => function (array $p, array $f, array &$d): array { $er = []; vlocation($p, $er, $d); return $er; }],
        'industry' => ['edit' => true,
            'render' => fn($d, $er) => fld_select('industry_id', 'Which industry are you in?', array_column(industries(), 'name', 'id'), $d, $er, true),
            'validate' => function (array $p, array $f, array &$d): array {
                $er = []; $v = (int)($p['industry_id'] ?? 0);
                if (!in_array($v, array_map('intval', array_column(industries(), 'id')), true)) { $er['industry_id'] = msg('invalid_field', ['field' => 'industry']); } else { $d['industry_id'] = $v; }
                return $er; }],
        'position' => ['edit' => true,
            'render' => fn($d, $er) => fld_text('position', 'What is your position in the company?', $d, $er, ['auto' => 1]),
            'validate' => function (array $p, array $f, array &$d): array { $er = []; vtext($p, 'position', 'position', $er, $d); return $er; }],
        'employment_type' => ['edit' => true,
            'render' => fn($d, $er) => fld_radio('employment_type', 'What employment type do you hire for?', EMPLOYER_EMP_TYPES, $d, $er),
            'validate' => function (array $p, array $f, array &$d): array { $er = []; vchoice($p, 'employment_type', 'employment type', EMPLOYER_EMP_TYPES, $er, $d); return $er; }],
        'salary' => ['edit' => true,
            'render' => fn($d, $er) => fld_text('salary', 'What salary do you usually offer?', $d, $er, ['num' => 1, 'class' => 'money', 'auto' => 1]),
            'validate' => function (array $p, array $f, array &$d): array { $er = []; vint($p, 'salary', 'salary', $er, $d); return $er; }],
        'detail' => ['edit' => true,
            'render' => fn($d, $er) => fld_area('job_detail', 'Tell us what you hire for (job detail)', $d, $er),
            'validate' => function (array $p, array $f, array &$d): array { $er = []; vlong($p, 'job_detail', 'job detail', $er, $d); return $er; }],
        'logo' => ['edit' => false,
            'render' => fn($d, $er) => fld_file('logo', 'Upload your company logo', 'image/png,image/jpeg', true, $d['logo'] ?? null, $er, 'JPG or PNG, reduced to at most 1 MB.'),
            'validate' => function (array $p, array $f, array &$d): array { $er = []; vimage($f, 'logo', $d, msg('upload_logo'), $er); return $er; }],
    ];
}
function employer_extras(): array {
    return [
        'contact' => ['render' => fn($d, $er) => fld_text('contact_phone', 'Contact number', $d, $er, ['max' => 20]),
            'validate' => function (array $p, array $f, array &$d): array { $er = []; $v = preg_replace('/[\s-]/', '', (string)($p['contact_phone'] ?? ''));
                if (!preg_match('/^\+?[0-9]{8,15}$/', $v)) { $er['contact_phone'] = msg('invalid_phone'); } else { $d['contact_phone'] = $v; } return $er; }],
        'email' => ['render' => fn($d, $er) => fld_text('company_email', 'Company email', $d, $er, ['max' => 190]),
            'validate' => function (array $p, array $f, array &$d): array { $er = []; $v = trim((string)($p['company_email'] ?? ''));
                if (!filter_var($v, FILTER_VALIDATE_EMAIL) || strlen($v) > 190) { $er['company_email'] = msg('invalid_email'); } else { $d['company_email'] = $v; } return $er; }],
    ];
}

function tickets_render(array $d, array $er): string {
    $t = $d['tickets'] ?? [];
    $h = '<h2 class="q">Which tickets (licences / certificates) do you hold?</h2><p class="hint">Enter up to five. You may attach one PDF to each (max 5 MB). At least one ticket is required.</p>';
    for ($i = 0; $i < 5; $i++) {
        $n = $t[$i]['name'] ?? ''; $pdf = $t[$i]['pdf'] ?? '';
        $h .= '<div class="ticket"><input class="inp" type="text" name="ticket_name[' . $i . ']" maxlength="255" placeholder="Ticket ' . ($i + 1) . '" value="' . e($n) . '">'
            . '<input type="hidden" name="ticket_old[' . $i . ']" value="' . e($pdf) . '"><input class="file-info" type="file" name="ticket_pdf[' . $i . ']" accept="application/pdf">'
            . '<p class="hint file-meta">' . ($pdf ? 'PDF attached - choose a file to replace it.' : '') . '</p></div>';
    }
    return $h . err($er, 'tickets');
}
function tickets_validate(array $p, array $f, array &$d): array {
    $er = []; $allowed = array_filter(array_column($d['tickets'] ?? [], 'pdf')); $out = [];
    for ($i = 0; $i < 5; $i++) {
        $n = trim((string)($p['ticket_name'][$i] ?? ''));
        if ($n === '') { continue; }
        if (mb_strlen($n) > 255 || !preg_match('/^[\p{L}\p{N} .,_&\'()\/-]+$/u', $n)) { $er['tickets'] = msg('invalid_field', ['field' => 'ticket']); break; }
        $pdf = (string)($p['ticket_old'][$i] ?? ''); if (!in_array($pdf, $allowed, true)) { $pdf = ''; }
        $file = ['name' => $f['ticket_pdf']['name'][$i] ?? '', 'type' => $f['ticket_pdf']['type'][$i] ?? '', 'tmp_name' => $f['ticket_pdf']['tmp_name'][$i] ?? '', 'error' => $f['ticket_pdf']['error'][$i] ?? 4, 'size' => $f['ticket_pdf']['size'][$i] ?? 0];
        if (has_upload($file)) {
            try { $pdf = save_upload($file, 'pdf', 5242880)['name']; } catch (RuntimeException $x) { $er['tickets'] = msg('upload_bad'); break; }
        }
        $out[] = ['name' => $n, 'pdf' => $pdf ?: null];
    }
    if (!$er && !$out) { $er['tickets'] = msg('ticket_min'); }
    if (!$er) { $d['tickets'] = $out; }
    return $er;
}

function seeker_steps(): array {
    return [
        'name' => ['edit' => true, 'render' => fn($d, $er) => fld_text('name', 'What is your name?', $d, $er, ['auto' => 1]),
            'validate' => function (array $p, array $f, array &$d): array { $er = []; vtext($p, 'name', 'name', $er, $d); return $er; }],
        'age' => ['edit' => true, 'render' => fn($d, $er) => fld_text('age', 'How old are you?', $d, $er, ['num' => 1, 'max' => 3, 'auto' => 1]),
            'validate' => function (array $p, array $f, array &$d): array { $er = []; vint($p, 'age', 'age', $er, $d, 14, 100); return $er; }],
        'location' => ['edit' => true, 'render' => fn($d, $er) => fld_location('Where do you live?', $d, $er),
            'validate' => function (array $p, array $f, array &$d): array { $er = []; vlocation($p, $er, $d); return $er; }],
        'nationality' => ['edit' => true, 'render' => fn($d, $er) => fld_text('nationality', 'What is your nationality?', $d, $er, ['auto' => 1]),
            'validate' => function (array $p, array $f, array &$d): array { $er = []; vtext($p, 'nationality', 'nationality', $er, $d); return $er; }],
        'qualification' => ['edit' => true, 'render' => fn($d, $er) => fld_text('qualification', 'What is your highest qualification?', $d, $er, ['auto' => 1]),
            'validate' => function (array $p, array $f, array &$d): array { $er = []; vtext($p, 'qualification', 'qualification', $er, $d); return $er; }],
        'tickets' => ['edit' => true, 'render' => 'tickets_render', 'validate' => 'tickets_validate'],
        'experience' => ['edit' => true, 'render' => fn($d, $er) => fld_text('experience', 'How many years of experience do you have?', $d, $er, ['num' => 1, 'max' => 2, 'auto' => 1]),
            'validate' => function (array $p, array $f, array &$d): array {
                $er = []; $x = vint($p, 'experience', 'experience', $er, $d, 0, 60);
                if ($x !== null && isset($d['age']) && $x >= (int)$d['age']) { $er['experience'] = msg('exp_age'); unset($d['experience']); }
                return $er; }],
        'salary' => ['edit' => true, 'render' => fn($d, $er) => fld_text('expected_salary', 'What is your expected salary?', $d, $er, ['num' => 1, 'class' => 'money', 'auto' => 1]),
            'validate' => function (array $p, array $f, array &$d): array { $er = []; vint($p, 'expected_salary', 'expected salary', $er, $d); return $er; }],
        'employment_type' => ['edit' => true, 'render' => fn($d, $er) => fld_radio('employment_type', 'What employment type do you want?', SEEKER_EMP_TYPES, $d, $er),
            'validate' => function (array $p, array $f, array &$d): array { $er = []; vchoice($p, 'employment_type', 'employment type', SEEKER_EMP_TYPES, $er, $d); return $er; }],
        'industries' => ['edit' => true, 'render' => fn($d, $er) => fld_checks('industries', 'Which industries do you want to work in?', industries(), $d, $er),
            'validate' => function (array $p, array $f, array &$d): array { $er = []; vids($p, 'industries', industries(), $er, $d, 'industry', true); return $er; }],
        'picture' => ['edit' => false, 'render' => fn($d, $er) => fld_file('picture', 'Add your profile picture', 'image/png,image/jpeg', true, $d['picture'] ?? null, $er, 'Cropped square, JPG or PNG, reduced to at most 1 MB.'),
            'validate' => function (array $p, array $f, array &$d): array { $er = []; vimage($f, 'picture', $d, msg('upload_picture'), $er); return $er; }],
        'cv' => ['edit' => false, 'render' => fn($d, $er) => fld_file('cv', 'Upload your CV (PDF)', 'application/pdf', false, null, $er, !empty($d['cv_name']) ? 'Selected: ' . $d['cv_name'] : 'PDF only, max 5 MB.'),
            'validate' => function (array $p, array $f, array &$d): array {
                $er = [];
                if (has_upload($f['cv'] ?? null)) {
                    try { $u = save_upload($f['cv'], 'pdf', 5242880); $d['cv_file'] = $u['name']; $d['cv_name'] = $u['orig']; $d['cv_size'] = $u['size']; }
                    catch (RuntimeException $x) { $er['cv'] = msg('upload_bad'); }
                } elseif (empty($d['cv_file'])) { $er['cv'] = msg('upload_cv'); }
                return $er; }],
    ];
}
function seeker_extras(): array {
    return [
        'about' => ['render' => fn($d, $er) => fld_area('about', 'About you (optional)', $d, $er),
            'validate' => function (array $p, array $f, array &$d): array { $er = []; vlong($p, 'about', 'about', $er, $d, true); return $er; }],
        'work_type' => ['render' => fn($d, $er) => fld_select('work_type', 'Work type (optional)', WORKPLACE_TYPES, $d, $er, true),
            'validate' => function (array $p, array $f, array &$d): array { $er = []; $v = (string)($p['work_type'] ?? '');
                if ($v !== '' && !in_array($v, WORKPLACE_TYPES, true)) { $er['work_type'] = msg('invalid_field', ['field' => 'work type']); } else { $d['work_type'] = $v; } return $er; }],
        'preferences' => ['render' => fn($d, $er) => fld_checks('preferences', 'What I look for in a company (optional)', company_prefs(), $d, $er),
            'validate' => function (array $p, array $f, array &$d): array { $er = []; vids($p, 'preferences', company_prefs(), $er, $d, 'option', false); return $er; }],
    ];
}

/* ---------- load / save profiles ---------- */
function load_employer_data(int $uid): array { return employer_profile($uid) ?: []; }
function load_seeker_data(int $uid): array {
    $s = seeker_profile($uid); if (!$s) { return []; }
    $sid = (int)$s['id'];
    $s['tickets'] = array_map(fn($t) => ['name' => $t['name'], 'pdf' => $t['pdf_file']], rows('SELECT name,pdf_file FROM seeker_tickets WHERE seeker_id=? ORDER BY id', [$sid]));
    $s['industries'] = array_map('intval', array_column(rows('SELECT industry_id FROM seeker_industries WHERE seeker_id=?', [$sid]), 'industry_id'));
    $s['preferences'] = array_map('intval', array_column(rows('SELECT pref_id FROM seeker_preferences WHERE seeker_id=?', [$sid]), 'pref_id'));
    return $s;
}
function save_employer(int $uid, array $d): void {
    $ex = employer_profile($uid); $u = row('SELECT email,phone FROM users WHERE id=?', [$uid]);
    $vals = [$d['company_name'], $d['contact_phone'] ?? $u['phone'], $d['company_email'] ?? $u['email'], $d['address'], $d['latitude'], $d['longitude'], $d['industry_id'], $d['position'], $d['employment_type'], $d['salary'], $d['job_detail'], $d['logo'] ?? null];
    if ($ex) {
        if (($ex['logo'] ?? null) && $ex['logo'] !== ($d['logo'] ?? null)) { remove_file($ex['logo']); }
        q('UPDATE employer_profiles SET company_name=?,contact_phone=?,company_email=?,address=?,latitude=?,longitude=?,industry_id=?,position=?,employment_type=?,salary=?,job_detail=?,logo=? WHERE user_id=?', array_merge($vals, [$uid]));
    } else {
        q('INSERT INTO employer_profiles(company_name,contact_phone,company_email,address,latitude,longitude,industry_id,position,employment_type,salary,job_detail,logo,user_id) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?)', array_merge($vals, [$uid]));
    }
}
function save_seeker(int $uid, array $d): void {
    $pdo = db(); $pdo->beginTransaction();
    try {
        $ex = seeker_profile($uid);
        $v = [$d['name'], $d['age'], $d['address'], $d['latitude'], $d['longitude'], $d['nationality'], $d['qualification'], $d['experience'], $d['expected_salary'], $d['employment_type'],
              ($d['work_type'] ?? '') ?: null, ($d['about'] ?? '') ?: null, $d['picture'] ?? null, $d['cv_file'] ?? null, $d['cv_name'] ?? null, $d['cv_size'] ?? null];
        if ($ex) { q('UPDATE seeker_profiles SET name=?,age=?,address=?,latitude=?,longitude=?,nationality=?,qualification=?,experience=?,expected_salary=?,employment_type=?,work_type=?,about=?,picture=?,cv_file=?,cv_name=?,cv_size=? WHERE user_id=?', array_merge($v, [$uid])); $sid = (int)$ex['id']; }
        else { q('INSERT INTO seeker_profiles(name,age,address,latitude,longitude,nationality,qualification,experience,expected_salary,employment_type,work_type,about,picture,cv_file,cv_name,cv_size,user_id) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)', array_merge($v, [$uid])); $sid = (int)$pdo->lastInsertId(); }
        $oldPdfs = array_column(rows('SELECT pdf_file FROM seeker_tickets WHERE seeker_id=?', [$sid]), 'pdf_file');
        q('DELETE FROM seeker_tickets WHERE seeker_id=?', [$sid]);
        foreach ($d['tickets'] as $t) { q('INSERT INTO seeker_tickets(seeker_id,name,pdf_file) VALUES(?,?,?)', [$sid, $t['name'], $t['pdf']]); }
        q('DELETE FROM seeker_industries WHERE seeker_id=?', [$sid]);
        foreach ($d['industries'] as $i) { q('INSERT INTO seeker_industries(seeker_id,industry_id) VALUES(?,?)', [$sid, $i]); }
        q('DELETE FROM seeker_preferences WHERE seeker_id=?', [$sid]);
        foreach (($d['preferences'] ?? []) as $i) { q('INSERT INTO seeker_preferences(seeker_id,pref_id) VALUES(?,?)', [$sid, $i]); }
        $pdo->commit();
        $keep = array_column($d['tickets'], 'pdf');
        foreach ($oldPdfs as $o) { if ($o && !in_array($o, $keep, true)) { remove_file($o); } }
    } catch (Throwable $x) { $pdo->rollBack(); throw $x; }
}

/* ---------- one-question-per-screen wizard ---------- */
function wizard_run(string $key, array $steps, callable $finish, string $self, string $heading): void {
    require_login();
    if (isset($_GET['restart'])) { unset($_SESSION['wiz'][$key]); }
    $names = array_keys($steps); $total = count($names);
    $data = $_SESSION['wiz'][$key] ?? ['_done' => 0];
    $n = max(1, min($total, (int)($_GET['step'] ?? 1), (int)$data['_done'] + 1));
    $errors = [];
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check();
        $errors = $steps[$names[$n - 1]]['validate']($_POST, $_FILES, $data);
        if (!$errors) {
            $data['_done'] = max((int)$data['_done'], $n);
            $_SESSION['wiz'][$key] = $data;
            if ($n === $total) { $finish($data); unset($_SESSION['wiz'][$key]); return; }
            redirect($self . '?step=' . ($n + 1));
        }
    }
    layout_start($heading, ['narrow' => 1, 'map' => 1, 'app' => false]);
    $pct = (int)round(($n - 1) / $total * 100);
    echo '<div class="wizard"><div class="progress"><i style="width:' . $pct . '%"></i></div><p class="hint">' . e($heading) . ' - step ' . $n . ' of ' . $total . '</p>';
    echo '<form method="post" enctype="multipart/form-data" action="' . e(url($self . '?step=' . $n)) . '">' . csrf_field();
    echo $steps[$names[$n - 1]]['render']($data, $errors);
    echo '<div class="row nav-row">' . ($n > 1 ? '<a class="btn ghost" href="' . e(url($self . '?step=' . ($n - 1))) . '">Back</a>' : '<a class="btn ghost" href="' . e(url('choose_role.php')) . '">Cancel</a>') . '<button class="btn" type="submit">' . ($n === $total ? 'Finish' : 'Next') . '</button></div></form></div>';
    layout_end();
}
