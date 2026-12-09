<?php
// VIP table booking form endpoint. Saves the request for the team (Admin → Bookings).
declare(strict_types=1);
require __DIR__ . '/common.php';

require_public_post();

$name = clean_line((string) ($_POST['name'] ?? ''), 100);
$phone = clean_line((string) ($_POST['phone'] ?? ''), 30);
$email = clean_line((string) ($_POST['email'] ?? ''), 120);
$date = (string) ($_POST['date'] ?? '');
$guests = (int) ($_POST['guests'] ?? 0);
$event = clean_line((string) ($_POST['event'] ?? ''), 120);
$area = clean_line((string) ($_POST['vip_area'] ?? ''), 60);
$package = clean_line((string) ($_POST['vip_package'] ?? ''), 80);

if ($name === '') respond(false, 'Please enter your name.', 422);
if (!preg_match('/^[0-9 +()\-]{7,30}$/', $phone)) respond(false, 'Please enter a valid phone number.', 422);
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) respond(false, 'Please enter a valid email address.', 422);
$day = DateTime::createFromFormat('!Y-m-d', $date, new DateTimeZone('Asia/Manila'));
$today = new DateTime('today', new DateTimeZone('Asia/Manila'));
if (!$day || $day->format('Y-m-d') !== $date) respond(false, 'Please choose a date.', 422);
if ($day < $today) respond(false, 'Please choose today or a future date.', 422);
if ($day > (clone $today)->modify('+1 year')) respond(false, 'Please choose a date within the next year.', 422);
if ($guests < 1 || $guests > 200) respond(false, 'Please enter the number of guests.', 422);
if ($area === '') respond(false, 'Please choose a VIP area.', 422);
if (($_POST['consent'] ?? '') !== '1') respond(false, 'Please tick the box to agree to the Privacy Policy and VIP Table Terms.', 422);

try {
    throttle('booking', 5);
    db()->prepare('INSERT INTO bookings (name, phone, email, visit_date, guests, event, vip_area, package, consent_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())')
        ->execute([$name, $phone, $email, $date, $guests, $event, $area, $package]);
} catch (Throwable $e) {
    error_log('SBC booking failed: ' . $e->getMessage());
    respond(false, 'Could not send your request right now. Please message us on WhatsApp instead.', 500);
}

$when = $day->format('l, F j, Y');
$texts = text_map();
notify_team(
    "New VIP table request — {$name}, {$when}",
    "A new VIP table request came in from the website.\n\n"
    . "Name:    {$name}\nPhone:   {$phone}\nEmail:   {$email}\nDate:    {$when}\nGuests:  {$guests}\n"
    . 'Event:   ' . ($event ?: '—') . "\nArea:    {$area}\nPackage: " . ($package ?: '—') . "\n\n"
    . 'Confirm or decline it in Admin → Bookings: ' . site_url('admin/?view=bookings') . "\n"
    . "Reply to this email to answer the guest directly.\n",
    $email
);
send_mail(
    $email,
    'We got your VIP table request — Siargao Beach Club',
    "Hi {$name},\n\nThanks for your VIP table request at Siargao Beach Club! Here is what you sent us:\n\n"
    . "Date:    {$when}\nGuests:  {$guests}\n" . 'Event:   ' . ($event ?: '—') . "\nArea:    {$area}\nPackage: " . ($package ?: '—') . "\n\n"
    . "This is not a confirmed reservation yet. Our team will contact you on {$phone} or by email to confirm.\n"
    . ($texts['vip-terms.deposit'] ?? '') . "\n\n"
    . 'VIP Table Terms: ' . site_url('terms.php#vip-bookings') . "\n"
    . 'Questions? Call or WhatsApp us at ' . ($texts['contact.phone'] ?? '') . ", or just reply to this email.\n\n"
    . "See you on the dance floor!\nSiargao Beach Club\n" . str_replace("\n", ' ', $texts['contact.address'] ?? '') . "\n"
);
respond(true);
