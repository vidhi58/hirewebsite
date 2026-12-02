<?php
// A6: phone verification step 2 - enter the OTP.
require __DIR__ . '/../includes/bootstrap.php'; require __DIR__ . '/../includes/layout.php';
$u = require_login(); $er = [];
if (empty($_SESSION['otp'])) { redirect('phone.php'); }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $c = trim((string)($_POST['otp'] ?? '')); $o = &$_SESSION['otp'];
    if ($c === '' || !preg_match('/^\d{6}$/', $c) || time() > $o['exp'] || $o['tries'] >= 5 || !password_verify($c, $o['code'])) { $o['tries']++; $er['otp'] = msg('invalid_otp'); }
    else {
        q('UPDATE users SET phone=?, phone_verified=1 WHERE id=?', [$o['phone'], $u['id']]);
        unset($_SESSION['otp']); flash('success', msg('phone_verified'));
        redirect(after_login_target());
    }
}
layout_start('Enter OTP', ['app' => false, 'narrow' => 1]);
?>
<div class="card-box"><h1>Enter the OTP</h1>
<form method="post" novalidate><?= csrf_field() ?>
<input class="inp" type="text" inputmode="numeric" name="otp" maxlength="6" autofocus><?= err($er, 'otp') ?>
<button class="btn block" style="margin-top:12px">Verify</button></form>
<p class="or"><a href="<?= e(url('phone.php')) ?>">Resend / change number</a> &middot; <a href="<?= e(url(after_login_target())) ?>">Skip</a></p></div>
<?php layout_end();
