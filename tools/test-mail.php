<?php
// Sends a test email to check the SMTP settings in config/config.local.php.
//   php tools/test-mail.php you@example.com
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../includes/mailer.php';

$to = $argv[1] ?? '';
if (!filter_var($to, FILTER_VALIDATE_EMAIL)) exit("Usage: php tools/test-mail.php you@example.com\n");
if (!mail_enabled()) exit("Email is off: set mail.user and mail.pass in config/config.local.php first.\n");
$c = mail_config();
echo "Sending through {$c['host']}:{$c['port']} as {$c['user']}…\n";
try {
    smtp_send($c, [$to], 'Test email from Siargao Beach Club website', "It works! Booking and review notifications will be sent from this address.\n", null);
    echo "Sent. Check the inbox (and spam folder) of $to.\n";
} catch (Throwable $e) {
    echo 'Failed: ' . $e->getMessage() . "\n";
    exit(1);
}
