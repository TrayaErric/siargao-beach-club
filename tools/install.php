<?php
// Creates the MySQL database + tables, the default admin account and the photo slots.
//   php tools/install.php
// Safe to run again: existing tables, admins and uploaded photos are kept.
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit("Run this from the command line.\n");
}
require __DIR__ . '/../admin/lib.php';

$c = (require SITE_ROOT . '/config/config.php')['db'];
$server = new PDO("mysql:host={$c['host']};port={$c['port']};charset=utf8mb4", $c['user'], $c['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$server->exec("CREATE DATABASE IF NOT EXISTS `{$c['name']}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
echo "Database `{$c['name']}` ready.\n";

$sql = (string) file_get_contents(SITE_ROOT . '/database/schema.sql');
$sql = preg_replace('/^--.*$/m', '', $sql);
foreach (array_filter(array_map('trim', explode(";\n", $sql))) as $statement) {
    db()->exec($statement);
}
// Upgrades for databases created by an earlier version of this script.
$hasColumn = db()->prepare('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?');
$hasColumn->execute(['media_slots', 'link_group']);
if (!(int) $hasColumn->fetchColumn()) {
    db()->exec('ALTER TABLE media_slots ADD COLUMN link_group VARCHAR(64) NULL AFTER used_on');
}
foreach ([['bookings', 'consent_at', 'DATETIME NULL AFTER admin_note'], ['subscribers', 'consent_at', 'DATETIME NULL AFTER email'], ['media_slots', 'focus', 'VARCHAR(16) NULL AFTER current_file'], ['media_uploads', 'focus', 'VARCHAR(16) NULL AFTER file_path'], ['djs', 'photo_focus', 'VARCHAR(16) NULL AFTER photo_file']] as [$table, $column, $definition]) {
    $hasColumn->execute([$table, $column]);
    if (!(int) $hasColumn->fetchColumn()) {
        db()->exec("ALTER TABLE $table ADD COLUMN $column $definition");
    }
}
echo "Tables ready.\n";

// Bring over an account created with the earlier file-based admin, if there is one.
$legacy = DATA_DIR . '/auth.json';
if (is_file($legacy)) {
    $auth = json_decode((string) file_get_contents($legacy), true);
    if (!empty($auth['user']) && !empty($auth['hash'])) {
        db()->prepare('INSERT IGNORE INTO admins (username, password_hash) VALUES (?, ?)')->execute([$auth['user'], $auth['hash']]);
        echo "Imported existing admin account: {$auth['user']}\n";
    }
    unlink($legacy);
}
@unlink(DATA_DIR . '/login-attempts.json');

// Starter DJ lineup — the DJs and weekly nights already shown on the website.
// Edit or add more sets in Admin → DJ Lineup.
if (!(int) db()->query('SELECT COUNT(*) FROM djs')->fetchColumn()) {
    $djs = [
        ['Open Decks', 'Acoustic Sessions', 'open-decks'],
        ['DJ Kalinaw', 'House / Deep House', 'dj-kalinaw'],
        ['Guest Selectors', 'Guest DJs', 'guest-selectors'],
        ['Resident Selectors', 'Club & Dance Classics', 'resident-selectors'],
        ['DJ Ignis', 'EDM / Fire Show Sets', 'dj-ignis'],
        ['DJ Marea', 'Tropical House', 'dj-marea'],
        ['DJ Solstice', 'Hip-Hop / R&B', 'dj-solstice'],
        ['DJ Habagat', 'Island Disco / Balearic', 'dj-habagat'],
        ['DJ Amihan', 'Nu-Disco / Funk', 'dj-amihan'],
        ['Selector Lunar', 'Melodic Techno', 'selector-lunar'],
        ['The Tide Collective', 'Afro House', 'the-tide-collective'],
    ];
    $insert = db()->prepare('INSERT INTO djs (name, genre, photo_file, sort_order) VALUES (?, ?, ?, ?)');
    $ids = [];
    foreach ($djs as $i => [$name, $genre, $photo]) {
        $insert->execute([$name, $genre, "media/djs/{$photo}.jpg", $i]);
        $ids[$name] = (int) db()->lastInsertId();
    }
    // One set per night, matching the weekly party schedule (from 9:00 PM).
    $sets = [
        [1, 'Open Decks', '21:00', '02:00'], [2, 'DJ Kalinaw', '21:00', '02:00'], [3, 'Guest Selectors', '21:00', '02:00'],
        [4, 'Resident Selectors', '21:00', '02:00'], [5, 'DJ Ignis', '21:00', '01:00'], [6, 'DJ Marea', '21:00', '02:00'],
        [0, 'DJ Solstice', '21:00', '02:00'],
    ];
    $insertSet = db()->prepare('INSERT INTO dj_sets (dj_id, day_of_week, start_time, end_time, stage) VALUES (?, ?, ?, ?, ?)');
    foreach ($sets as [$day, $name, $start, $end]) {
        $insertSet->execute([$ids[$name], $day, $start, $end, 'Main Stage']);
    }
    echo 'Starter DJ lineup added: ' . count($djs) . " DJs, " . count($sets) . " sets.\n";
}

// Starter FAQ, menu, reviews and gallery albums (the content the website shipped with).
$seed = json_decode((string) @file_get_contents(SITE_ROOT . '/database/seed-content.json'), true) ?: [];
$insertItem = db()->prepare('INSERT INTO content_items (collection, data, photo_file, sort_order, is_active) VALUES (?, ?, ?, ?, ?)');
$count = db()->prepare('SELECT COUNT(*) FROM content_items WHERE collection = ?');
foreach (['faq' => 'faq', 'menu' => 'menu', 'reviews' => 'reviews', 'albums' => 'albums'] as $collection => $key) {
    $count->execute([$collection]);
    if ((int) $count->fetchColumn() || empty($seed[$key])) {
        continue;
    }
    foreach ($seed[$key] as $i => $row) {
        $photo = $row['photo'] ?? null;
        unset($row['photo']);
        $visible = 1;
        if ($collection === 'reviews') {
            // Reviews carried over from the old website can't be verified: keep them hidden and
            // flagged until the owner confirms they are real (Admin → Reviews).
            $row['rating'] = (string) $row['rating'];
            $row['verified'] = '0';
            $row['sample'] = '1';
            $visible = 0;
        }
        $insertItem->execute([$collection, json_encode($row, JSON_UNESCAPED_UNICODE), $photo, ($i + 1) * 10, $visible]);
    }
    echo 'Starter ' . $collection . ' added: ' . count($seed[$key]) . "\n";
}

sync_slots(true);
$count = (int) db()->query('SELECT COUNT(*) FROM media_slots')->fetchColumn();
echo "Photo slots ready: {$count}\n";

foreach (db()->query('SELECT username FROM admins ORDER BY id') as $row) {
    echo "Admin account: {$row['username']}\n";
}
