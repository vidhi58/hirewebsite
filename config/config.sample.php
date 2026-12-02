<?php
// Copy this file to config.php and edit. config.php is NOT committed (see .gitignore).
return [
    'db' => ['host' => '127.0.0.1', 'port' => 3306, 'name' => 'hireswipe', 'user' => 'root', 'pass' => ''],
    'app_name' => 'HireSwipe',
    'currency' => '',               // e.g. 'Rs ' - client will confirm the currency
    'google_client_id' => '',       // Google Sign-In (A7). Leave empty to hide the button.
    'test_otp' => true,             // Phase 1: show the OTP on screen and in storage/logs/otp.log
    'plans' => [
        'monthly'   => ['label' => 'Monthly',   'days' => 30,  'price' => 'Price to be confirmed'],
        'quarterly' => ['label' => 'Quarterly', 'days' => 90,  'price' => 'Price to be confirmed'],
        'yearly'    => ['label' => 'Yearly',    'days' => 365, 'price' => 'Price to be confirmed'],
    ],
];
