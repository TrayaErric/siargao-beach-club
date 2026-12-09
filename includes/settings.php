<?php
// Business info that changes often: opening hours, WhatsApp, social links, map, VIP package limits
// and weekly event start times. Edited in Admin → Business Info / Weekly Events; stored in the
// `settings` table as "site.<key>". Defaults below are used until a value is saved.
declare(strict_types=1);
require_once __DIR__ . '/db.php';

const WEEK_DAYS = [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 0 => 'Sunday'];
const EVENT_DAY_KEYS = [0 => 'sunday', 1 => 'monday', 2 => 'tuesday', 3 => 'wednesday', 4 => 'thursday', 5 => 'friday', 6 => 'saturday'];

/** key => [group, label, type, default, help] */
function settings_schema(): array
{
    static $schema = null;
    if ($schema !== null) {
        return $schema;
    }
    $schema = [];
    foreach (WEEK_DAYS as $d => $name) {
        $weekend = in_array($d, [5, 6], true);
        $schema["hours.$d.open"] = ['hours', "$name opens", 'time', $weekend ? '10:00' : '16:00', ''];
        $schema["hours.$d.close"] = ['hours', "$name closes", 'time', '02:00', ''];
        $schema["hours.$d.closed"] = ['hours', "Closed on $name", 'checkbox', '0', ''];
    }
    $schema += [
        'contact.whatsapp' => ['contact', 'WhatsApp number', 'phone', '639158085135', 'Numbers only, starting with 63, e.g. 639158085135'],
        'social.facebook' => ['social', 'Facebook page', 'url', 'https://facebook.com/siargaobeachclubph', ''],
        'social.instagram' => ['social', 'Instagram', 'url', 'https://instagram.com/siargaobeachclubph', ''],
        'social.tiktok' => ['social', 'TikTok', 'url', 'https://tiktok.com/@siargaobeachclubph', ''],
        'social.youtube' => ['social', 'YouTube', 'url', 'https://youtube.com/@siargaobeachclubph', ''],
        'social.albums' => ['social', 'Facebook photo albums', 'url', 'https://facebook.com/siargaobeachclubph/photos_albums', ''],
        'map.query' => ['contact', 'Google Maps search', 'text', 'Siargao Beach Club, Tourism Road, General Luna, Siargao, Surigao del Norte, Philippines', 'What Google Maps searches for to place the pin on the Location page'],
        'vip.sunset.max' => ['vip', 'Sunset Lounge — max guests', 'number', '4', ''],
        'vip.champagne.max' => ['vip', 'Champagne Showers — max guests', 'number', '6', ''],
        'vip.island-king.max' => ['vip', 'Island King — max guests', 'number', '10', ''],
        'vip.group.base' => ['vip', 'Big group (above Island King) — starting price ₱', 'number', '15000', ''],
        'vip.group.per_guest' => ['vip', 'Big group — extra per guest ₱', 'number', '1000', ''],
    ];
    foreach (EVENT_DAY_KEYS as $d => $key) {
        $foam = in_array($d, [2, 6], true);
        $schema["event.$key.start"] = ['events', 'Party starts (for the countdown)', 'time', $foam ? '23:00' : '21:00', ''];
        $schema["event.$key.category"] = ['events', 'Filter group on Upcoming Events', 'select:special=Special party|djs=DJ night', in_array($d, [4, 5], true) ? 'djs' : 'special', ''];
    }
    return $schema;
}

function settings_map(): array
{
    static $map = null;
    if ($map === null) {
        $map = array_map(fn($s) => $s[3], settings_schema());
        try {
            foreach (db()->query("SELECT name, value FROM settings WHERE name LIKE 'site.%'") as $row) {
                $key = substr($row['name'], 5);
                if (isset($map[$key])) {
                    $map[$key] = $row['value'];
                }
            }
        } catch (Throwable $e) {
            error_log('SBC settings: database unavailable, using defaults — ' . $e->getMessage());
        }
    }
    return $map;
}

function setting(string $key): string
{
    return settings_map()[$key] ?? '';
}

/** Escaped setting for HTML / attributes. */
function s(string $key): string
{
    return htmlspecialchars(setting($key), ENT_QUOTES, 'UTF-8');
}

/** Setting URL-encoded for use inside a query string (e.g. the Google Maps search). */
function s_q(string $key): string
{
    return htmlspecialchars(urlencode(setting($key)), ENT_QUOTES, 'UTF-8');
}

function time_12h(string $hhmm): string
{
    return date('g:i A', strtotime($hhmm));
}
