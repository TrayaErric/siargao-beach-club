<?php
// Content helpers used by every website page:
//   m('slot-id')  URL of the photo/video currently chosen for that slot in the admin
//   t('key')      an admin-editable text (HTML-escaped, line breaks kept)
//   t_tel('key')  digits of an editable phone number, for tel: links
//   t_raw('key')  an editable text for use inside an attribute (escaped, no line breaks)
// Uploaded photos get a new file name each time, so browsers always show the latest one.
// If the database is unreachable the site keeps working with the original photos and texts.
declare(strict_types=1);
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/djs.php';
require_once __DIR__ . '/settings.php';
require_once __DIR__ . '/lists.php';

function content_db_rows(string $sql): array
{
    static $failed = false;
    if ($failed) {
        return [];
    }
    try {
        return db()->query($sql)->fetchAll();
    } catch (Throwable $e) {
        $failed = true;
        error_log('SBC content: database unavailable, using original content — ' . $e->getMessage());
        return [];
    }
}

function media_map(): array
{
    static $map = null;
    if ($map === null) {
        $map = [];
        $registry = json_decode((string) @file_get_contents(__DIR__ . '/../data/slots.json'), true) ?: [];
        foreach ($registry as $slot) {
            $map[$slot['id']] = $slot['file'];
        }
        foreach (content_db_rows('SELECT id, current_file FROM media_slots WHERE current_file IS NOT NULL') as $row) {
            $map[$row['id']] = $row['current_file'];
        }
    }
    return $map;
}

/** Focus points of replaced photos, chosen by the admin when uploading, as CSS positions. */
function media_focus_map(): array
{
    static $map = null;
    if ($map === null) {
        $map = [];
        foreach (content_db_rows('SELECT id, focus FROM media_slots WHERE current_file IS NOT NULL AND focus IS NOT NULL') as $row) {
            if (preg_match('/^(\d{1,3}) (\d{1,3})$/', $row['focus'], $p)) $map[$row['id']] = min(100, (int) $p[1]) . '% ' . min(100, (int) $p[2]) . '%';
        }
    }
    return $map;
}

/** CSS that keeps a photo's focus point in view when a screen crops it (empty = centered). */
function mfocus(string $id): string
{
    $pos = media_focus_map()[$id] ?? '';
    return $pos ? 'background-position:' . $pos . ';' : '';
}

function text_map(): array
{
    static $map = null;
    if ($map === null) {
        $map = [];
        $registry = json_decode((string) @file_get_contents(__DIR__ . '/../data/texts.json'), true) ?: [];
        foreach ($registry as $text) {
            $map[$text['key']] = $text['default'];
        }
        foreach (content_db_rows('SELECT text_key, value FROM site_texts') as $row) {
            if (isset($map[$row['text_key']])) {
                $map[$row['text_key']] = $row['value'];
            }
        }
    }
    return $map;
}

function m(string $id): string
{
    return htmlspecialchars(media_map()[$id] ?? '', ENT_QUOTES, 'UTF-8');
}

function t(string $key): string
{
    return nl2br(htmlspecialchars(text_map()[$key] ?? '', ENT_QUOTES, 'UTF-8'), false);
}

function t_raw(string $key): string
{
    return htmlspecialchars(str_replace("\n", ' ', text_map()[$key] ?? ''), ENT_QUOTES, 'UTF-8');
}

function t_tel(string $key): string
{
    return preg_replace('/[^0-9+]/', '', text_map()[$key] ?? '');
}
