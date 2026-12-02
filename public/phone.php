<?php
// A6: phone verification step 1 - enter number, a test OTP is generated.
require __DIR__ . '/../includes/bootstrap.php'; require __DIR__ . '/../includes/layout.php';
$u = require_login(); $er = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $ph = preg_replace('/[\s-]/', '', (string)($_POST['phone'] ?? ''));
    if (!preg_match('/^\+?[0-9]{8,15}$/', $ph)) { $er['phone'] = msg('invalid_phone'); }
    else {
        $otp = (string)random_int(100000, 999999);
        $_SESSION['otp'] = ['code' => password_hash($otp, PASSWORD_DEFAULT), 'phone' => $ph, 'exp' => time() + 600, 'tries' => 0];
        @file_put_contents(ROOT . '/storage/logs/otp.log', date('c') . " user={$u['id']} phone=$ph otp=$otp\n", FILE_APPEND);
        if (cfg('test_otp', true)) { flash('success', msg('otp_sent', ['otp' => $otp])); }
        redirect('otp.php');
    }
}
layout_start('Verify phone', ['app' => false, 'narrow' => 1]);
?>
<div class="card-box"><h1>Verify your phone</h1><p class="hint">We will send a one-time password (OTP).</p>
<form method="post" novalidate><?= csrf_field() ?>
<input class="inp" type="tel" name="phone" maxlength="20" value="<?= e($_POST['phone'] ?? $u['phone']) ?>"><?= err($er, 'phone') ?>
<button class="btn block" style="margin-top:12px">Send OTP</button></form>
<p class="or"><a href="<?= e(url(after_login_target())) ?>">Skip for now</a></p></div>
<?php layout_end();
