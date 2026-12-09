<?php
// Shared helpers for the public form endpoints in /api (review, booking, subscribe).
declare(strict_types=1);
require_once __DIR__ . '/../includes/content.php'; // lists, settings and text_map() for email texts
require_once __DIR__ . '/../includes/mailer.php';

header('Content-Type: application/json');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

function respond(bool $ok, string $error = '', int $code = 200): never
{
    http_response_code($code);
    echo json_encode($ok ? ['ok' => true] : ['ok' => false, 'error' => $error]);
    exit;
}

/** Rejects anything that isn't a POST from this website's own pages; bots that fill the hidden field get a fake success. */
function require_public_post(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        respond(false, 'Method not allowed.', 405);
    }
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    if ($origin !== '' && parse_url($origin, PHP_URL_HOST) !== parse_url('http://' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST)) {
        respond(false, 'Not allowed.', 403);
    }
    if (trim((string) ($_POST['website'] ?? '')) !== '') {
        respond(true);
    }
}

/** Allows $max submissions of $form per visitor per hour. */
function throttle(string $form, int $max): void
{
    $ip = hash('sha256', $_SERVER['REMOTE_ADDR'] ?? 'unknown');
    $recent = db()->prepare('SELECT COUNT(*) FROM public_submissions WHERE ip_hash = ? AND form = ? AND created_at > NOW() - INTERVAL 1 HOUR');
    $recent->execute([$ip, $form]);
    if ((int) $recent->fetchColumn() >= $max) {
        respond(false, 'Too many requests — please try again in a little while.', 429);
    }
    db()->prepare('INSERT INTO public_submissions (ip_hash, form) VALUES (?, ?)')->execute([$ip, $form]);
    db()->exec('DELETE FROM public_submissions WHERE created_at < NOW() - INTERVAL 2 DAY');
}

function clean_line(string $value, int $max): string
{
    return mb_substr(trim(preg_replace('/\s+/', ' ', strip_tags($value))), 0, $max);
}
