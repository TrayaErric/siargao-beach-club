<?php
// Admin → DJ Lineup: manage DJs (name, genre, photo) and the weekly schedule of DJ sets.
declare(strict_types=1);

require_once __DIR__ . '/../includes/djs.php';

const DJ_PHOTO_W = 900;
const DJ_PHOTO_H = 1200;
const DJ_STAGES = ['Main Stage', 'Red Bar'];

function dj_clean(string $value, int $max): string
{
    return mb_substr(trim(preg_replace('/\s+/', ' ', $value)), 0, $max);
}

function dj_valid_time(string $t): ?string
{
    return preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $t) ? $t : null;
}

/** Saves an uploaded DJ photo, cropped to 900×1200. Returns the new path, or null when no file was sent. */
function dj_store_photo(int $djId, array $file, string $anchor): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException(upload_error_message($file['error']));
    }
    if (!is_uploaded_file($file['tmp_name'])) {
        throw new RuntimeException('Invalid upload.');
    }
    if ($file['size'] > MAX_IMAGE_BYTES) {
        throw new RuntimeException('The photo must be 25 MB or smaller.');
    }
    $relative = UPLOAD_DIR . "/dj-{$djId}-" . date('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.jpg';
    process_image($file['tmp_name'], SITE_ROOT . '/' . $relative, DJ_PHOTO_W, DJ_PHOTO_H, 'jpg', 'cover', $anchor);
    return $relative;
}

/** Throws when the set overlaps another set on the same night and stage. */
function dj_check_overlap(int $day, string $start, string $end, string $stage, int $ignoreId = 0): void
{
    $s = dj_night_minutes($start);
    $e = dj_night_minutes($end);
    if ($e <= $s) $e += 1440;
    $stmt = db()->prepare('SELECT s.id, s.start_time, s.end_time, d.name FROM dj_sets s JOIN djs d ON d.id = s.dj_id WHERE s.day_of_week = ? AND s.stage = ? AND s.id <> ?');
    $stmt->execute([$day, $stage, $ignoreId]);
    foreach ($stmt as $o) {
        $os = dj_night_minutes($o['start_time']);
        $oe = dj_night_minutes($o['end_time']);
        if ($oe <= $os) $oe += 1440;
        if ($s < $oe && $os < $e) {
            throw new RuntimeException(sprintf('That time overlaps %s on %s (%s – %s, %s). Change the time or the stage.',
                $o['name'], DJ_DAYS[$day], dj_time_label($o['start_time']), dj_time_label($o['end_time']), $stage));
        }
    }
}

/** Reads and validates the set fields from $_POST. */
function dj_set_input(): array
{
    $djId = (int) ($_POST['dj_id'] ?? 0);
    $exists = db()->prepare('SELECT 1 FROM djs WHERE id = ?');
    $exists->execute([$djId]);
    if (!$exists->fetchColumn()) {
        throw new RuntimeException('Please choose a DJ.');
    }
    $start = dj_valid_time((string) ($_POST['start_time'] ?? ''));
    $end = dj_valid_time((string) ($_POST['end_time'] ?? ''));
    if (!$start || !$end) {
        throw new RuntimeException('Please enter a start and end time.');
    }
    if ($start === $end) {
        throw new RuntimeException('The end time must be different from the start time.');
    }
    $stage = dj_clean((string) ($_POST['stage'] ?? ''), 40) ?: 'Main Stage';
    $note = dj_clean((string) ($_POST['note'] ?? ''), 120);
    return [$djId, $start, $end, $stage, $note];
}

/** Handles DJ Lineup POST actions. Returns true when the action was one of ours. */
function handle_dj_action(string $action, int $adminId): bool
{
    $anchor = in_array($_POST['anchor'] ?? '', ['top', 'center', 'bottom'], true) ? $_POST['anchor'] : 'top';
    $id = (int) ($_POST['id'] ?? 0);

    switch ($action) {
        case 'add_dj':
            $name = dj_clean((string) ($_POST['name'] ?? ''), 80);
            if ($name === '') throw new RuntimeException('Please enter the DJ name.');
            $order = (int) db()->query('SELECT COALESCE(MAX(sort_order), 0) + 1 FROM djs')->fetchColumn();
            db()->prepare('INSERT INTO djs (name, genre, sort_order) VALUES (?, ?, ?)')->execute([$name, dj_clean((string) ($_POST['genre'] ?? ''), 120), $order]);
            $newId = (int) db()->lastInsertId();
            if ($photo = dj_store_photo($newId, $_FILES['photo'] ?? [], $anchor)) {
                db()->prepare('UPDATE djs SET photo_file = ? WHERE id = ?')->execute([$photo, $newId]);
            }
            flash('ok', "“{$name}” added. Now add their sets in the Schedule tab.");
            return true;

        case 'update_dj':
            $name = dj_clean((string) ($_POST['name'] ?? ''), 80);
            if ($name === '') throw new RuntimeException('The DJ name cannot be empty.');
            db()->prepare('UPDATE djs SET name = ?, genre = ?, is_active = ? WHERE id = ?')
                ->execute([$name, dj_clean((string) ($_POST['genre'] ?? ''), 120), isset($_POST['is_active']) ? 1 : 0, $id]);
            if ($photo = dj_store_photo($id, $_FILES['photo'] ?? [], $anchor)) {
                db()->prepare('UPDATE djs SET photo_file = ? WHERE id = ?')->execute([$photo, $id]);
            }
            // Focus point picked on the photo ("x y" in %); empty = website default
            $focus = preg_match('/^(\d{1,3}) (\d{1,3})$/', (string) ($_POST['photo_focus'] ?? ''), $fm) && $fm[1] <= 100 && $fm[2] <= 100 ? "{$fm[1]} {$fm[2]}" : null;
            db()->prepare('UPDATE djs SET photo_focus = ? WHERE id = ?')->execute([$focus, $id]);
            flash('ok', "“{$name}” saved.");
            return true;

        case 'delete_dj':
            db()->prepare('DELETE FROM djs WHERE id = ?')->execute([$id]);
            flash('ok', 'DJ deleted (and their sets removed from the schedule).');
            return true;

        case 'add_set':
            [$djId, $start, $end, $stage, $note] = dj_set_input();
            $days = array_values(array_unique(array_filter(array_map('intval', (array) ($_POST['days'] ?? [])), fn($d) => $d >= 0 && $d <= 6)));
            if (!$days) throw new RuntimeException('Pick at least one night.');
            foreach ($days as $day) dj_check_overlap($day, $start, $end, $stage);
            $insert = db()->prepare('INSERT INTO dj_sets (dj_id, day_of_week, start_time, end_time, stage, note) VALUES (?, ?, ?, ?, ?, ?)');
            foreach ($days as $day) $insert->execute([$djId, $day, $start, $end, $stage, $note]);
            flash('ok', count($days) > 1 ? 'Set added to ' . count($days) . ' nights.' : 'Set added to the schedule.');
            return true;

        case 'update_set':
            [$djId, $start, $end, $stage, $note] = dj_set_input();
            $day = (int) ($_POST['day'] ?? -1);
            if ($day < 0 || $day > 6) throw new RuntimeException('Invalid night.');
            dj_check_overlap($day, $start, $end, $stage, $id);
            db()->prepare('UPDATE dj_sets SET dj_id = ?, day_of_week = ?, start_time = ?, end_time = ?, stage = ?, note = ? WHERE id = ?')
                ->execute([$djId, $day, $start, $end, $stage, $note, $id]);
            flash('ok', 'Set saved.');
            return true;

        case 'delete_set':
            db()->prepare('DELETE FROM dj_sets WHERE id = ?')->execute([$id]);
            flash('ok', 'Set removed from the schedule.');
            return true;
    }
    return false;
}

function render_djs_view(string $back): void
{
    $tab = ($_GET['tab'] ?? '') === 'djs' ? 'djs' : 'schedule';
    [$tonight, $nowMin] = dj_now();
    $day = isset($_GET['day']) && ctype_digit((string) $_GET['day']) && (int) $_GET['day'] <= 6 ? (int) $_GET['day'] : $tonight;
    $djs = db()->query('SELECT d.*, (SELECT COUNT(*) FROM dj_sets s WHERE s.dj_id = d.id) AS set_count FROM djs d ORDER BY d.is_active DESC, d.sort_order, d.name')->fetchAll();
    $counts = array_fill(0, 7, 0);
    foreach (db()->query('SELECT day_of_week, COUNT(*) c FROM dj_sets GROUP BY day_of_week') as $r) $counts[(int) $r['day_of_week']] = (int) $r['c'];
    $csrf = csrf_field();
    ?>
      <nav class="tabs" aria-label="DJ Lineup">
        <a href="./?view=djs" class="tab <?= $tab === 'schedule' ? 'is-active' : '' ?>"><?= icon('calendar') ?> Schedule <b><?= array_sum($counts) ?></b></a>
        <a href="./?view=djs&amp;tab=djs" class="tab <?= $tab === 'djs' ? 'is-active' : '' ?>"><?= icon('headphones') ?> DJs <b><?= count($djs) ?></b></a>
      </nav>
      <datalist id="stages"><?php foreach (DJ_STAGES as $s): ?><option value="<?= e($s) ?>"><?php endforeach; ?></datalist>

  <?php if ($tab === 'schedule'):
      $stmt = db()->prepare('SELECT s.*, d.name, d.photo_file, d.is_active FROM dj_sets s JOIN djs d ON d.id = s.dj_id WHERE s.day_of_week = ?');
      $stmt->execute([$day]);
      $sets = $stmt->fetchAll();
      usort($sets, fn($a, $b) => [dj_night_minutes($a['start_time']), $a['stage']] <=> [dj_night_minutes($b['start_time']), $b['stage']]);
      $djOptions = function (int $selected = 0) use ($djs): string {
          $html = '';
          foreach ($djs as $d) {
              $html .= '<option value="' . (int) $d['id'] . '"' . ((int) $d['id'] === $selected ? ' selected' : '') . '>' . e($d['name']) . ($d['is_active'] ? '' : ' (hidden)') . '</option>';
          }
          return $html;
      };
  ?>
      <p class="muted">Pick a night, then add who plays and when. The website shows <b>who is on the decks right now</b> using Philippine time. Times after midnight (e.g. <b>12:30 AM</b>) count as the same night.</p>

      <nav class="day-chips" aria-label="Night">
        <?php foreach (DJ_DAYS as $d => $name): ?>
          <a href="./?view=djs&amp;day=<?= $d ?>" class="day-chip <?= $d === $day ? 'is-active' : '' ?>">
            <b><?= substr($name, 0, 3) ?></b><small><?= $d === $tonight ? 'Tonight' : $counts[$d] . ' set' . ($counts[$d] === 1 ? '' : 's') ?></small>
          </a>
        <?php endforeach; ?>
      </nav>

      <div class="list-head">
        <h2 class="section-h"><?= e(DJ_DAYS[$day]) ?> night <small><?= count($sets) ?> set<?= count($sets) === 1 ? '' : 's' ?></small></h2>
        <?php if ($djs): ?>
          <details class="add-item">
            <summary class="btn"><?= icon('plus') ?> Add a set</summary>
            <div class="modal-backdrop" data-close-details></div>
            <form method="post" action="./" class="add-item-form settings-card" role="dialog" aria-modal="true" aria-label="Add a DJ set">
              <?= $csrf ?>
              <input type="hidden" name="action" value="add_set">
              <input type="hidden" name="back" value="<?= e($back) ?>">
              <div class="form-head"><span class="page-icon"><?= icon('headphones') ?></span><div><h3>Add a DJ set</h3><p>Choose the DJ, the time and the nights they play.</p></div><button type="button" class="icon-btn modal-x" data-close-details aria-label="Close"><?= icon('x') ?></button></div>
              <div class="field-grid cols-2">
                <label class="field field-wide"><span class="field-label">DJ <span class="req">*</span></span><select name="dj_id" required><option value="">Choose a DJ…</option><?= $djOptions() ?></select></label>
                <label class="field"><span class="field-label">Starts <span class="req">*</span></span><input type="time" name="start_time" value="21:00" required></label>
                <label class="field"><span class="field-label">Ends <span class="req">*</span></span><input type="time" name="end_time" value="23:00" required></label>
                <label class="field"><span class="field-label">Stage</span><input name="stage" list="stages" value="Main Stage" maxlength="40"></label>
                <label class="field"><span class="field-label">Note</span><input name="note" maxlength="120" placeholder="Optional, e.g. Fire show set"></label>
              </div>
              <fieldset class="day-checks">
                <legend class="field-label">Nights <span class="req">*</span></legend>
                <?php foreach (DJ_DAYS as $d => $name): ?>
                  <label class="chip-check"><input type="checkbox" name="days[]" value="<?= $d ?>" <?= $d === $day ? 'checked' : '' ?>><span><?= substr($name, 0, 3) ?></span></label>
                <?php endforeach; ?>
              </fieldset>
              <div class="form-actions"><button type="button" class="btn btn-ghost" data-close-details>Cancel</button><button class="btn"><?= icon('plus') ?> Add set</button></div>
            </form>
          </details>
        <?php endif; ?>
      </div>

      <?php if (!$djs): ?>
        <p class="empty-state">Add a DJ first in the <a href="./?view=djs&amp;tab=djs">DJs tab</a>.</p>
      <?php elseif (!$sets): ?>
        <p class="empty-state">No DJs scheduled for <?= e(DJ_DAYS[$day]) ?> yet. Click <b>Add a set</b> to add the first one.</p>
      <?php else: ?>
        <div class="set-list">
          <?php foreach ($sets as $s):
              $sMin = dj_night_minutes($s['start_time']);
              $eMin = dj_night_minutes($s['end_time']); if ($eMin <= $sMin) $eMin += 1440;
              $live = $day === $tonight && $sMin <= $nowMin && $nowMin < $eMin;
          ?>
            <details class="card list-item set-item<?= $live ? ' is-live' : '' ?>">
              <summary class="list-row">
                <span class="set-time"><b><?= e(dj_time_label($s['start_time'])) ?></b><small>to <?= e(dj_time_label($s['end_time'])) ?></small></span>
                <img src="../<?= e($s['photo_file'] ?: 'media/logo.png') ?>" alt="" class="dj-avatar">
                <span class="list-main">
                  <b><?= e($s['name']) ?></b>
                  <small><?= e($s['stage']) ?><?= $s['note'] !== '' ? ' · ' . e($s['note']) : '' ?></small>
                </span>
                <span class="list-status">
                  <?php if ($live): ?><span class="pill pill-live">● Live now</span><?php endif; ?>
                  <?php if (!$s['is_active']): ?><span class="pill pill-muted">DJ hidden</span><?php endif; ?>
                </span>
                <span class="list-edit"><?= icon('pencil') ?> <span class="hide-sm">Edit</span></span>
              </summary>
              <div class="list-body">
                <form method="post" action="./">
                  <?= $csrf ?>
                  <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
                  <input type="hidden" name="day" value="<?= $day ?>">
                  <input type="hidden" name="back" value="<?= e($back) ?>">
                  <div class="field-grid cols-2">
                    <label class="field field-wide"><span class="field-label">DJ <span class="req">*</span></span><select name="dj_id" required><?= $djOptions((int) $s['dj_id']) ?></select></label>
                    <label class="field"><span class="field-label">Starts <span class="req">*</span></span><input type="time" name="start_time" value="<?= e(substr($s['start_time'], 0, 5)) ?>" required></label>
                    <label class="field"><span class="field-label">Ends <span class="req">*</span></span><input type="time" name="end_time" value="<?= e(substr($s['end_time'], 0, 5)) ?>" required></label>
                    <label class="field"><span class="field-label">Stage</span><input name="stage" list="stages" value="<?= e($s['stage']) ?>" maxlength="40"></label>
                    <label class="field"><span class="field-label">Note</span><input name="note" value="<?= e($s['note']) ?>" maxlength="120" placeholder="Optional, e.g. Fire show set"></label>
                  </div>
                  <div class="list-actions">
                    <button class="btn" name="action" value="update_set"><?= icon('check') ?> Save</button>
                    <span class="spacer"></span>
                    <button class="btn btn-ghost btn-sm btn-danger" name="action" value="delete_set" formnovalidate data-confirm="Remove this set from <?= e(DJ_DAYS[$day]) ?>?"><?= icon('trash') ?> Delete</button>
                  </div>
                </form>
              </div>
            </details>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

  <?php else: ?>
      <div class="toolbar">
        <p>These DJs appear in the lineup and on the Resident DJs page. Switch off <b>Show on website</b> to hide a DJ without deleting them.</p>
        <input id="search" type="search" placeholder="Search DJs…" aria-label="Search DJs">
      </div>

      <details class="add-item">
        <summary class="btn"><?= icon('plus') ?> Add DJ</summary>
        <div class="modal-backdrop" data-close-details></div>
        <form method="post" action="./" enctype="multipart/form-data" class="add-item-form settings-card" role="dialog" aria-modal="true" aria-label="New DJ">
          <?= $csrf ?>
          <input type="hidden" name="action" value="add_dj">
          <input type="hidden" name="back" value="./?view=djs&amp;tab=djs">
          <div class="form-head"><span class="page-icon"><?= icon('headphones') ?></span><div><h3>New DJ</h3><p>Fields marked <span class="req">*</span> are required. Add their sets afterwards in the Schedule tab.</p></div><button type="button" class="icon-btn modal-x" data-close-details aria-label="Close"><?= icon('x') ?></button></div>
          <div class="field-grid cols-2">
            <label class="field"><span class="field-label">Name <span class="req">*</span></span><input name="name" maxlength="80" required placeholder="e.g. DJ Kalinaw"></label>
            <label class="field"><span class="field-label">Genre / style</span><input name="genre" maxlength="120" placeholder="e.g. House / Deep House"></label>
            <div class="field field-wide"><span class="field-label">Photo</span><label class="file file-drop"><input type="file" name="photo" accept="image/jpeg,image/png,image/webp"><?= icon('upload') ?><span>Choose a photo</span><small>Optional · cropped to 900 × 1200 automatically</small></label></div>
            <label class="field"><span class="field-label">Crop</span><select name="anchor"><option value="top" selected>Keep top (faces)</option><option value="center">Keep middle</option><option value="bottom">Keep bottom</option></select></label>
          </div>
          <div class="form-actions"><button type="button" class="btn btn-ghost" data-close-details>Cancel</button><button class="btn"><?= icon('plus') ?> Add DJ</button></div>
        </form>
      </details>

      <div class="dj-list group">
        <?php foreach ($djs as $d): ?>
          <details class="card list-item dj-item<?= $d['is_active'] ? '' : ' is-off' ?>" data-search="<?= e(mb_strtolower($d['name'] . ' ' . $d['genre'])) ?>">
            <summary class="list-row">
              <img src="../<?= e($d['photo_file'] ?: 'media/logo.png') ?>" alt="" class="dj-avatar"<?= dj_focus_position($d['photo_focus']) ? ' style="object-position:' . e(dj_focus_position($d['photo_focus'])) . '"' : '' ?>>
              <span class="list-main">
                <b><?= e($d['name']) ?></b>
                <small><?= e($d['genre'] ?: 'No genre yet') ?> · <?= (int) $d['set_count'] ?> set<?= (int) $d['set_count'] === 1 ? '' : 's' ?> in the schedule</small>
              </span>
              <span class="list-status"><?php if (!$d['is_active']): ?><span class="pill pill-muted">Hidden</span><?php endif; ?></span>
              <span class="list-edit"><?= icon('pencil') ?> <span class="hide-sm">Edit</span></span>
            </summary>
            <div class="list-body">
              <form method="post" action="./" enctype="multipart/form-data" class="dj-edit">
                <?= $csrf ?>
                <input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
                <input type="hidden" name="back" value="./?view=djs&amp;tab=djs">
                <?php $fp = preg_match('/^(\d{1,3}) (\d{1,3})$/', (string) $d['photo_focus'], $fm) ? [(int) $fm[1], (int) $fm[2]] : null; ?>
                <div class="dj-focus" data-focus-picker>
                  <div class="dj-focus-frame" title="Click the face to set the focus point">
                    <img src="../<?= e($d['photo_file'] ?: 'media/logo.png') ?>" alt="" class="dj-edit-photo thumb-media" draggable="false">
                    <span class="dj-focus-dot" style="left:<?= $fp[0] ?? 50 ?>%;top:<?= $fp[1] ?? 25 ?>%"<?= $fp ? '' : ' hidden' ?>></span>
                  </div>
                  <input type="hidden" name="photo_focus" value="<?= $fp ? e($fp[0] . ' ' . $fp[1]) : '' ?>">
                  <p class="dj-focus-hint">Click the face to set the focus point</p>
                  <div class="dj-focus-previews" aria-hidden="true">
                    <span class="dj-focus-prev dj-focus-prev-card"></span>
                    <span class="dj-focus-prev dj-focus-prev-circle"></span>
                  </div>
                  <button type="button" class="btn btn-ghost btn-sm" data-focus-reset<?= $fp ? '' : ' hidden' ?>>Reset focus</button>
                </div>
                <div class="field-grid cols-2">
                  <label class="field"><span class="field-label">Name <span class="req">*</span></span><input name="name" value="<?= e($d['name']) ?>" maxlength="80" required></label>
                  <label class="field"><span class="field-label">Genre / style</span><input name="genre" value="<?= e($d['genre']) ?>" maxlength="120"></label>
                  <div class="field field-wide"><span class="field-label">Photo</span><label class="file file-drop"><input type="file" name="photo" accept="image/jpeg,image/png,image/webp"><?= icon('upload') ?><span>Choose a new photo</span><small>Cropped to 900 × 1200 automatically</small></label></div>
                  <label class="field"><span class="field-label">Crop</span><select name="anchor"><option value="top" selected>Keep top (faces)</option><option value="center">Keep middle</option><option value="bottom">Keep bottom</option></select></label>
                  <div class="field"><span class="field-label">Visibility</span><?= switch_html('is_active', (bool) $d['is_active'], 'Show on website') ?></div>
                </div>
                <div class="list-actions">
                  <button class="btn" name="action" value="update_dj"><?= icon('check') ?> Save</button>
                  <span class="spacer"></span>
                  <button class="btn btn-ghost btn-sm btn-danger" name="action" value="delete_dj" formnovalidate data-confirm="Delete “<?= e($d['name']) ?>”? Their <?= (int) $d['set_count'] ?> set(s) will be removed from the schedule."><?= icon('trash') ?> Delete</button>
                </div>
              </form>
            </div>
          </details>
        <?php endforeach; ?>
      </div>
      <p class="empty muted" hidden>No DJs match your search.</p>
  <?php endif;
}
