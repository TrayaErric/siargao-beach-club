<?php
// Admin → Inbox: VIP booking requests and newsletter subscribers sent from the website.
declare(strict_types=1);

const BOOKING_STATUSES = ['new' => 'New', 'confirmed' => 'Confirmed', 'declined' => 'Declined'];

function inbox_counts(): array
{
    return [
        'bookings_new' => (int) db()->query("SELECT COUNT(*) FROM bookings WHERE status = 'new'")->fetchColumn(),
        'subscribers' => (int) db()->query('SELECT COUNT(*) FROM subscribers')->fetchColumn(),
    ];
}

/** Handles Inbox actions. Returns true when the action was one of ours. */
function handle_inbox_action(string $action): bool
{
    $id = (int) ($_POST['id'] ?? 0);
    switch ($action) {
        case 'booking_update':
            $status = (string) ($_POST['status'] ?? '');
            if (!isset(BOOKING_STATUSES[$status])) throw new RuntimeException('Invalid status.');
            $note = mb_substr(trim((string) ($_POST['admin_note'] ?? '')), 0, 300);
            db()->prepare('UPDATE bookings SET status = ?, admin_note = ? WHERE id = ?')->execute([$status, $note, $id]);
            flash('ok', 'Booking marked as ' . BOOKING_STATUSES[$status] . '.');
            return true;
        case 'booking_delete':
            db()->prepare('DELETE FROM bookings WHERE id = ?')->execute([$id]);
            flash('ok', 'Booking request deleted.');
            return true;
        case 'subscriber_delete':
            db()->prepare('DELETE FROM subscribers WHERE id = ?')->execute([$id]);
            flash('ok', 'Subscriber removed.');
            return true;
    }
    return false;
}

/** Sends the subscriber list as a CSV download (for Mailchimp, Brevo, Excel…). */
function export_subscribers_csv(): never
{
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="sbc-subscribers-' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF"); // so Excel opens it as UTF-8
    fputcsv($out, ['email', 'signed_up']);
    foreach (db()->query('SELECT email, created_at FROM subscribers ORDER BY created_at DESC') as $row) {
        // Prevent spreadsheet formula injection
        $email = preg_match('/^[=+\-@]/', $row['email']) ? "'" . $row['email'] : $row['email'];
        fputcsv($out, [$email, $row['created_at']]);
    }
    fclose($out);
    exit;
}

function render_bookings_view(string $back): void
{
    $filter = (string) ($_GET['status'] ?? 'new');
    if ($filter !== 'all' && !isset(BOOKING_STATUSES[$filter])) $filter = 'new';
    $counts = array_fill_keys(array_keys(BOOKING_STATUSES), 0);
    foreach (db()->query('SELECT status, COUNT(*) c FROM bookings GROUP BY status') as $r) $counts[$r['status']] = (int) $r['c'];
    $sql = 'SELECT * FROM bookings' . ($filter === 'all' ? '' : ' WHERE status = ' . db()->quote($filter))
        . ' ORDER BY (visit_date < CURDATE()), visit_date, created_at DESC LIMIT 300';
    $rows = db()->query($sql)->fetchAll();
    $today = date('Y-m-d');
    ?>
      <p class="lead">VIP table requests sent from the website’s booking form. Contact the guest, then mark the request as <b>Confirmed</b> or <b>Declined</b>.</p>
      <nav class="tabs" aria-label="Filter bookings">
        <?php foreach (BOOKING_STATUSES + ['all' => 'All'] as $key => $label): ?>
          <a href="./?view=bookings&amp;status=<?= e($key) ?>" class="tab <?= $filter === $key ? 'is-active' : '' ?>"><?= e($label) ?> <b class="<?= $key === 'new' && $counts['new'] ? 'b-alert' : '' ?>"><?= $key === 'all' ? array_sum($counts) : $counts[$key] ?></b></a>
        <?php endforeach; ?>
      </nav>

      <?php if (!$rows): ?>
        <p class="empty-state"><?= $filter === 'new' ? 'No new booking requests right now.' : 'No bookings here.' ?></p>
      <?php endif; ?>

      <div class="booking-list">
        <?php foreach ($rows as $b):
            $date = new DateTime($b['visit_date']);
            $past = $b['visit_date'] < $today;
            $digits = preg_replace('/\D/', '', $b['phone']);
            if (str_starts_with($digits, '0')) $digits = '63' . substr($digits, 1);
            $wa = 'https://wa.me/' . $digits . '?text=' . rawurlencode("Hi {$b['name']}! This is Siargao Beach Club about your VIP table request for " . $date->format('D, M j') . '.');
        ?>
          <article class="card booking<?= $past ? ' is-past' : '' ?> status-<?= e($b['status']) ?>">
            <div class="booking-date">
              <span><?= $date->format('M') ?></span><b><?= $date->format('j') ?></b><small><?= $date->format('D') ?></small>
            </div>
            <div class="booking-main">
              <div class="booking-head">
                <h3><?= e($b['name']) ?></h3>
                <span class="pill status-pill-<?= e($b['status']) ?>"><?= e(BOOKING_STATUSES[$b['status']]) ?></span>
                <?php if ($past): ?><span class="pill pill-muted">Past date</span><?php endif; ?>
              </div>
              <p class="booking-meta">
                <span><?= icon('user') ?> <?= (int) $b['guests'] ?> guest<?= (int) $b['guests'] === 1 ? '' : 's' ?></span>
                <span><?= icon('crown') ?> <?= e($b['vip_area'] ?: '—') ?></span>
                <?php if ($b['package']): ?><span><?= icon('tag') ?> <?= e($b['package']) ?></span><?php endif; ?>
                <?php if ($b['event']): ?><span><?= icon('calendar') ?> <?= e($b['event']) ?></span><?php endif; ?>
              </p>
              <p class="booking-contact">
                <a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $b['phone'])) ?>"><?= icon('phone') ?> <?= e($b['phone']) ?></a>
                <a href="<?= e($wa) ?>" target="_blank" rel="noopener"><?= icon('link') ?> WhatsApp</a>
                <a href="mailto:<?= e($b['email']) ?>"><?= icon('external') ?> <?= e($b['email']) ?></a>
              </p>
              <p class="booking-received">Received <?= e(time_ago($b['created_at'])) ?><?= !empty($b['consent_at']) ? ' · Agreed to the Privacy Policy &amp; VIP Terms' : '' ?></p>
              <form method="post" action="./" class="booking-actions">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) $b['id'] ?>">
                <input type="hidden" name="back" value="<?= e($back) ?>">
                <input type="hidden" name="action" value="booking_update">
                <label class="sr-only" for="note-<?= (int) $b['id'] ?>">Note</label>
                <input id="note-<?= (int) $b['id'] ?>" name="admin_note" value="<?= e($b['admin_note']) ?>" maxlength="300" placeholder="Private note, e.g. deposit received">
                <button class="btn btn-sm" name="status" value="confirmed"><?= icon('check') ?> Confirm</button>
                <button class="btn btn-ghost btn-sm" name="status" value="declined">Decline</button>
                <?php if ($b['status'] !== 'new'): ?><button class="btn btn-ghost btn-sm" name="status" value="new">Mark as new</button><?php endif; ?>
                <button class="btn btn-ghost btn-sm btn-danger" name="action" value="booking_delete" formnovalidate data-confirm="Delete this booking request from <?= e($b['name']) ?>?"><?= icon('trash') ?></button>
              </form>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php
}

function render_subscribers_view(string $back): void
{
    $rows = db()->query('SELECT * FROM subscribers ORDER BY created_at DESC LIMIT 1000')->fetchAll();
    ?>
      <div class="toolbar">
        <p>People who joined the mailing list in the website footer. Download the list to use it in your email tool (Mailchimp, Brevo…) or Excel.</p>
        <a href="./?view=subscribers&amp;export=csv" class="btn"><?= icon('arrow-down') ?> Download CSV</a>
      </div>
      <?php if (!$rows): ?>
        <p class="empty-state">No subscribers yet.</p>
      <?php else: ?>
        <div class="table-wrap">
          <table class="table">
            <thead><tr><th>Email</th><th>Signed up</th><th></th></tr></thead>
            <tbody>
              <?php foreach ($rows as $r): ?>
                <tr>
                  <td data-label="Email"><a href="mailto:<?= e($r['email']) ?>"><?= e($r['email']) ?></a></td>
                  <td data-label="Signed up"><?= e(date('M j, Y', strtotime($r['created_at']))) ?> <small class="muted">(<?= e(time_ago($r['created_at'])) ?>)</small></td>
                  <td>
                    <form method="post" action="./"><?= csrf_field() ?>
                      <input type="hidden" name="action" value="subscriber_delete"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><input type="hidden" name="back" value="<?= e($back) ?>">
                      <button class="btn btn-ghost btn-sm btn-danger" data-confirm="Remove <?= e($r['email']) ?> from the list?">Remove</button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    <?php
}
