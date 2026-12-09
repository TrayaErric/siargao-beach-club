<?php
// DJ Lineup for the website: who is on the decks now, tonight, and the weekly schedule.
// The data comes from the djs / dj_sets tables (managed in Admin → DJ Lineup).
// The page is rendered on the server; assets/js/site.js re-checks "live now" every 30 s
// using Philippine time, so the highlight stays right while the page is open.
declare(strict_types=1);
require_once __DIR__ . '/db.php';

const DJ_DAYS = [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 0 => 'Sunday'];
const DJ_NIGHT_STARTS = 6 * 60; // times before 06:00 belong to the previous night

/** Minutes since the start of the set's night (so 00:30 after a Friday counts as Friday 24:30). */
function dj_night_minutes(string $time): int
{
    [$h, $m] = array_map('intval', explode(':', $time));
    $min = $h * 60 + $m;
    return $min < DJ_NIGHT_STARTS ? $min + 1440 : $min;
}

function dj_time_label(string $time): string
{
    return date('g:i A', strtotime($time));
}

/** All sets of active DJs grouped by night, sorted by time. Empty when the database is unavailable. */
function dj_schedule(): array
{
    static $schedule = null;
    if ($schedule !== null) {
        return $schedule;
    }
    $schedule = array_fill_keys(array_keys(DJ_DAYS), []);
    try {
        $rows = db()->query(
            'SELECT s.id, s.day_of_week, s.start_time, s.end_time, s.stage, s.note, d.id AS dj_id, d.name, d.genre, d.photo_file, d.photo_focus
             FROM dj_sets s JOIN djs d ON d.id = s.dj_id WHERE d.is_active = 1'
        )->fetchAll();
    } catch (Throwable $e) {
        error_log('SBC DJ lineup unavailable: ' . $e->getMessage());
        return $schedule;
    }
    foreach ($rows as $r) {
        $start = dj_night_minutes($r['start_time']);
        $end = dj_night_minutes($r['end_time']);
        if ($end <= $start) {
            $end += 1440;
        }
        $schedule[(int) $r['day_of_week']][] = $r + ['start' => $start, 'end' => $end];
    }
    foreach ($schedule as &$sets) {
        usort($sets, fn($a, $b) => [$a['start'], $a['stage']] <=> [$b['start'], $b['stage']]);
    }
    return $schedule;
}

function dj_roster(): array
{
    try {
        return db()->query('SELECT id, name, genre, photo_file, photo_focus FROM djs WHERE is_active = 1 ORDER BY sort_order, name')->fetchAll();
    } catch (Throwable $e) {
        return [];
    }
}

function dj_photo(?string $file): string
{
    return htmlspecialchars($file ?: 'media/logo.png', ENT_QUOTES, 'UTF-8');
}

/** The focus point chosen in Admin → DJ Lineup as a CSS position ("50% 22%"), or '' to use the stylesheet default. */
function dj_focus_position(?string $focus): string
{
    if (!preg_match('/^(\d{1,3}) (\d{1,3})$/', (string) $focus, $m) || $m[1] > 100 || $m[2] > 100) return '';
    return "{$m[1]}% {$m[2]}%";
}

/** Inline style for a DJ photo box: the photo plus its focus point. */
function dj_photo_style(?string $file, ?string $focus): string
{
    $pos = dj_focus_position($focus);
    return "background-image:url('" . dj_photo($file) . "');" . ($pos ? "background-position:$pos;" : '');
}

/** The night it is in Manila right now, and minutes into that night. */
function dj_now(): array
{
    $now = new DateTime('now', new DateTimeZone('Asia/Manila'));
    $min = (int) $now->format('G') * 60 + (int) $now->format('i');
    $day = (int) $now->format('w');
    if ($min < DJ_NIGHT_STARTS) {
        $day = ($day + 6) % 7;
        $min += 1440;
    }
    return [$day, $min];
}

/** JSON for site.js: every set with its night and minutes, so the browser can recompute "live now". */
function dj_schedule_json(): string
{
    $out = [];
    foreach (dj_schedule() as $day => $sets) {
        foreach ($sets as $s) {
            $out[] = [
                'id' => (int) $s['id'], 'day' => $day, 'start' => $s['start'], 'end' => $s['end'],
                'name' => $s['name'], 'genre' => $s['genre'], 'stage' => $s['stage'], 'photo' => $s['photo_file'] ?: 'media/logo.png', 'focus' => dj_focus_position($s['photo_focus']),
                'from' => dj_time_label($s['start_time']), 'to' => dj_time_label($s['end_time']),
            ];
        }
    }
    return json_encode($out, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
}

/** "On the decks now" card — filled in by site.js; server renders the first state. */
function render_dj_now_card(): void
{
    [$day, $min] = dj_now();
    $live = null;
    foreach (dj_schedule()[$day] as $s) {
        if ($s['start'] <= $min && $min < $s['end']) {
            $live = $s;
            break;
        }
    }
    ?>
    <div class="dj-now" data-dj-now>
      <div class="dj-now-photo" data-dj-now-photo style="<?= dj_photo_style($live['photo_file'] ?? null, $live['photo_focus'] ?? null) ?>"></div>
      <div class="dj-now-body">
        <p class="dj-now-kicker" data-dj-now-kicker><?php if ($live): ?><span class="live-dot"></span> On the decks now<?php else: ?>Next up<?php endif; ?></p>
        <h3 class="dj-now-name" data-dj-now-name><?= htmlspecialchars($live['name'] ?? 'See the schedule', ENT_QUOTES, 'UTF-8') ?></h3>
        <p class="dj-now-meta" data-dj-now-meta><?php if ($live): ?><?= htmlspecialchars($live['genre'] . ' · ' . $live['stage'] . ' · until ' . dj_time_label($live['end_time']), ENT_QUOTES, 'UTF-8') ?><?php endif; ?></p>
        <p class="dj-now-next" data-dj-now-next></p>
      </div>
    </div>
    <?php
}

/** Day tabs + set list for each night. */
function render_dj_schedule(string $idPrefix = 'dj'): void
{
    [$today] = dj_now();
    $schedule = dj_schedule();
    ?>
    <div class="dj-days" role="tablist" aria-label="Choose a night">
      <?php foreach (DJ_DAYS as $day => $name): ?>
        <button type="button" role="tab" class="dj-day-tab<?= $day === $today ? ' is-active' : '' ?>" data-dj-day="<?= $day ?>"
          aria-selected="<?= $day === $today ? 'true' : 'false' ?>" aria-controls="<?= $idPrefix ?>-day-<?= $day ?>">
          <span class="dj-day-short"><?= substr($name, 0, 3) ?></span>
          <span class="dj-day-tonight"<?= $day === $today ? '' : ' hidden' ?>>Tonight</span>
        </button>
      <?php endforeach; ?>
    </div>
    <?php foreach (DJ_DAYS as $day => $name): ?>
      <div class="dj-day-panel" id="<?= $idPrefix ?>-day-<?= $day ?>" role="tabpanel" data-dj-panel="<?= $day ?>"<?= $day === $today ? '' : ' hidden' ?>>
        <h3 class="dj-day-title"><?= $name ?> night</h3>
        <?php if (!$schedule[$day]): ?>
          <p class="dj-empty">No DJs scheduled yet — check back soon.</p>
        <?php else: ?>
          <ol class="dj-sets">
            <?php foreach ($schedule[$day] as $s): ?>
              <li class="dj-set" data-set-id="<?= (int) $s['id'] ?>">
                <span class="dj-set-time"><?= dj_time_label($s['start_time']) ?><small>– <?= dj_time_label($s['end_time']) ?></small></span>
                <span class="dj-set-photo" style="<?= dj_photo_style($s['photo_file'], $s['photo_focus']) ?>"></span>
                <span class="dj-set-info">
                  <b><?= htmlspecialchars($s['name'], ENT_QUOTES, 'UTF-8') ?></b>
                  <small><?= htmlspecialchars(implode(' · ', array_filter([$s['genre'], $s['note']])), ENT_QUOTES, 'UTF-8') ?></small>
                </span>
                <span class="dj-set-stage"><?= htmlspecialchars($s['stage'], ENT_QUOTES, 'UTF-8') ?></span>
                <span class="dj-set-live" hidden><span class="live-dot"></span> Live now</span>
              </li>
            <?php endforeach; ?>
          </ol>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
    <?php
}

/** Full DJ Lineup section for the Resident DJs page. */
function render_dj_lineup(): void
{
    $roster = dj_roster();
    ?>
    <script type="application/json" id="dj-schedule-data"><?= dj_schedule_json() ?></script>
    <div class="max-w-[1440px] mx-auto px-5 md:px-10">
      <div class="section-head text-white">
        <h2 class="section-title">DJ Lineup</h2>
        <p class="hidden sm:block text-xs font-bold uppercase tracking-wider text-white/50">Philippine time · updates live</p>
      </div>
      <div class="dj-lineup-grid">
        <?php render_dj_now_card(); ?>
        <div class="dj-schedule"><?php render_dj_schedule('lineup'); ?></div>
      </div>

      <?php if ($roster): ?>
        <div class="section-head text-white mt-16">
          <h2 class="section-title">Resident DJs &amp; Acts</h2>
        </div>
        <div class="dj-roster">
          <?php foreach ($roster as $dj): ?>
            <div class="dj-roster-card">
              <div class="dj-roster-photo" style="<?= dj_photo_style($dj['photo_file'], $dj['photo_focus']) ?>"></div>
              <div class="dj-roster-body">
                <b><?= htmlspecialchars($dj['name'], ENT_QUOTES, 'UTF-8') ?></b>
                <small><?= htmlspecialchars($dj['genre'], ENT_QUOTES, 'UTF-8') ?></small>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
    <?php
}

/** Compact "Tonight at SBC" block for the Homepage. */
function render_dj_tonight(): void
{
    ?>
    <script type="application/json" id="dj-schedule-data"><?= dj_schedule_json() ?></script>
    <div class="max-w-[1440px] mx-auto px-5 md:px-10">
      <div class="section-head text-white">
        <h2 class="section-title">Who's Playing</h2>
        <a href="resident-djs.php" class="hidden sm:inline-flex items-center gap-2 text-xs font-black uppercase tracking-wider hover:text-gold transition">Full DJ Lineup <i data-lucide="arrow-up-right" class="w-4 h-4"></i></a>
      </div>
      <div class="dj-lineup-grid">
        <?php render_dj_now_card(); ?>
        <div class="dj-schedule"><?php render_dj_schedule('tonight'); ?></div>
      </div>
      <div class="mt-6 text-center sm:hidden">
        <a href="resident-djs.php" class="btn-finns-alt inline-block text-sm px-8 py-3.5">Full DJ Lineup</a>
      </div>
    </div>
    <?php
}

/** The DJ sets of one night, for an event page (event-monday.php etc.). */
function render_event_lineup(int $day): void
{
    $sets = dj_schedule()[$day] ?? [];
    if (!$sets) {
        echo '<p class="dj-empty">The line-up for this night is announced soon — follow us on social media for updates.</p>';
        return;
    }
    echo '<ol class="dj-sets">';
    foreach ($sets as $s) {
        $info = htmlspecialchars(implode(' · ', array_filter([$s['genre'], $s['note']])), ENT_QUOTES, 'UTF-8');
        echo '<li class="dj-set"><span class="dj-set-time">' . dj_time_label($s['start_time']) . '<small>– ' . dj_time_label($s['end_time']) . '</small></span>'
            . '<span class="dj-set-photo" style="' . dj_photo_style($s['photo_file'], $s['photo_focus']) . '"></span>'
            . '<span class="dj-set-info"><b>' . htmlspecialchars($s['name'], ENT_QUOTES, 'UTF-8') . '</b><small>' . $info . '</small></span>'
            . '<span class="dj-set-stage">' . htmlspecialchars($s['stage'], ENT_QUOTES, 'UTF-8') . '</span></li>';
    }
    echo '</ol>';
}

/** The next date this weekly night happens (today if it is tonight), e.g. "Friday, November 6". */
function render_event_next_date(int $day): void
{
    [$tonight] = dj_now();
    $date = new DateTime('today', new DateTimeZone('Asia/Manila'));
    if ($tonight !== (int) $date->format('w')) $date->modify('-1 day'); // after midnight it is still last night's party
    $ahead = ($day - $tonight + 7) % 7;
    $date->modify("+$ahead day");
    echo ($ahead === 0 ? 'Tonight · ' : '') . $date->format('l, F j');
}
