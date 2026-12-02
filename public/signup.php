<?php
require __DIR__ . '/../includes/bootstrap.php'; require __DIR__ . '/../includes/layout.php';
if (current_user()) { redirect(after_login_target()); }
$er = []; $v = ['email' => '', 'phone' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $v['email'] = trim((string)($_POST['email'] ?? '')); $v['phone'] = preg_replace('/[\s-]/', '', (string)($_POST['phone'] ?? ''));
    $pw = (string)($_POST['password'] ?? ''); $cf = (string)($_POST['confirm'] ?? '');
    if (!filter_var($v['email'], FILTER_VALIDATE_EMAIL) || strlen($v['email']) > 190) { $er['email'] = msg('invalid_email'); }
    if (!preg_match('/^\+?[0-9]{8,15}$/', $v['phone'])) { $er['phone'] = msg('invalid_phone'); }
    if ($pw === '') { $er['password'] = msg('invalid_password'); } elseif (strlen($pw) < 6) { $er['password'] = msg('pass_short'); }
    if ($cf === '' || $cf !== $pw) { $er['confirm'] = msg('invalid_confirm'); }
    if (!$er && val('SELECT COUNT(*) FROM users WHERE email=?', [$v['email']])) { $er['email'] = msg('email_exists'); }
    if (!$er) {
        q('INSERT INTO users(email,phone,password_hash) VALUES(?,?,?)', [$v['email'], $v['phone'], password_hash($pw, PASSWORD_DEFAULT)]);
        $uid = (int)db()->lastInsertId();
        q("INSERT INTO subscriptions(user_id,plan,start_date,end_date) VALUES(?,'trial',CURDATE(),DATE_ADD(CURDATE(),INTERVAL 14 DAY))", [$uid]);
        login_user($uid);
        redirect('phone.php');
    }
}
layout_start('Sign up', ['app' => false, 'narrow' => 1]);
?>
<div class="card-box"><h1>Create your account</h1><p class="hint">Efficient recruitment processes</p>
<form method="post" novalidate><?= csrf_field() ?>
<label class="lbl">Email</label><input class="inp" type="email" name="email" value="<?= e($v['email']) ?>" maxlength="190"><?= err($er, 'email') ?>
<label class="lbl">Phone number</label><input class="inp" type="tel" name="phone" value="<?= e($v['phone']) ?>" maxlength="20"><?= err($er, 'phone') ?>
<label class="lbl">Password</label><input class="inp" type="password" name="password"><?= err($er, 'password') ?>
<label class="lbl">Confirm password</label><input class="inp" type="password" name="confirm"><?= err($er, 'confirm') ?>
<button class="btn block" style="margin-top:14px">Sign up</button></form>
<p class="or">Already registered? <a href="<?= e(url('signin.php')) ?>">Sign in</a></p></div>
<?php layout_end();
