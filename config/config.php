<?php
// Site configuration. Defaults match a local WAMP install (MySQL 8 on 3306, user root, no password).
// On the live server, create config/config.local.php returning only the values to override, e.g.
//   <?php return ['db' => ['name' => 'u123_sbc', 'user' => 'u123_sbc', 'pass' => 'secret']];
// config.local.php is git-ignored so real passwords are never committed.
$config = [
    'db' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'name' => 'siargao_beach_club',
        'user' => 'root',
        'pass' => '',
    ],
    // Email notifications (includes/mailer.php). Off until user + pass are set in config.local.php.
    // For Gmail: turn on 2-Step Verification, then create an App Password at myaccount.google.com/apppasswords.
    'mail' => [
        'host' => 'smtp.gmail.com',
        'port' => 587,
        'user' => '',        // the Gmail address that sends the emails
        'pass' => '',        // its 16-letter App Password (not the normal Gmail password)
        'from_name' => 'Siargao Beach Club',
        'notify' => '',      // who gets "new booking/review" alerts, comma-separated; empty = the sending address
    ],
];

$local = __DIR__ . '/config.local.php';
if (is_file($local)) {
    $config = array_replace_recursive($config, require $local);
}
return $config;
