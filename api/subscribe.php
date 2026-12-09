<?php
// Newsletter sign-up endpoint (footer form). Emails are listed in Admin → Subscribers.
declare(strict_types=1);
require __DIR__ . '/common.php';

require_public_post();

$email = mb_strtolower(clean_line((string) ($_POST['email'] ?? ''), 120));
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    respond(false, 'Please enter a valid email address.', 422);
}
if (($_POST['consent'] ?? '') !== '1') {
    respond(false, 'Please tick the box to agree to receive emails.', 422);
}
try {
    throttle('subscribe', 5);
    db()->prepare('INSERT INTO subscribers (email, consent_at) VALUES (?, NOW()) ON DUPLICATE KEY UPDATE consent_at = NOW()')->execute([$email]);
} catch (Throwable $e) {
    error_log('SBC subscribe failed: ' . $e->getMessage());
    respond(false, 'Could not sign you up right now. Please try again later.', 500);
}
notify_team('New newsletter subscriber: ' . $email, "{$email} joined the mailing list from the website.\n\nAll subscribers: " . site_url('admin/?view=subscribers') . "\n");
respond(true);
