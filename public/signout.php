<?php
require __DIR__ . '/../includes/bootstrap.php';
post_only();
$_SESSION = [];
if (ini_get('session.use_cookies')) { $c = session_get_cookie_params(); setcookie(session_name(), '', time() - 3600, $c['path'], $c['domain'] ?? '', false, true); }
session_destroy();
session_start(); flash('success', 'You have been signed out.');
redirect('signin.php');
