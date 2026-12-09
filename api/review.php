<?php
// "Leave a Review" form endpoint. Saves the review as pending (hidden) until an admin
// approves it in Admin → Reviews. Limited to 3 reviews per visitor per hour.
declare(strict_types=1);
require __DIR__ . '/common.php';

require_public_post();

$name = clean_line((string) ($_POST['name'] ?? ''), 40);
$comment = clean_line((string) ($_POST['comment'] ?? ''), 400);
$rating = (int) ($_POST['rating'] ?? 0);
$category = (string) ($_POST['category'] ?? '');

if ($name === '') respond(false, 'Please enter your name.', 422);
if ($rating < 1 || $rating > 5) respond(false, 'Please choose a star rating.', 422);
if (!isset(COLLECTIONS['reviews']['fields']['category']['options'][$category])) respond(false, 'Please pick a category.', 422);
if (mb_strlen($comment) < 10) respond(false, 'Please write at least 10 characters about your experience.', 422);
if (($_POST['consent'] ?? '') !== '1') respond(false, 'Please tick the box to agree to the Privacy Policy.', 422);

try {
    throttle('review', 3);
    $data = ['name' => $name, 'location' => '', 'date_label' => date('M Y'), 'rating' => (string) $rating, 'category' => $category, 'comment' => $comment, 'verified' => '0', 'consent_at' => date('Y-m-d H:i:s')];
    db()->prepare("INSERT INTO content_items (collection, data, is_active, source, sort_order) VALUES ('reviews', ?, 0, 'public', 0)")
        ->execute([json_encode($data, JSON_UNESCAPED_UNICODE)]);
} catch (Throwable $e) {
    error_log('SBC review submit failed: ' . $e->getMessage());
    respond(false, 'Could not send your review right now. Please try again later.', 500);
}
notify_team(
    "New {$rating}★ review from {$name} — waiting for approval",
    "{$name} left a {$rating}-star review ({$category}):\n\n\"{$comment}\"\n\n"
    . 'It stays hidden until you approve it in Admin → Reviews: ' . site_url('admin/?view=list&c=reviews') . "\n"
);
respond(true);
