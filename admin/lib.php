<?php
// Shared helpers for the SBC admin: session, auth (MySQL), CSRF, photo slots and image processing.
declare(strict_types=1);

require_once __DIR__ . '/../includes/db.php';

const SITE_ROOT = __DIR__ . '/..';
const DATA_DIR = SITE_ROOT . '/data';
const SLOTS_FILE = DATA_DIR . '/slots.json';
const UPLOAD_DIR = 'media/uploads';

const MAX_IMAGE_BYTES = 25 * 1024 * 1024;   // 25 MB per photo
const MAX_VIDEO_BYTES = 100 * 1024 * 1024;  // 100 MB for the hero video
const MAX_IMAGE_PIXELS = 50_000_000;        // refuse decompression bombs (> 50 MP)
const SESSION_IDLE_SECONDS = 2 * 60 * 60;
const LOGIN_MAX_ATTEMPTS = 5;
const LOGIN_WINDOW_MINUTES = 15;

// Website pages, in navbar order. Keys match the "used_on" labels written by build.js.
const SITE_PAGES = [
    'Homepage' => ['slug' => 'home', 'url' => 'index.php', 'icon' => 'home'],
    'The Venue' => ['slug' => 'venue', 'url' => 'venue.php', 'icon' => 'building'],
    'Private Bookings' => ['slug' => 'private-bookings', 'url' => 'private-bookings.php', 'icon' => 'crown'],
    'Packages' => ['slug' => 'packages', 'url' => 'packages.php', 'icon' => 'crown'],
    'Specials' => ['slug' => 'specials', 'url' => 'specials.php', 'icon' => 'tag'],
    'Upcoming Events' => ['slug' => 'upcoming-events', 'url' => 'upcoming-events.php', 'icon' => 'calendar'],
    'Event Pages' => ['slug' => 'event-pages', 'url' => 'event-monday.php', 'icon' => 'calendar'],
    'Menus' => ['slug' => 'menus', 'url' => 'menus.php', 'icon' => 'utensils'],
    'Resident DJs' => ['slug' => 'resident-djs', 'url' => 'resident-djs.php', 'icon' => 'headphones'],
    'Gallery' => ['slug' => 'gallery', 'url' => 'gallery.php', 'icon' => 'image'],
    'Video Gallery' => ['slug' => 'video-gallery', 'url' => 'video-gallery.php', 'icon' => 'image'],
    'Reviews' => ['slug' => 'reviews', 'url' => 'reviews.php', 'icon' => 'star'],
    'Guides' => ['slug' => 'guides', 'url' => 'guides.php', 'icon' => 'compass'],
    'Location' => ['slug' => 'location', 'url' => 'location.php', 'icon' => 'map-pin'],
    'FAQ' => ['slug' => 'faq', 'url' => 'faq.php', 'icon' => 'help'],
    'Privacy Policy' => ['slug' => 'privacy-policy', 'url' => 'privacy-policy.php', 'icon' => 'help'],
    'Terms & Conditions' => ['slug' => 'terms', 'url' => 'terms.php', 'icon' => 'help'],
];

// Simple line icons (Lucide, ISC licence), drawn inline so no icon font or extra request is needed.
const ICONS = [
    'dashboard' => '<rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/>',
    'home' => '<path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><path d="M9 22V12h6v10"/>',
    'building' => '<path d="M6 22V4a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v18Z"/><path d="M6 12H4a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h2"/><path d="M18 9h2a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2h-2"/><path d="M10 6h4M10 10h4M10 14h4M10 18h4"/>',
    'crown' => '<path d="M11.56 3.27a.5.5 0 0 1 .88 0l2.95 5.6a1 1 0 0 0 1.52.3l4.27-3.67a.5.5 0 0 1 .8.52l-2.83 10.24a1 1 0 0 1-.96.74H5.81a1 1 0 0 1-.96-.74L2.02 6.02a.5.5 0 0 1 .8-.52l4.27 3.67a1 1 0 0 0 1.52-.3z"/><path d="M5 21h14"/>',
    'tag' => '<path d="M12.59 2.59A2 2 0 0 0 11.17 2H4a2 2 0 0 0-2 2v7.17a2 2 0 0 0 .59 1.42l8.7 8.7a2.43 2.43 0 0 0 3.42 0l6.58-6.58a2.43 2.43 0 0 0 0-3.42z"/><circle cx="7.5" cy="7.5" r=".5" fill="currentColor"/>',
    'calendar' => '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
    'utensils' => '<path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2"/><path d="M7 2v20"/><path d="M21 15V2a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Zm0 0v7"/>',
    'headphones' => '<path d="M3 14h3a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-7a9 9 0 0 1 18 0v7a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3"/>',
    'image' => '<rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.09-3.09a2 2 0 0 0-2.82 0L6 21"/>',
    'star' => '<path d="M11.53 2.3a.53.53 0 0 1 .95 0l2.31 4.68a2.12 2.12 0 0 0 1.6 1.16l5.16.76a.53.53 0 0 1 .3.9l-3.74 3.64a2.12 2.12 0 0 0-.61 1.88l.88 5.14a.53.53 0 0 1-.77.56l-4.62-2.43a2.12 2.12 0 0 0-1.97 0L6.4 21.01a.53.53 0 0 1-.77-.56l.88-5.14a2.12 2.12 0 0 0-.61-1.88L2.16 9.8a.53.53 0 0 1 .3-.91l5.16-.75a2.12 2.12 0 0 0 1.6-1.16z"/>',
    'compass' => '<circle cx="12" cy="12" r="10"/><path d="m16.24 7.76-1.8 5.41a2 2 0 0 1-1.27 1.27L7.76 16.24l1.8-5.41a2 2 0 0 1 1.27-1.27z"/>',
    'map-pin' => '<path d="M20 10c0 5-5.54 10.19-7.4 11.8a1 1 0 0 1-1.2 0C9.54 20.19 4 15 4 10a8 8 0 0 1 16 0"/><circle cx="12" cy="10" r="3"/>',
    'help' => '<circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><path d="M12 17h.01"/>',
    'globe' => '<circle cx="12" cy="12" r="10"/><path d="M2 12h20"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/>',
    'clock' => '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
    'user' => '<path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
    'logout' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/>',
    'external' => '<path d="M15 3h6v6"/><path d="M10 14 21 3"/><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/>',
    'menu' => '<path d="M4 6h16M4 12h16M4 18h16"/>',
    'x' => '<path d="M18 6 6 18M6 6l12 12"/>',
    'upload' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m17 8-5-5-5 5"/><path d="M12 3v12"/>',
    'pencil' => '<path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/>',
    'check' => '<path d="M20 6 9 17l-5-5"/>',
    'store' => '<path d="m2 7 4.41-4.41A2 2 0 0 1 7.83 2h8.34a2 2 0 0 1 1.42.59L22 7"/><path d="M4 12v8a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8"/><path d="M15 22v-4a2 2 0 0 0-2-2h-2a2 2 0 0 0-2 2v4"/><path d="M2 7h20"/><path d="M22 7v3a2 2 0 0 1-2 2 2.7 2.7 0 0 1-2-.9 2.7 2.7 0 0 1-2 .9 2.7 2.7 0 0 1-2-.9 2.7 2.7 0 0 1-2 .9 2.7 2.7 0 0 1-2-.9 2.7 2.7 0 0 1-2 .9 2.7 2.7 0 0 1-2-.9A2.7 2.7 0 0 1 4 12a2 2 0 0 1-2-2V7"/>',
    'plus' => '<path d="M5 12h14M12 5v14"/>',
    'arrow-up' => '<path d="m5 12 7-7 7 7"/><path d="M12 19V5"/>',
    'arrow-down' => '<path d="M12 5v14"/><path d="m19 12-7 7-7-7"/>',
    'eye' => '<path d="M2.06 12.35a1 1 0 0 1 0-.7 10.75 10.75 0 0 1 19.88 0 1 1 0 0 1 0 .7 10.75 10.75 0 0 1-19.88 0"/><circle cx="12" cy="12" r="3"/>',
    'eye-off' => '<path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/><path d="M6.61 6.61A13.53 13.53 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/><path d="M14.08 14.16a3 3 0 0 1-4.24-4.24"/><path d="m2 2 20 20"/>',
    'trash' => '<path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/>',
    'phone' => '<path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>',
    'link' => '<path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/>',
];

function icon(string $name, string $class = 'icon'): string
{
    return '<svg class="' . $class . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . (ICONS[$name] ?? '') . '</svg>';
}

// ---------------------------------------------------------------- session, headers, responses

function start_admin_session(): void
{
    // Anti-framing everywhere except local development, so dev preview panes can show the admin.
    $isLocal = (bool) preg_match('/^(localhost|127\.0\.0\.1)(:\d+)?$/', $_SERVER['HTTP_HOST'] ?? '');
    if (!$isLocal) {
        header('X-Frame-Options: DENY');
    }
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
    header('X-Robots-Tag: noindex, nofollow');
    header("Content-Security-Policy: default-src 'self'; img-src 'self' blob: data:; media-src 'self' blob:; style-src 'self' 'unsafe-inline'; script-src 'self'; form-action 'self'; " . ($isLocal ? '' : "frame-ancestors 'none'; ") . "base-uri 'none'");

    session_name('sbc_admin');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\') . '/',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
    session_start();

    if (isset($_SESSION['last_seen']) && time() - $_SESSION['last_seen'] > SESSION_IDLE_SECONDS) {
        $_SESSION = [];
        session_regenerate_id(true);
    }
    $_SESSION['last_seen'] = time();
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
}

function csrf_token(): string
{
    return $_SESSION['csrf'];
}

function check_csrf(): void
{
    $sent = $_POST['csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!is_string($sent) || !hash_equals($_SESSION['csrf'], $sent)) {
        fail(403, 'Your session expired. Please reload the page and try again.');
    }
}

function e(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function wants_json(): bool
{
    return str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
}

function json_out(array $data, int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

function fail(int $code, string $message): never
{
    if (wants_json()) {
        json_out(['ok' => false, 'error' => $message], $code);
    }
    http_response_code($code);
    echo '<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Error</title>'
        . '<p style="font-family:system-ui;padding:2rem">' . e($message) . '</p><p style="font-family:system-ui;padding:0 2rem"><a href="./">Back</a></p>';
    exit;
}

function flash(?string $type = null, ?string $message = null): ?array
{
    if ($type !== null) {
        $_SESSION['flash'] = ['type' => $type, 'message' => $message];
        return null;
    }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

function redirect(string $to): never
{
    header('Location: ' . $to);
    exit;
}

// ---------------------------------------------------------------- auth

function current_admin(): ?array
{
    static $admin = false;
    if ($admin === false) {
        $admin = null;
        if (!empty($_SESSION['admin_id'])) {
            $stmt = db()->prepare('SELECT id, username, created_at, last_login_at FROM admins WHERE id = ?');
            $stmt->execute([$_SESSION['admin_id']]);
            $admin = $stmt->fetch() ?: null;
        }
    }
    return $admin;
}

function client_key(): string
{
    return hash('sha256', $_SERVER['REMOTE_ADDR'] ?? 'unknown');
}

function login_blocked(): bool
{
    $stmt = db()->prepare('SELECT COUNT(*) FROM login_attempts WHERE ip_hash = ? AND attempted_at > (NOW() - INTERVAL ' . LOGIN_WINDOW_MINUTES . ' MINUTE)');
    $stmt->execute([client_key()]);
    return (int) $stmt->fetchColumn() >= LOGIN_MAX_ATTEMPTS;
}

function record_login_failure(): void
{
    db()->prepare('INSERT INTO login_attempts (ip_hash) VALUES (?)')->execute([client_key()]);
    db()->exec('DELETE FROM login_attempts WHERE attempted_at < (NOW() - INTERVAL 1 DAY)');
}

function attempt_login(string $username, string $password): ?array
{
    $stmt = db()->prepare('SELECT id, username, password_hash FROM admins WHERE username = ?');
    $stmt->execute([$username]);
    $row = $stmt->fetch();
    // Verify against a dummy hash for unknown users so both cases take the same time.
    $hash = $row['password_hash'] ?? password_hash(random_bytes(12), PASSWORD_DEFAULT);
    if (!password_verify($password, $hash) || !$row) {
        return null;
    }
    if (password_needs_rehash($row['password_hash'], PASSWORD_DEFAULT)) {
        db()->prepare('UPDATE admins SET password_hash = ? WHERE id = ?')->execute([password_hash($password, PASSWORD_DEFAULT), $row['id']]);
    }
    db()->prepare('DELETE FROM login_attempts WHERE ip_hash = ?')->execute([client_key()]);
    db()->prepare('UPDATE admins SET last_login_at = NOW() WHERE id = ?')->execute([$row['id']]);
    return $row;
}

function validate_username(string $user): ?string
{
    // A plain name (e.g. "manager") or an email address (e.g. "owner@gmail.com")
    return preg_match('/^[A-Za-z0-9._+@-]{3,40}$/', $user) ? null : 'Username must be 3–40 characters: letters, numbers and . _ - + @ (an email address works).';
}

function validate_password(string $pass, string $confirm): ?string
{
    if (strlen($pass) < 10) {
        return 'Password must be at least 10 characters.';
    }
    return $pass === $confirm ? null : 'Passwords do not match.';
}

// ---------------------------------------------------------------- photo slots

/** Copies slot metadata from data/slots.json (written by build.js) into MySQL when it changes. */
function sync_slots(bool $force = false): void
{
    $json = (string) @file_get_contents(SLOTS_FILE);
    if ($json === '') {
        return;
    }
    $hash = sha1($json);
    $stored = db()->query("SELECT value FROM settings WHERE name = 'slots_hash'")->fetchColumn();
    if (!$force && $stored === $hash) {
        return;
    }
    $slots = json_decode($json, true) ?: [];
    $upsert = db()->prepare(
        'INSERT INTO media_slots (id, group_name, label, type, width, height, fit, format, default_file, used_on, link_group, sort_order)
         VALUES (:id, :group_name, :label, :type, :width, :height, :fit, :format, :default_file, :used_on, :link_group, :sort_order)
         ON DUPLICATE KEY UPDATE group_name = VALUES(group_name), label = VALUES(label), type = VALUES(type), width = VALUES(width),
           height = VALUES(height), fit = VALUES(fit), format = VALUES(format), default_file = VALUES(default_file),
           used_on = VALUES(used_on), link_group = VALUES(link_group), sort_order = VALUES(sort_order)'
    );
    db()->beginTransaction();
    foreach ($slots as $i => $s) {
        $upsert->execute([
            'id' => $s['id'],
            'group_name' => $s['group'],
            'label' => $s['label'],
            'type' => $s['type'],
            'width' => $s['width'] ?? null,
            'height' => $s['height'] ?? null,
            'fit' => $s['fit'] ?? 'cover',
            'format' => $s['type'] === 'video' ? 'mp4' : ($s['format'] ?? 'jpg'),
            'default_file' => $s['file'],
            'used_on' => implode(', ', $s['usedOn'] ?? []),
            'link_group' => $s['link'] ?? null,
            'sort_order' => $i,
        ]);
    }
    // Slots removed from the website (no longer in slots.json) are removed here too.
    $ids = array_column($slots, 'id');
    if ($ids) {
        $in = implode(',', array_fill(0, count($ids), '?'));
        db()->prepare("DELETE FROM media_slots WHERE id NOT IN ($in)")->execute($ids);
    }
    db()->prepare("INSERT INTO settings (name, value) VALUES ('slots_hash', ?) ON DUPLICATE KEY UPDATE value = VALUES(value)")->execute([$hash]);
    db()->commit();
}

function all_slots(): array
{
    return db()->query('SELECT * FROM media_slots ORDER BY sort_order')->fetchAll();
}

function find_slot(string $id): array
{
    $stmt = db()->prepare('SELECT * FROM media_slots WHERE id = ?');
    $stmt->execute([$id]);
    return $stmt->fetch() ?: fail(404, 'Unknown photo slot.');
}

function slot_file(array $slot): string
{
    return $slot['current_file'] ?: $slot['default_file'];
}

function slot_pages(array $slot): array
{
    return array_values(array_filter(array_map('trim', explode(',', $slot['used_on']))));
}

function set_slot_file(array $slot, ?string $file, int $adminId, ?string $focus = null): void
{
    db()->prepare('UPDATE media_slots SET current_file = ?, focus = ?, updated_at = NOW(), updated_by = ? WHERE id = ?')
        ->execute([$file, $focus, $adminId, $slot['id']]);
}

/** Other slots showing the same subject (e.g. "Main Stage" on the Homepage and on The Venue page). */
function linked_slots(array $slot): array
{
    if (empty($slot['link_group'])) {
        return [];
    }
    $stmt = db()->prepare('SELECT * FROM media_slots WHERE link_group = ? AND id <> ? ORDER BY sort_order');
    $stmt->execute([$slot['link_group'], $slot['id']]);
    return $stmt->fetchAll();
}

/**
 * Saves an uploaded file for $slot — and, when $withLinked is set, for every linked slot too,
 * each cropped to its own fixed size. Records each in the history and makes it live.
 * Returns [slot id => new file path].
 */
function store_upload(array $slot, array $file, string $anchor, int $adminId, bool $withLinked = true, ?array $focus = null, bool $whole = false): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new RuntimeException(upload_error_message($file['error'] ?? UPLOAD_ERR_NO_FILE));
    }
    if (!is_uploaded_file($file['tmp_name'])) {
        throw new RuntimeException('Invalid upload.');
    }
    if (!is_dir(SITE_ROOT . '/' . UPLOAD_DIR)) {
        mkdir(SITE_ROOT . '/' . UPLOAD_DIR, 0755, true);
    }
    $newPath = fn(array $s) => UPLOAD_DIR . '/' . $s['id'] . '-' . date('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.' . $s['format'];
    $saved = [];

    if ($slot['type'] === 'video') {
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        if ($mime !== 'video/mp4') {
            throw new RuntimeException('The video must be an MP4 file.');
        }
        if ($file['size'] > MAX_VIDEO_BYTES) {
            throw new RuntimeException('The video must be 100 MB or smaller.');
        }
        $relative = $newPath($slot);
        if (!move_uploaded_file($file['tmp_name'], SITE_ROOT . '/' . $relative)) {
            throw new RuntimeException('Could not save the video. Check that the media/uploads folder is writable.');
        }
        $saved[$slot['id']] = [$slot, $relative, null];
    } else {
        if ($file['size'] > MAX_IMAGE_BYTES) {
            throw new RuntimeException('The photo must be 25 MB or smaller.');
        }
        $targets = array_merge([$slot], $withLinked ? linked_slots($slot) : []);
        foreach ($targets as $target) {
            $relative = $newPath($target);
            $fit = $whole && $target['fit'] === 'cover' ? 'whole' : $target['fit'];
            $savedFocus = process_image($file['tmp_name'], SITE_ROOT . '/' . $relative, (int) $target['width'], (int) $target['height'], $target['format'], $fit, $anchor, $focus);
            $saved[$target['id']] = [$target, $relative, $savedFocus];
        }
    }

    $history = db()->prepare('INSERT INTO media_uploads (slot_id, file_path, focus, original_name, bytes, uploaded_by) VALUES (?, ?, ?, ?, ?, ?)');
    $originalName = mb_substr(basename((string) $file['name']), 0, 255);
    $result = [];
    foreach ($saved as $id => [$target, $relative, $savedFocus]) {
        $history->execute([$id, $relative, $savedFocus, $originalName, filesize(SITE_ROOT . '/' . $relative), $adminId]);
        set_slot_file($target, $relative, $adminId, $savedFocus);
        $result[$id] = $relative;
    }
    return $result;
}

// ---------------------------------------------------------------- editable texts

const TEXTS_FILE = DATA_DIR . '/texts.json';
const MAX_TEXT_LENGTH = 5000;

/** All editable texts (key, group, label, type, default, usedOn) as written by build.js, keyed by text key. */
function text_registry(): array
{
    static $registry = null;
    if ($registry === null) {
        $registry = [];
        foreach (json_decode((string) @file_get_contents(TEXTS_FILE), true) ?: [] as $t) {
            $registry[$t['key']] = $t;
        }
    }
    return $registry;
}

function text_overrides(): array
{
    $rows = db()->query('SELECT text_key, value, updated_at FROM site_texts')->fetchAll();
    return array_column($rows, null, 'text_key');
}

/** Saves edited texts. A value equal to the default removes the override. Returns how many changed. */
function save_texts(array $values, int $adminId): int
{
    $registry = text_registry();
    $current = text_overrides();
    $upsert = db()->prepare('INSERT INTO site_texts (text_key, value, updated_by) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE value = VALUES(value), updated_by = VALUES(updated_by)');
    $delete = db()->prepare('DELETE FROM site_texts WHERE text_key = ?');
    $changed = 0;
    foreach ($values as $key => $value) {
        if (!is_string($key) || !isset($registry[$key]) || !is_string($value)) {
            continue;
        }
        $value = trim(str_replace(["\r\n", "\r"], "\n", $value));
        if ($registry[$key]['type'] === 'line') {
            $value = preg_replace('/\s*\n\s*/', ' ', $value);
        }
        if (mb_strlen($value) > MAX_TEXT_LENGTH) {
            throw new RuntimeException('“' . $registry[$key]['label'] . '” is too long (max ' . MAX_TEXT_LENGTH . ' characters).');
        }
        $old = $current[$key]['value'] ?? $registry[$key]['default'];
        if ($value === $old) {
            continue;
        }
        if ($value === $registry[$key]['default']) {
            $delete->execute([$key]);
        } else {
            $upsert->execute([$key, $value, $adminId]);
        }
        $changed++;
    }
    return $changed;
}

// ---------------------------------------------------------------- image processing

/**
 * Re-encodes $src into exactly $w x $h pixels at $dest.
 * fit "cover" crops to fill, keeping the focus point (x, y as 0–1 of the photo) as close to the middle
 * as possible — or, without one, the anchor (top / center / bottom). fit "whole" shows the entire photo
 * over a blurred copy of itself (for logos and posters); fit "contain" letterboxes with transparency.
 * Returns where the focus point ended up in the saved photo, as "x y" percentages (null = middle),
 * so the website can keep that spot in view when a screen crops the photo further.
 * Re-encoding through GD also strips EXIF/GPS data and anything hidden in the original file.
 */
function process_image(string $src, string $dest, int $w, int $h, string $format = 'jpg', string $fit = 'cover', string $anchor = 'center', ?array $focus = null): ?string
{
    $info = @getimagesize($src);
    if (!$info) {
        throw new RuntimeException('That file is not a valid image. Use JPG, PNG or WEBP (iPhone HEIC photos must be converted first).');
    }
    [$sw, $sh, $type] = $info;
    if ($sw * $sh > MAX_IMAGE_PIXELS) {
        throw new RuntimeException('That image is too large (over 50 megapixels).');
    }
    @ini_set('memory_limit', '512M');

    $img = match ($type) {
        IMAGETYPE_JPEG => @imagecreatefromjpeg($src),
        IMAGETYPE_PNG => @imagecreatefrompng($src),
        IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($src) : false,
        default => false,
    };
    if (!$img) {
        throw new RuntimeException('Only JPG, PNG or WEBP photos are supported.');
    }

    // Phone photos are often stored sideways with an EXIF rotation flag.
    if ($type === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
        $exif = @exif_read_data($src);
        $rotate = match ((int) ($exif['Orientation'] ?? 1)) { 3 => 180, 6 => -90, 8 => 90, default => 0 };
        if ($rotate) {
            $rotated = imagerotate($img, $rotate, 0);
            imagedestroy($img);
            $img = $rotated;
            $sw = imagesx($img);
            $sh = imagesy($img);
        }
    }

    $out = imagecreatetruecolor($w, $h);
    if ($format === 'png') {
        imagealphablending($out, false);
        imagesavealpha($out, true);
        imagefill($out, 0, 0, imagecolorallocatealpha($out, 0, 0, 0, 127));
    }

    $savedFocus = null;
    if ($fit === 'contain' || $fit === 'whole') {
        if ($fit === 'whole') {
            // Fill the frame with a blurred, darkened copy so there are no empty bars
            $scale = max($w / $sw, $h / $sh);
            $cw = (int) round($w / $scale);
            $ch = (int) round($h / $scale);
            $sm = imagecreatetruecolor(max(1, intdiv($w, 16)), max(1, intdiv($h, 16)));
            imagecopyresampled($sm, $img, 0, 0, (int) (($sw - $cw) / 2), (int) (($sh - $ch) / 2), imagesx($sm), imagesy($sm), $cw, $ch);
            for ($i = 0; $i < 3; $i++) imagefilter($sm, IMG_FILTER_GAUSSIAN_BLUR);
            imagecopyresampled($out, $sm, 0, 0, 0, 0, $w, $h, imagesx($sm), imagesy($sm));
            imagedestroy($sm);
            imagefilter($out, IMG_FILTER_BRIGHTNESS, -45);
            imagealphablending($out, true);
        }
        $scale = min($w / $sw, $h / $sh);
        $dw = (int) round($sw * $scale);
        $dh = (int) round($sh * $scale);
        imagecopyresampled($out, $img, (int) (($w - $dw) / 2), (int) (($h - $dh) / 2), 0, 0, $dw, $dh, $sw, $sh);
    } else {
        $scale = max($w / $sw, $h / $sh);
        $cw = (int) round($w / $scale);
        $ch = (int) round($h / $scale);
        if ($focus) {
            [$fx, $fy] = [max(0.0, min(1.0, (float) $focus[0])), max(0.0, min(1.0, (float) $focus[1]))];
            $cx = (int) max(0, min($sw - $cw, round($fx * $sw - $cw / 2)));
            $cy = (int) max(0, min($sh - $ch, round($fy * $sh - $ch / 2)));
            $savedFocus = round(($fx * $sw - $cx) / $cw * 100) . ' ' . round(($fy * $sh - $cy) / $ch * 100);
        } else {
            $cx = (int) (($sw - $cw) / 2);
            $cy = match ($anchor) { 'top' => 0, 'bottom' => $sh - $ch, default => (int) (($sh - $ch) / 2) };
        }
        imagecopyresampled($out, $img, 0, 0, $cx, $cy, $w, $h, $cw, $ch);
    }
    imagedestroy($img);

    if (!is_dir(dirname($dest))) {
        mkdir(dirname($dest), 0755, true);
    }
    $tmp = $dest . '.' . bin2hex(random_bytes(4)) . '.tmp';
    if ($format === 'png') {
        $saved = imagepng($out, $tmp, 6);
    } else {
        imageinterlace($out, true);
        $saved = imagejpeg($out, $tmp, 84);
    }
    imagedestroy($out);
    if (!$saved || !rename($tmp, $dest)) {
        @unlink($tmp);
        throw new RuntimeException('Could not save the image. Check that the media/ folder is writable.');
    }
    return $savedFocus;
}

function upload_error_message(int $code): string
{
    return match ($code) {
        UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'The file is bigger than the server allows.',
        UPLOAD_ERR_PARTIAL => 'The upload was interrupted. Please try again.',
        UPLOAD_ERR_NO_FILE => 'Please choose a file first.',
        default => 'The upload failed (error ' . $code . ').',
    };
}
