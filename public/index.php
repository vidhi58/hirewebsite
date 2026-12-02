<?php
require __DIR__ . '/../includes/bootstrap.php';
if (current_user()) { redirect(after_login_target()); }
redirect('signin.php');
