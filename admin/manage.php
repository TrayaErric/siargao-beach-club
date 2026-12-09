<?php
// Admin "Manage content" screens: Business Info, Weekly Events, VIP Packages and the editable
// lists (Menu, FAQ, Reviews, Gallery Albums).
declare(strict_types=1);

require_once __DIR__ . '/../includes/content.php'; // text_map(), lists, settings

// ---------------------------------------------------------------- settings

/** Validates and stores settings. $present lists the keys shown in the form (so unticked checkboxes save as 0). */
function save_settings(array $values, array $present, int $adminId): int
{
    $schema = settings_schema();
    $current = settings_map();
    $upsert = db()->prepare('INSERT INTO settings (name, value) VALUES (?, ?) ON DUPLICATE KEY UPDATE value = VALUES(value)');
    $changed = 0;
    foreach ($present as $key) {
        if (!is_string($key) || !isset($schema[$key])) continue;
        [, $label, $type] = $schema[$key];
        $raw = $values[$key] ?? null;
        $value = is_string($raw) ? trim($raw) : '';
        switch (true) {
            case $type === 'checkbox':
                $value = $raw ? '1' : '0';
                break;
            case $type === 'time':
                if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $value)) throw new RuntimeException("“{$label}” needs a time.");
                break;
            case $type === 'number':
                if (!preg_match('/^\d{1,7}$/', $value)) throw new RuntimeException("“{$label}” must be a whole number.");
                break;
            case $type === 'url':
                if ($value !== '' && !preg_match('#^https?://[^\s<>"]+$#i', $value)) throw new RuntimeException("“{$label}” must be a full link starting with https://");
                break;
            case $type === 'phone':
                $value = preg_replace('/\D/', '', $value);
                if (strlen($value) < 8 || strlen($value) > 15) throw new RuntimeException("“{$label}” must be 8–15 digits, e.g. 639158085135.");
                break;
            case str_starts_with($type, 'select:'):
                $options = select_options($type);
                if (!isset($options[$value])) throw new RuntimeException("Please choose a valid “{$label}”.");
                break;
            default:
                $value = mb_substr($value, 0, 300);
        }
        if ($value === ($current[$key] ?? null)) continue;
        $upsert->execute(['site.' . $key, $value]);
        $changed++;
    }
    return $changed;
}

function select_options(string $type): array
{
    $options = [];
    foreach (explode('|', substr($type, 7)) as $pair) {
        [$v, $l] = array_pad(explode('=', $pair, 2), 2, '');
        $options[$v] = $l ?: $v;
    }
    return $options;
}

// ---------------------------------------------------------------- form field helpers

/** An editable website text (from data/texts.json) as a labelled input. Long texts get a box that grows as you type. */
function text_field(string $key, ?string $label = null, string $hint = ''): string
{
    static $overrides = null;
    $overrides ??= text_overrides();
    $t = text_registry()[$key] ?? null;
    if (!$t) return '';
    $value = $overrides[$key]['value'] ?? $t['default'];
    $label = $label ?? $t['label'];
    $name = 'texts[' . e($key) . ']';
    $long = $t['type'] === 'textarea' || mb_strlen($t['default']) > 34;
    $input = $long
        ? '<textarea name="' . $name . '" rows="1" data-autogrow maxlength="' . MAX_TEXT_LENGTH . '">' . e($value) . '</textarea>'
        : '<input name="' . $name . '" value="' . e($value) . '" maxlength="' . MAX_TEXT_LENGTH . '">';
    $edited = isset($overrides[$key]) ? '<span class="field-badge">Edited</span>' : '';
    return '<label class="field' . ($long ? ' field-wide' : '') . '"><span class="field-label">' . e($label) . $edited . '</span>' . $input
        . ($hint ? '<small class="field-hint">' . e($hint) . '</small>' : '') . '</label>';
}

/** A Business Info setting as a labelled input (checkboxes become on/off switches). */
function setting_field(string $key, ?string $label = null): string
{
    $schema = settings_schema()[$key] ?? null;
    if (!$schema) return '';
    [, $defaultLabel, $type, , $help] = $schema;
    $label = $label ?? $defaultLabel;
    $value = setting($key);
    $name = 'settings[' . e($key) . ']';
    $present = '<input type="hidden" name="settings_present[]" value="' . e($key) . '">';
    if ($type === 'checkbox') {
        return $present . switch_html($name, $value === '1', $label);
    }
    $open = '<label class="field' . ($type === 'url' || $type === 'text' ? ' field-wide' : '') . '"><span class="field-label">' . e($label) . '</span>';
    $hint = $help ? '<small class="field-hint">' . e($help) . '</small>' : '';
    if (str_starts_with($type, 'select:')) {
        $opts = '';
        foreach (select_options($type) as $v => $l) {
            $opts .= '<option value="' . e((string) $v) . '"' . ((string) $v === $value ? ' selected' : '') . '>' . e($l) . '</option>';
        }
        return $present . $open . '<select name="' . $name . '">' . $opts . '</select>' . $hint . '</label>';
    }
    $inputType = ['time' => 'time', 'number' => 'number', 'url' => 'url', 'phone' => 'tel'][$type] ?? 'text';
    $affix = $type === 'number' && str_contains($label, '₱') ? '<span class="input-affix">₱</span>' : '';
    $input = '<input type="' . $inputType . '" name="' . $name . '" value="' . e($value) . '"' . ($type === 'number' ? ' min="0" step="1" inputmode="numeric"' : '') . ($type === 'url' ? ' placeholder="https://"' : '') . '>';
    return $present . $open . ($affix ? '<span class="input-group">' . $affix . $input . '</span>' : $input) . $hint . '</label>';
}

/** An on/off switch (a real checkbox underneath, so it works without JavaScript). */
function switch_html(string $name, bool $on, string $label, string $extra = ''): string
{
    return '<label class="switch"' . $extra . '><input type="checkbox" name="' . e($name) . '" value="1"' . ($on ? ' checked' : '') . '>'
        . '<span class="switch-track" aria-hidden="true"></span><span class="switch-label">' . e($label) . '</span></label>';
}

function form_open(string $back): string
{
    return '<form method="post" action="./" class="manage-form" data-unsaved-warning>' . csrf_field()
        . '<input type="hidden" name="action" value="save_info"><input type="hidden" name="back" value="' . e($back) . '">';
}

function save_bar(): string
{
    return '<div class="save-bar"><span class="save-status muted">No unsaved changes</span>'
        . '<button class="btn btn-ghost" type="reset" data-discard hidden>Discard changes</button>'
        . '<button class="btn" type="submit">' . icon('check') . ' Save changes</button></div></form>';
}

/** "Jump to" links for long pages. $sections: id => label */
function page_nav(array $sections): string
{
    $html = '<nav class="page-nav" aria-label="On this page"><span>Jump to</span>';
    foreach ($sections as $id => $label) {
        $html .= '<a href="#' . e($id) . '">' . e($label) . '</a>';
    }
    return $html . '</nav>';
}

/** A settings block: title and explanation on the left, fields on the right. */
function section_open(string $id, string $icon, string $title, string $description = ''): string
{
    return '<section class="settings-section" id="' . e($id) . '"><div class="settings-intro"><h2>' . icon($icon) . ' ' . e($title) . '</h2>'
        . ($description ? '<p>' . e($description) . '</p>' : '') . '</div><div class="settings-card">';
}

function section_close(): string
{
    return '</div></section>';
}

// ---------------------------------------------------------------- list items

function list_item(int $id, string $collection): array
{
    $stmt = db()->prepare('SELECT * FROM content_items WHERE id = ? AND collection = ?');
    $stmt->execute([$id, $collection]);
    $row = $stmt->fetch() ?: fail(404, 'That item no longer exists.');
    $row['data'] = json_decode($row['data'], true) ?: [];
    return $row;
}

/** Validates posted fields for $collection. */
function list_input(string $collection): array
{
    $def = COLLECTIONS[$collection];
    $in = is_array($_POST['item'] ?? null) ? $_POST['item'] : [];
    $data = [];
    foreach ($def['fields'] as $key => $f) {
        $raw = $in[$key] ?? '';
        $value = is_string($raw) ? trim(str_replace(["\r\n", "\r"], "\n", $raw)) : '';
        switch ($f['type']) {
            case 'checkbox':
                $value = $raw ? '1' : '0';
                break;
            case 'select':
                if ($value !== '' && !isset($f['options'][$value])) throw new RuntimeException("Please choose a valid “{$f['label']}”.");
                break;
            case 'number':
                $value = $value === '' ? '' : (string) max(0, (int) $value);
                break;
            case 'url':
                if ($value !== '' && !preg_match('#^https?://[^\s<>"]+$#i', $value)) throw new RuntimeException("“{$f['label']}” must be a full link starting with https://");
                break;
            case 'textarea':
                break;
            default:
                $value = preg_replace('/\s+/', ' ', $value);
        }
        $value = mb_substr($value, 0, $f['max'] ?? 2000);
        if (!empty($f['required']) && $value === '') throw new RuntimeException("Please fill in “{$f['label']}”.");
        $data[$key] = $value;
    }
    return $data;
}

function list_photo(string $collection, int $id, string $anchor): ?string
{
    $file = $_FILES['photo'] ?? [];
    if (empty(COLLECTIONS[$collection]['photo']) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
    if ($file['error'] !== UPLOAD_ERR_OK) throw new RuntimeException(upload_error_message($file['error']));
    if (!is_uploaded_file($file['tmp_name'])) throw new RuntimeException('Invalid upload.');
    if ($file['size'] > MAX_IMAGE_BYTES) throw new RuntimeException('The photo must be 25 MB or smaller.');
    [$w, $h] = COLLECTIONS[$collection]['photo'];
    $relative = UPLOAD_DIR . "/{$collection}-{$id}-" . date('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.jpg';
    process_image($file['tmp_name'], SITE_ROOT . '/' . $relative, $w, $h, 'jpg', 'cover', $anchor);
    return $relative;
}

const MAX_AUDIO_BYTES = 40 * 1024 * 1024; // 40 MB per MP3

/** Saves an uploaded MP3 for a list item (Music). Returns the new path, or null when no file was sent. */
function list_audio(string $collection, int $id): ?string
{
    $file = $_FILES['audio'] ?? [];
    if (empty(COLLECTIONS[$collection]['audio']) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
    if ($file['error'] !== UPLOAD_ERR_OK) throw new RuntimeException(upload_error_message($file['error']));
    if (!is_uploaded_file($file['tmp_name'])) throw new RuntimeException('Invalid upload.');
    if ($file['size'] > MAX_AUDIO_BYTES) throw new RuntimeException('The MP3 must be 40 MB or smaller.');
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!in_array($mime, ['audio/mpeg', 'audio/mp3', 'audio/x-mpeg'], true)) throw new RuntimeException('Please upload an MP3 file.');
    if (!is_dir(SITE_ROOT . '/' . UPLOAD_DIR)) mkdir(SITE_ROOT . '/' . UPLOAD_DIR, 0755, true);
    $relative = UPLOAD_DIR . "/{$collection}-{$id}-" . date('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.mp3';
    if (!move_uploaded_file($file['tmp_name'], SITE_ROOT . '/' . $relative)) throw new RuntimeException('Could not save the MP3. Check that the media/uploads folder is writable.');
    return $relative;
}

// ---------------------------------------------------------------- POST actions

/** Handles Manage-content actions. Returns true when the action was one of ours. */
function handle_manage_action(string $action, int $adminId): bool
{
    if ($action === 'save_info') {
        db()->beginTransaction();
        try {
            $changed = save_texts(is_array($_POST['texts'] ?? null) ? $_POST['texts'] : [], $adminId);
            $changed += save_settings(is_array($_POST['settings'] ?? null) ? $_POST['settings'] : [], (array) ($_POST['settings_present'] ?? []), $adminId);
            db()->commit();
        } catch (Throwable $e) {
            db()->rollBack();
            throw $e;
        }
        flash('ok', $changed ? "Saved {$changed} change" . ($changed > 1 ? 's' : '') . ' — live on the website now.' : 'No changes to save.');
        return true;
    }

    if (!str_starts_with($action, 'list_')) return false;
    $collection = (string) ($_POST['collection'] ?? '');
    if (!isset(COLLECTIONS[$collection])) fail(400, 'Unknown list.');
    $def = COLLECTIONS[$collection];
    $id = (int) ($_POST['id'] ?? 0);
    $anchor = in_array($_POST['anchor'] ?? '', ['top', 'center', 'bottom'], true) ? $_POST['anchor'] : 'center';
    $name = ucfirst($def['singular']);

    switch ($action) {
        case 'list_add':
            $data = list_input($collection);
            if (!empty($def['audio']) && (($_FILES['audio']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE)) {
                throw new RuntimeException('Please choose the MP3 file for this track.');
            }
            $order = (int) db()->query('SELECT COALESCE(MAX(sort_order), 0) + 10 FROM content_items WHERE collection = ' . db()->quote($collection))->fetchColumn();
            db()->prepare('INSERT INTO content_items (collection, data, sort_order) VALUES (?, ?, ?)')->execute([$collection, json_encode($data, JSON_UNESCAPED_UNICODE), $order]);
            $newId = (int) db()->lastInsertId();
            if ($photo = list_photo($collection, $newId, $anchor) ?? list_audio($collection, $newId)) {
                db()->prepare('UPDATE content_items SET photo_file = ? WHERE id = ?')->execute([$photo, $newId]);
            }
            flash('ok', "{$name} added — live on the website now.");
            return true;

        case 'list_save':
            list_item($id, $collection);
            $data = list_input($collection);
            db()->prepare('UPDATE content_items SET data = ? WHERE id = ?')->execute([json_encode($data, JSON_UNESCAPED_UNICODE), $id]);
            if ($photo = list_photo($collection, $id, $anchor) ?? list_audio($collection, $id)) {
                db()->prepare('UPDATE content_items SET photo_file = ? WHERE id = ?')->execute([$photo, $id]);
            }
            flash('ok', "{$name} saved.");
            return true;

        case 'list_toggle':
            $item = list_item($id, $collection);
            $show = !$item['is_active'];
            db()->prepare("UPDATE content_items SET is_active = ?, source = 'admin' WHERE id = ?")->execute([$show ? 1 : 0, $id]);
            if ($show && !empty($item['data']['sample'])) {
                // Showing a sample review means the owner confirmed it is real
                unset($item['data']['sample']);
                db()->prepare('UPDATE content_items SET data = ? WHERE id = ?')->execute([json_encode($item['data'], JSON_UNESCAPED_UNICODE), $id]);
            }
            flash('ok', $item['source'] === 'public' && $show ? 'Review approved — it is now on the website.' : ($show ? "{$name} is now shown on the website." : "{$name} hidden from the website."));
            return true;

        case 'list_delete':
            list_item($id, $collection);
            db()->prepare('DELETE FROM content_items WHERE id = ?')->execute([$id]);
            flash('ok', "{$name} deleted.");
            return true;

        case 'list_move':
            $item = list_item($id, $collection);
            $dir = ($_POST['dir'] ?? '') === 'up' ? -1 : 1;
            $rows = db()->prepare('SELECT id, data FROM content_items WHERE collection = ? ORDER BY sort_order, id');
            $rows->execute([$collection]);
            $ids = [];
            $groupBy = $def['group_by'] ?? null;
            $myGroup = $groupBy ? ($item['data'][$groupBy] ?? '') : null;
            foreach ($rows as $r) {
                // Only move within the same group (e.g. menu category)
                if ($groupBy && ((json_decode($r['data'], true)[$groupBy] ?? '') !== $myGroup)) continue;
                $ids[] = (int) $r['id'];
            }
            $pos = array_search($id, $ids, true);
            $swap = $pos === false ? null : ($ids[$pos + $dir] ?? null);
            if ($swap !== null) {
                [$ids[$pos], $ids[$pos + $dir]] = [$ids[$pos + $dir], $ids[$pos]];
                // Re-number the whole collection keeping other groups' relative order
                $all = db()->prepare('SELECT id FROM content_items WHERE collection = ? ORDER BY sort_order, id');
                $all->execute([$collection]);
                $order = array_map('intval', $all->fetchAll(PDO::FETCH_COLUMN));
                $slots = array_values(array_filter($order, fn($x) => in_array($x, $ids, true)));
                $map = array_combine($slots, $ids);
                $update = db()->prepare('UPDATE content_items SET sort_order = ? WHERE id = ?');
                foreach ($order as $i => $x) {
                    $update->execute([($i + 1) * 10, $map[$x] ?? $x]);
                }
            }
            return true;
    }
    fail(400, 'Unknown action.');
}

// ---------------------------------------------------------------- views

function render_info_view(string $back): void
{
    // A small heading inside a section card; the first one in a card has no divider above it
    $sub = fn(string $title, string $note = '', bool $first = false) => '<div class="info-sub' . ($first ? ' is-first' : '') . '"><h3>' . e($title) . '</h3>'
        . ($note ? '<p>' . e($note) . '</p>' : '') . '</div>';

    echo form_open($back);
    echo page_nav(['hours' => 'Opening hours', 'contact' => 'Contact', 'social' => 'Social media', 'footer' => 'Footer', 'rating' => 'Rating', 'privacy' => 'Privacy Policy']);

    echo section_open('hours', 'clock', 'Opening hours', 'Runs the live “Open now / Closed now” badge on the website (Philippine time). A closing time earlier than the opening time means after midnight, e.g. 4:00 PM to 2:00 AM.');
    echo '<div class="hours-table">';
    foreach (WEEK_DAYS as $d => $name) {
        echo '<div class="hours-row" data-hours-row>'
            . '<b class="hours-day">' . e($name) . '</b>'
            . '<div class="hours-times">' . setting_field("hours.$d.open", 'Opens') . '<span class="hours-dash">to</span>' . setting_field("hours.$d.close", 'Closes') . '</div>'
            . '<div class="hours-closed">' . setting_field("hours.$d.closed", 'Closed') . '</div>'
            . '</div>';
    }
    echo '</div>';
    echo $sub('Hours summary on the Specials page', 'The short version of the hours above, written the way guests read it.');
    echo '<div class="field-grid pairs">'
        . text_field('hours.weekdays.days', 'Weekday days', 'e.g. Sun–Thu') . text_field('hours.weekdays.time', 'Weekday hours', 'e.g. 4:00 PM til 2:00 AM')
        . text_field('hours.weekend.days', 'Weekend days', 'e.g. Fri–Sat') . text_field('hours.weekend.time', 'Weekend hours', 'e.g. 10:00 AM til 2:00 AM')
        . '</div>';
    echo section_close();

    echo section_open('contact', 'phone', 'Contact', 'How guests reach you. Shown in the footer of every page and on the Location page.');
    echo $sub('Phone & email', '', true);
    echo '<div class="field-grid pairs">'
        . text_field('contact.phone', 'Phone number', 'Guests can tap it to call you')
        . setting_field('contact.whatsapp', 'WhatsApp number')
        . text_field('contact.email', 'Email address')
        . '</div>';
    echo $sub('Address');
    echo '<div class="field-grid">'
        . text_field('contact.address', 'Address in the footer', 'Press Enter to start a new line')
        . text_field('contact.address-line', 'Address on the Location page', 'Written on one line')
        . '</div>';
    echo $sub('Location page & map');
    echo '<div class="field-grid">'
        . text_field('location.intro', 'Intro sentence')
        . text_field('contact.directions', 'How to get here')
        . setting_field('map.query', 'Google Maps search')
        . '</div>';
    echo section_close();

    echo section_open('social', 'link', 'Social media', 'The social icons in the footer and the social feed. Open your page in the browser and copy the full link.');
    echo '<div class="field-grid pairs">' . setting_field('social.facebook', 'Facebook') . setting_field('social.instagram', 'Instagram')
        . setting_field('social.tiktok', 'TikTok') . setting_field('social.youtube', 'YouTube') . '</div>';
    echo $sub('Photo albums', 'Where the “View All Facebook Albums” button on the Gallery page goes.');
    echo '<div class="field-grid">' . setting_field('social.albums', 'Facebook photo albums link') . '</div>';
    echo section_close();

    echo section_open('footer', 'store', 'Footer', 'The short texts at the bottom of every page.');
    echo '<div class="field-grid">'
        . text_field('footer.tagline', 'Tagline', 'One sentence under the logo')
        . text_field('footer.services', 'Services', 'Separate each one with •')
        . text_field('footer.newsletter', 'Newsletter heading', 'Shown above the email sign-up box')
        . '</div>';
    echo section_close();

    echo section_open('rating', 'star', 'Rating', 'The score shown at the top of the Reviews page. Use your real numbers, e.g. from Google.');
    echo '<div class="field-grid pairs">'
        . text_field('reviews.rating', 'Average rating', 'Out of 5, e.g. 4.8')
        . text_field('reviews.count', 'Number of reviews', 'e.g. 120+')
        . '</div>';
    echo section_close();

    echo section_open('privacy', 'help', 'Privacy Policy', 'Opens when visitors click “Privacy Policy” in the footer or on a form. An introduction, then four short sections.');
    echo '<div class="field-grid">' . text_field('privacy.intro', 'Introduction') . '</div>';
    foreach ([['collect', 1], ['use', 2], ['third', 3], ['rights', 4]] as [$k, $n]) {
        echo '<div class="rule-card"><span class="rule-num">' . $n . '</span><div class="rule-fields stacked">'
            . text_field("privacy.$k-title", 'Section title') . text_field("privacy.$k-text", 'Paragraph', $k === 'rights' ? 'Your email address is added at the end automatically' : '')
            . '</div></div>';
    }
    echo section_close();
    echo save_bar();
}

function render_events_view(string $back): void
{
    echo form_open($back);
    $slots = array_filter(all_slots(), fn($s) => str_starts_with($s['id'], 'event-cards-'));
    ?>
      <p class="lead">One party per night. The name and times appear on the Homepage, Upcoming Events and in the booking form. The <b>start time</b> runs the “Next party” countdown.</p>
      <div class="event-grid">
        <?php foreach (WEEK_DAYS as $d => $dayName):
            $key = EVENT_DAY_KEYS[$d];
            $slot = null;
            foreach ($slots as $s) if ($s['link_group'] && str_starts_with($s['link_group'], $key)) $slot = $s;
        ?>
          <section class="event-card settings-card">
            <div class="event-card-head">
              <?php if ($slot): ?><img src="../<?= e(slot_file($slot)) ?>" alt="" class="event-thumb"><?php endif; ?>
              <div class="event-card-title"><p class="eyebrow"><?= e($dayName) ?></p><h2><?= e(text_map()["event.$key.title"] ?? '') ?></h2></div>
              <?php if ($slot): ?><a class="btn btn-ghost btn-sm" href="./?view=page&amp;p=upcoming-events#slot-<?= e($slot['id']) ?>" title="Change photo"><?= icon('image') ?></a><?php endif; ?>
            </div>
            <div class="field-grid">
              <?= text_field("event.$key.title", 'Party name') ?>
              <?= text_field("event.$key.desc", 'Short description') ?>
              <?= text_field("event.$key.when", 'Day & time text', 'e.g. Tuesday · Foam at 11:00 PM') ?>
            </div>
            <div class="field-grid cols-2">
              <?= setting_field("event.$key.start", 'Start time') ?>
              <?= setting_field("event.$key.category", 'Filter') ?>
            </div>
          </section>
        <?php endforeach; ?>
      </div>
    <?php
    echo section_open('door-fee', 'tag', 'Note under the events', 'Shown below the list on the Upcoming Events and Specials pages.');
    echo '<div class="field-grid">' . text_field('note.door-fee', 'Note') . '</div>';
    echo section_close();
    echo save_bar();
}

function render_vip_view(string $back): void
{
    echo form_open($back);
    echo page_nav(['packages' => 'Packages', 'groups' => 'Bigger groups', 'vip-terms' => 'VIP Table Terms']);
    $packages = ['sunset' => 'Sunset Lounge', 'champagne' => 'Champagne Showers', 'island-king' => 'Island King'];
    ?>
      <p class="lead" id="packages">Prices and details for VIP tables. They update the Private Bookings page, the Menu page, the booking form, the VIP Terms and the price estimator.</p>
      <div class="event-grid">
        <?php foreach ($packages as $key => $label): ?>
          <section class="event-card settings-card">
            <div class="event-card-head"><span class="page-icon"><?= icon('crown') ?></span><div class="event-card-title"><p class="eyebrow">VIP package</p><h2><?= e(text_map()["package.$key.name"] ?? $label) ?></h2></div></div>
            <div class="field-grid cols-2">
              <?= text_field("package.$key.price", 'Price', 'e.g. ₱6,500') ?>
              <?= setting_field("vip.$key.max", 'Max guests') ?>
            </div>
            <div class="field-grid">
              <?= text_field("package.$key.name", 'Name') ?>
              <?= $key === 'island-king' ? text_field('package.island-king.menu-name', 'Short name (Menu page & VIP Terms)') : '' ?>
              <?= text_field("package.$key.details", 'Details — Private Bookings page') ?>
              <?= text_field("package.$key.menu-details", 'Details — Menu page') ?>
            </div>
          </section>
        <?php endforeach; ?>
      </div>
    <?php
    echo section_open('groups', 'user', 'Bigger groups', 'The price estimator uses this when there are more guests than the largest package.');
    echo '<div class="field-grid cols-2">' . setting_field('vip.group.base', 'Starting price ₱') . setting_field('vip.group.per_guest', 'Extra per guest ₱') . '</div>'
        . '<h3 class="settings-sub">Homepage “VIP Bottle Packages” card</h3><div class="field-grid cols-2">'
        . text_field('special.vip-packages.kicker', 'Small label', 'e.g. From ₱3,500') . text_field('special.vip-packages.short', 'Text') . '</div>';
    echo section_close();

    echo section_open('vip-terms', 'crown', 'VIP Table Terms', 'Shown in the “VIP Terms” popup. The minimum spend rule lists the package names and prices above automatically.');
    $rules = [['deposit-label', 'deposit'], ['deductible-label', 'deductible'], ['cancel-label', 'cancel'], ['min-label', 'min-note'], ['id-label', 'id'], ['rules-label', 'rules']];
    foreach ($rules as $i => [$labelKey, $textKey]) {
        echo '<div class="rule-card"><span class="rule-num">' . ($i + 1) . '</span><div class="rule-fields">'
            . text_field("vip-terms.$labelKey", 'Heading')
            . text_field("vip-terms.$textKey", $textKey === 'min-note' ? 'Text after the prices' : 'Text')
            . '</div></div>';
    }
    echo section_close();
    echo save_bar();
}

/** One input for a list field. */
function list_field_html(string $key, array $f, array $data): string
{
    $name = 'item[' . e($key) . ']';
    $value = (string) ($data[$key] ?? '');
    $ph = isset($f['placeholder']) ? ' placeholder="' . e($f['placeholder']) . '"' : '';
    $required = !empty($f['required']);
    $req = $required ? ' required' : '';
    $max = isset($f['max']) ? ' maxlength="' . (int) $f['max'] . '"' : '';
    $wide = in_array($f['type'], ['textarea', 'url'], true) || !empty($f['wide']) || ($f['max'] ?? 0) >= 120;
    $label = '<span class="field-label">' . e($f['label']) . ($required ? ' <span class="req" title="Required">*</span>' : '') . '</span>';
    $open = '<label class="field' . ($wide ? ' field-wide' : '') . '">' . $label;
    switch ($f['type']) {
        case 'textarea':
            return $open . '<textarea name="' . $name . '" rows="3" data-autogrow' . $max . $req . $ph . '>' . e($value) . '</textarea></label>';
        case 'select':
            $opts = $required ? '' : '<option value="">—</option>';
            foreach ($f['options'] as $v => $l) $opts .= '<option value="' . e((string) $v) . '"' . ((string) $v === $value ? ' selected' : '') . '>' . e($l) . '</option>';
            return $open . '<select name="' . $name . '"' . $req . '>' . $opts . '</select></label>';
        case 'checkbox':
            return '<div class="field field-wide">' . switch_html('item[' . $key . ']', $value === '1', $f['label']) . '</div>';
        case 'number':
            return $open . '<input type="number" min="0" inputmode="numeric" name="' . $name . '" value="' . e($value) . '"' . $req . $ph . '></label>';
        case 'url':
            return $open . '<input type="url" name="' . $name . '" value="' . e($value) . '"' . $max . $req . ($ph ?: ' placeholder="https://"') . '></label>';
        default:
            return $open . '<input name="' . $name . '" value="' . e($value) . '"' . $max . $req . $ph . '></label>';
    }
}

function list_form_fields(string $collection, ?array $item = null): string
{
    $def = COLLECTIONS[$collection];
    $html = '<div class="field-grid cols-2">';
    foreach ($def['fields'] as $key => $f) $html .= list_field_html($key, $f, $item['data'] ?? []);
    if (!empty($def['audio'])) {
        if (!empty($item['photo_file'])) {
            $html .= '<div class="field field-wide"><span class="field-label">Current track</span><audio controls preload="none" src="../' . e($item['photo_file']) . '" class="audio-preview"></audio></div>';
        }
        $html .= '<div class="field field-wide"><span class="field-label">MP3 file' . ($item ? '' : ' <span class="req">*</span>') . '</span><label class="file file-drop"><input type="file" name="audio" accept="audio/mpeg,.mp3">'
            . icon('upload') . '<span>' . ($item ? 'Choose a new MP3' : 'Choose an MP3') . '</span><small>MP3 · up to 40 MB</small></label></div>';
    }
    if (!empty($def['photo'])) {
        [$w, $h] = $def['photo'];
        $html .= '<div class="field field-wide"><span class="field-label">Photo</span><label class="file file-drop"><input type="file" name="photo" accept="image/jpeg,image/png,image/webp">'
            . icon('upload') . '<span>' . ($item ? 'Choose a new photo' : 'Choose a photo') . '</span><small>JPG, PNG or WEBP · cropped to ' . $w . ' × ' . $h . ' automatically</small></label></div>';
    }
    return $html . '</div>';
}

function render_list_view(string $collection, string $back): void
{
    $def = COLLECTIONS[$collection];
    $items = list_items($collection, false);
    $filter = ($_GET['filter'] ?? '') === 'pending' ? 'pending' : '';
    $pending = array_filter($items, fn($i) => $i['source'] === 'public' && !$i['is_active']);
    if ($filter === 'pending') $items = $pending;
    $csrf = csrf_field();
    $hidden = fn(int $id) => $csrf . '<input type="hidden" name="collection" value="' . e($collection) . '"><input type="hidden" name="id" value="' . $id . '"><input type="hidden" name="back" value="' . e($back) . '">';
    ?>
      <div class="toolbar">
        <p><?= e($def['intro']) ?></p>
        <input id="search" type="search" placeholder="Search…" aria-label="Search">
      </div>

      <?php if ($collection === 'reviews'): ?>
        <nav class="tabs" aria-label="Filter">
          <a href="./?view=list&amp;c=reviews" class="tab <?= $filter ? '' : 'is-active' ?>">All <b><?= count(list_items('reviews', false)) ?></b></a>
          <a href="./?view=list&amp;c=reviews&amp;filter=pending" class="tab <?= $filter ? 'is-active' : '' ?>">Waiting for approval <b class="<?= $pending ? 'b-alert' : '' ?>"><?= count($pending) ?></b></a>
        </nav>
      <?php endif; ?>

      <details class="add-item"<?= $items ? '' : ' open' ?>>
        <summary class="btn"><?= icon('plus') ?> Add <?= e($def['singular']) ?></summary>
        <div class="modal-backdrop" data-close-details></div>
        <form method="post" action="./" enctype="multipart/form-data" class="add-item-form settings-card" role="dialog" aria-modal="true" aria-label="New <?= e($def['singular']) ?>">
          <div class="form-head"><span class="page-icon"><?= icon($def['icon']) ?></span><div><h3>New <?= e($def['singular']) ?></h3><p>Fields marked <span class="req">*</span> are required.</p></div><button type="button" class="icon-btn modal-x" data-close-details aria-label="Close"><?= icon('x') ?></button></div>
          <?= $csrf ?>
          <input type="hidden" name="action" value="list_add">
          <input type="hidden" name="collection" value="<?= e($collection) ?>">
          <input type="hidden" name="back" value="<?= e($back) ?>">
          <?= list_form_fields($collection) ?>
          <div class="form-actions"><button type="button" class="btn btn-ghost" data-close-details>Cancel</button><button class="btn"><?= icon('plus') ?> Add <?= e($def['singular']) ?></button></div>
        </form>
      </details>

      <?php if (!$items): ?>
        <p class="empty-state"><?= $filter ? 'No reviews are waiting for approval.' : 'Nothing here yet — add the first one above.' ?></p>
      <?php endif; ?>

      <?php
      $groups = [];
      foreach ($items as $it) $groups[isset($def['group_by']) ? ($def['fields'][$def['group_by']]['options'][$it['data'][$def['group_by']] ?? ''] ?? 'Other') : ''][] = $it;
      foreach ($groups as $groupName => $groupItems):
      ?>
        <?php if ($groupName !== ''): ?><h2 class="section-h"><?= e($groupName) ?> <small><?= count($groupItems) ?></small></h2><?php endif; ?>
        <div class="item-list group">
          <?php foreach ($groupItems as $idx => $it):
              $d = $it['data'];
              $isPending = $it['source'] === 'public' && !$it['is_active'];
              $subtitle = implode(' · ', array_filter(array_map(fn($k) => $k === 'photo_count' && ($d[$k] ?? '') !== '' ? $d[$k] . ' photos' : ($d[$k] ?? ''), $def['subtitle'])));
          ?>
            <details id="item-<?= (int) $it['id'] ?>" class="card list-item<?= $it['is_active'] ? '' : ' is-off' ?><?= $isPending ? ' is-pending' : '' ?>" data-search="<?= e(mb_strtolower(implode(' ', array_map('strval', $d)))) ?>">
              <summary class="list-row">
                <?php if (!empty($def['photo'])): ?><img src="../<?= e($it['photo_file'] ?: 'media/logo.png') ?>" alt="" class="list-thumb"><?php endif; ?>
                <?php if (!empty($def['audio'])): ?><span class="page-icon"><?= icon('headphones') ?></span><?php endif; ?>
                <span class="list-main">
                  <b><?= e($d[$def['title']] ?? '(untitled)') ?></b>
                  <small><?php if ($collection === 'reviews'): ?><span class="stars"><?= str_repeat('★', (int) ($d['rating'] ?? 0)) ?></span> <?php endif; ?><?= e($subtitle) ?></small>
                  <?php if ($collection === 'reviews' && !empty($d['comment'])): ?><span class="list-quote">“<?= e(mb_strimwidth($d['comment'], 0, 140, '…')) ?>”</span><?php endif; ?>
                </span>
                <span class="list-status">
                  <?php if (!empty($d['sample'])): ?><span class="pill pill-warn" title="From the old website — show it only if it is a real review">Sample · check first</span><?php endif; ?>
                  <?php if ($isPending): ?><span class="pill pill-warn">Waiting for approval</span>
                  <?php elseif (!$it['is_active']): ?><span class="pill pill-muted">Hidden</span><?php endif; ?>
                  <?php if (!empty($def['price']) && !empty($d[$def['price']])): ?><span class="price"><?= e($d[$def['price']]) ?></span><?php endif; ?>
                </span>
                <span class="list-edit"><?= icon('pencil') ?> <span class="hide-sm">Edit</span></span>
              </summary>
              <div class="list-body">
                <form method="post" action="./" enctype="multipart/form-data">
                  <?= $hidden((int) $it['id']) ?>
                  <?= list_form_fields($collection, $it) ?>
                  <div class="list-actions">
                    <button class="btn" name="action" value="list_save"><?= icon('check') ?> Save</button>
                    <button class="btn btn-ghost" name="action" value="list_toggle" formnovalidate><?= $isPending ? icon('check') . ' Approve &amp; publish' : ($it['is_active'] ? icon('eye-off') . ' Hide' : icon('eye') . ' Show') ?></button>
                    <span class="spacer"></span>
                    <button class="btn btn-ghost btn-sm" name="action" value="list_move" formnovalidate data-dir="up" title="Move up" <?= $idx === 0 ? 'disabled' : '' ?>><?= icon('arrow-up') ?></button>
                    <button class="btn btn-ghost btn-sm" name="action" value="list_move" formnovalidate data-dir="down" title="Move down" <?= $idx === count($groupItems) - 1 ? 'disabled' : '' ?>><?= icon('arrow-down') ?></button>
                    <input type="hidden" name="dir" value="">
                    <button class="btn btn-ghost btn-sm btn-danger" name="action" value="list_delete" formnovalidate data-confirm="Delete this <?= e($def['singular']) ?>? This cannot be undone."><?= icon('trash') ?> <span class="hide-sm">Delete</span></button>
                  </div>
                </form>
              </div>
            </details>
          <?php endforeach; ?>
        </div>
      <?php endforeach; ?>
      <p class="empty muted" hidden>Nothing matches your search.</p>
    <?php
}
