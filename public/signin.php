<?php
require __DIR__ . '/../includes/bootstrap.php'; require __DIR__ . '/../includes/layout.php';
if (current_user()) { redirect(after_login_target()); }
$er = []; $email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = trim((string)($_POST['email'] ?? '')); $pw = (string)($_POST['password'] ?? '');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { $er['email'] = msg('invalid_email'); }
    if ($pw === '') { $er['password'] = msg('invalid_password'); }
    if (!$er) {
        $u = row('SELECT id,password_hash,signin_method FROM users WHERE email=?', [$email]);
        if ($u && password_verify($pw, $u['password_hash'])) { login_user((int)$u['id']); redirect(after_login_target()); }
        usleep(400000); $er['form'] = msg('login_failed');
    }
}
layout_start('Sign in', ['app' => false, 'narrow' => 1]);
$gid = cfg('google_client_id');
?>
<div class="card-box"><h1>Welcome back</h1><p class="hint">Efficient recruitment processes</p>
<?php if (!empty($er['form'])): ?><div class="alert error"><?= e($er['form']) ?></div><?php endif; ?>
<form method="post" novalidate><?= csrf_field() ?>
<label class="lbl">Email</label><input class="inp" type="email" name="email" value="<?= e($email) ?>"><?= err($er, 'email') ?>
<label class="lbl">Password</label><input class="inp" type="password" name="password"><?= err($er, 'password') ?>
<button class="btn block" style="margin-top:14px">Sign in</button></form>
<?php if ($gid): ?>
<p class="or">or</p><div id="g_id_onload" data-client_id="<?= e($gid) ?>" data-callback="onGoogle" data-auto_prompt="false"></div>
<div class="g_id_signin" data-type="standard" data-size="large"></div>
<script src="https://accounts.google.com/gsi/client" async defer></script>
<script>
async function onGoogle(r){const fd=new FormData();fd.append('credential',r.credential);fd.append('_csrf',document.querySelector('meta[name=csrf]').content);
const x=await fetch('google_login.php',{method:'POST',body:fd,headers:{'X-Requested-With':'fetch'}});const j=await x.json();
if(j.ok)location=j.redirect;else alert(j.message);}
</script>
<?php endif; ?>
<p class="or">New here? <a href="<?= e(url('signup.php')) ?>">Create an account</a></p></div>
<?php layout_end();
