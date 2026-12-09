<?php
// SBC Admin — replace any photo on the website by uploading a new one.
// Every upload is cropped and resized to the slot's fixed size, so the layout never changes.
declare(strict_types=1);
require __DIR__ . '/lib.php';
require __DIR__ . '/djs.php';
require __DIR__ . '/manage.php';
require __DIR__ . '/inbox.php';

start_admin_session();

try {
    db();
} catch (Throwable $ex) {
    fail(503, 'Cannot connect to the MySQL database. Start MySQL in WAMP (or check config/config.php), then run: php tools/install.php');
}

$view = (string) ($_GET['view'] ?? 'dashboard');
$admin = current_admin();

// ---------------------------------------------------------------- POST actions

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'login') {
        if (login_blocked()) {
            flash('error', 'Too many failed attempts. Please wait 15 minutes and try again.');
        } elseif ($row = attempt_login(trim((string) ($_POST['user'] ?? '')), (string) ($_POST['pass'] ?? ''))) {
            session_regenerate_id(true);
            $_SESSION['admin_id'] = (int) $row['id'];
            redirect('./');
        } else {
            record_login_failure();
            usleep(400_000);
            flash('error', 'Wrong username or password.');
        }
        redirect('./');
    }

    if (!$admin) {
        fail(401, 'Please log in again.');
    }
    $adminId = (int) $admin['id'];
    $back = (string) ($_POST['back'] ?? './');
    if (!preg_match('#^\./(\?[\w=&%.-]*)?$#', $back)) {
        $back = './';
    }

    if ($action === 'logout') {
        $_SESSION = [];
        session_regenerate_id(true);
        redirect('./');
    }

    if (in_array($action, ['upload', 'reset', 'restore'], true)) {
        $slot = find_slot((string) ($_POST['slot'] ?? ''));
        try {
            $updated = [];
            if ($action === 'upload') {
                $anchor = in_array($_POST['anchor'] ?? '', ['top', 'center', 'bottom'], true) ? $_POST['anchor'] : 'center';
                $focus = preg_match('/^(0(?:\.\d+)?|1(?:\.0+)?),(0(?:\.\d+)?|1(?:\.0+)?)$/', (string) ($_POST['focus'] ?? ''), $fm) ? [(float) $fm[1], (float) $fm[2]] : null;
                $updated = store_upload($slot, $_FILES['photo'] ?? [], $anchor, $adminId, ($_POST['linked'] ?? '') === '1', $focus, ($_POST['fit_mode'] ?? '') === 'whole');
                $file = $updated[$slot['id']];
                $others = count($updated) - 1;
                $message = 'Saved! It is now live on the website' . ($others ? " — also updated {$others} other place" . ($others > 1 ? 's' : '') . ' with the same photo.' : '.');
            } elseif ($action === 'reset') {
                set_slot_file($slot, null, $adminId);
                $file = $slot['default_file'];
                $message = 'Original photo restored.';
            } else {
                $stmt = db()->prepare('SELECT file_path, focus FROM media_uploads WHERE id = ? AND slot_id = ?');
                $stmt->execute([(int) ($_POST['upload_id'] ?? 0), $slot['id']]);
                [$file, $oldFocus] = $stmt->fetch(PDO::FETCH_NUM) ?: [null, null];
                if (!$file || !is_file(SITE_ROOT . '/' . $file)) {
                    throw new RuntimeException('That older photo is no longer available.');
                }
                set_slot_file($slot, $file, $adminId, $oldFocus);
                $message = 'Older photo restored.';
            }
            if (wants_json()) {
                $list = [];
                foreach ($updated ?: [$slot['id'] => $file] as $id => $path) {
                    $list[] = ['id' => $id, 'url' => '../' . $path];
                }
                json_out(['ok' => true, 'url' => '../' . $file, 'message' => $message, 'replaced' => $action !== 'reset', 'updated' => $list]);
            }
            flash('ok', $message);
        } catch (RuntimeException $ex) {
            if (wants_json()) {
                json_out(['ok' => false, 'error' => $ex->getMessage()], 422);
            }
            flash('error', $ex->getMessage());
        }
        redirect($back);
    }

    if ($action === 'save_texts') {
        try {
            $values = is_array($_POST['texts'] ?? null) ? $_POST['texts'] : [];
            $changed = save_texts($values, $adminId);
            flash('ok', $changed ? "Saved {$changed} change" . ($changed > 1 ? 's' : '') . ' — live on the website now.' : 'No changes to save.');
        } catch (RuntimeException $ex) {
            flash('error', $ex->getMessage());
        }
        redirect($back);
    }

    if ($action === 'reset_text') {
        $key = (string) ($_POST['key'] ?? '');
        if (isset(text_registry()[$key])) {
            db()->prepare('DELETE FROM site_texts WHERE text_key = ?')->execute([$key]);
            flash('ok', '“' . text_registry()[$key]['label'] . '” is back to the original text.');
        }
        redirect($back);
    }

    if ($action === 'checklist_done') {
        $key = (string) ($_POST['key'] ?? '');
        if (in_array($key, ['djs', 'guides', 'rating', 'password'], true)) {
            db()->prepare("INSERT INTO settings (name, value) VALUES (?, '1') ON DUPLICATE KEY UPDATE value = '1'")->execute(['checklist.' . $key]);
            flash('ok', 'Marked as done.');
        }
        redirect('./');
    }

    if ($action === 'password') {
        $stmt = db()->prepare('SELECT password_hash FROM admins WHERE id = ?');
        $stmt->execute([$adminId]);
        if (!password_verify((string) ($_POST['current'] ?? ''), (string) $stmt->fetchColumn())) {
            flash('error', 'Your current password is wrong.');
        } elseif ($err = validate_password((string) ($_POST['pass'] ?? ''), (string) ($_POST['confirm'] ?? ''))) {
            flash('error', $err);
        } else {
            db()->prepare('UPDATE admins SET password_hash = ? WHERE id = ?')->execute([password_hash((string) $_POST['pass'], PASSWORD_DEFAULT), $adminId]);
            flash('ok', 'Password changed.');
        }
        redirect('./?view=account');
    }

    if ($action === 'add_admin') {
        $user = trim((string) ($_POST['user'] ?? ''));
        $err = validate_username($user) ?? validate_password((string) ($_POST['pass'] ?? ''), (string) ($_POST['confirm'] ?? ''));
        if (!$err) {
            $exists = db()->prepare('SELECT 1 FROM admins WHERE username = ?');
            $exists->execute([$user]);
            $err = $exists->fetchColumn() ? 'That username is already taken.' : null;
        }
        if ($err) {
            flash('error', $err);
        } else {
            db()->prepare('INSERT INTO admins (username, password_hash) VALUES (?, ?)')->execute([$user, password_hash((string) $_POST['pass'], PASSWORD_DEFAULT)]);
            flash('ok', "Admin account “{$user}” created.");
        }
        redirect('./?view=account');
    }

    if ($action === 'delete_admin') {
        $id = (int) ($_POST['admin_id'] ?? 0);
        if ($id === $adminId) {
            flash('error', 'You cannot delete your own account.');
        } else {
            db()->prepare('DELETE FROM admins WHERE id = ?')->execute([$id]);
            flash('ok', 'Admin account deleted.');
        }
        redirect('./?view=account');
    }

    try {
        if (handle_manage_action($action, $adminId) || handle_dj_action($action, $adminId) || handle_inbox_action($action)) {
            redirect($back);
        }
    } catch (RuntimeException $ex) {
        flash('error', $ex->getMessage());
        redirect($back);
    }

    fail(400, 'Unknown action.');
}

// ---------------------------------------------------------------- shared view pieces

function head_html(string $title): void
{
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<meta name="robots" content="noindex, nofollow">'
        . '<title>' . e($title) . ' · SBC Admin</title>'
        . '<link rel="icon" href="../media/logo.png">'
        . '<link rel="stylesheet" href="admin.css"></head>';
}

/** Saved / error message: a toast in the corner for the admin pages, an inline alert on the login page. */
function flash_html(bool $toast = false): void
{
    if (!$f = flash()) return;
    $ok = $f['type'] === 'ok';
    if (!$toast) {
        echo '<p class="alert alert-' . ($ok ? 'ok' : 'error') . '" role="' . ($ok ? 'status' : 'alert') . '">' . e($f['message']) . '</p>';
        return;
    }
    echo '<div class="toast-wrap"><div class="toast toast-' . ($ok ? 'ok' : 'error') . '" role="' . ($ok ? 'status' : 'alert') . '">'
        . '<span class="toast-icon">' . ($ok ? icon('check') : '!') . '</span><span class="toast-text">' . e($f['message']) . '</span>'
        . '<button type="button" class="toast-close" aria-label="Close">' . icon('x') . '</button></div></div>';
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function plural(int $n, string $word): string
{
    return $n . ' ' . $word . ($n === 1 ? '' : 's');
}

function time_ago(?string $date): string
{
    if (!$date) return '—';
    $d = time() - strtotime($date);
    return match (true) {
        $d < 60 => 'just now',
        $d < 3600 => intdiv($d, 60) . ' min ago',
        $d < 86400 => intdiv($d, 3600) . ' hr ago',
        $d < 86400 * 30 => intdiv($d, 86400) . ' day' . (intdiv($d, 86400) > 1 ? 's' : '') . ' ago',
        default => date('M j, Y', strtotime($date)),
    };
}

/** Renders one photo slot card with upload / reset / history controls. */
function slot_card(array $slot, array $history, string $back, array $linked = []): void
{
    $isVideo = $slot['type'] === 'video';
    $ratio = $isVideo ? '16 / 9' : $slot['width'] . ' / ' . $slot['height'];
    $url = '../' . slot_file($slot);
    $pages = slot_pages($slot);
    $firstPage = $pages[0] ?? 'Homepage';
    $siteUrl = '../' . (SITE_PAGES[$firstPage]['url'] ?? 'index.php');
    $replaced = !empty($slot['current_file']);
    ?>
    <article class="card" id="slot-<?= e($slot['id']) ?>" data-search="<?= e(strtolower($slot['label'] . ' ' . $slot['group_name'] . ' ' . $slot['id'])) ?>">
      <div class="thumb" style="aspect-ratio: <?= e($ratio) ?>">
        <?php if ($isVideo): ?>
          <video src="<?= e($url) ?>" muted loop playsinline preload="metadata" class="thumb-media"></video>
        <?php else: ?>
          <img src="<?= e($url) ?>" alt="" loading="lazy" class="thumb-media">
        <?php endif; ?>
        <span class="badge badge-preview" hidden>Preview — not saved yet</span>
        <span class="badge badge-state <?= $replaced ? 'is-replaced' : '' ?>"><?= $replaced ? 'Replaced' : 'Original' ?></span>
      </div>
      <div class="card-body">
        <p class="card-group"><?= e($slot['group_name']) ?></p>
        <h3><?= e($slot['label']) ?></h3>
        <p class="meta">
          <?= $isVideo ? 'MP4 video · up to 100 MB' : e($slot['width'] . ' × ' . $slot['height'] . ' px · ' . ($slot['fit'] === 'contain' ? 'auto-fitted, never cropped' : 'auto-cropped to this size')) ?>
        </p>
        <p class="chips"><?php foreach ($pages as $p): ?><span class="chip"><?= e($p) ?></span><?php endforeach; ?></p>
        <form class="upload-form" method="post" enctype="multipart/form-data" action="./">
          <?= csrf_field() ?>
          <input type="hidden" name="slot" value="<?= e($slot['id']) ?>">
          <input type="hidden" name="back" value="<?= e($back) ?>">
          <input type="hidden" name="action" value="upload">
          <label class="file">
            <input type="file" name="photo" accept="<?= $isVideo ? 'video/mp4' : 'image/jpeg,image/png,image/webp' ?>" required>
            <?= icon('upload') ?><span>Choose <?= $isVideo ? 'video' : 'photo' ?>…</span>
          </label>
          <?php if ($linked && !$isVideo): ?>
            <label class="linked switch">
              <input type="checkbox" name="linked" value="1" checked>
              <span class="switch-track" aria-hidden="true"></span>
              <span class="switch-label">Also update <?= count($linked) ?> other place<?= count($linked) > 1 ? 's' : '' ?>
                <small><?= e(implode(' · ', array_map(fn($l) => $l['group_name'], $linked))) ?></small></span>
            </label>
          <?php endif; ?>
          <?php if (!$isVideo && $slot['fit'] === 'cover'): ?>
            <label class="inline">Crop
              <select name="anchor">
                <option value="top">Keep top</option>
                <option value="center" selected>Keep middle</option>
                <option value="bottom">Keep bottom</option>
              </select>
            </label>
          <?php endif; ?>
          <div class="row">
            <button class="btn" type="submit">Upload</button>
            <button class="btn btn-ghost" type="submit" name="action" value="reset" formnovalidate <?= $replaced ? '' : 'hidden' ?> data-confirm="Go back to the original photo for “<?= e($slot['label']) ?>”?">Reset</button>
          </div>
          <p class="status" role="status" aria-live="polite"></p>
        </form>
        <div class="card-links">
          <a href="<?= e($siteUrl) ?>" target="_blank" rel="noopener">View on website ↗</a>
          <?php if ($history): ?>
            <details class="history">
              <summary>History (<?= count($history) ?>)</summary>
              <ul>
                <?php foreach ($history as $h): $live = $h['file_path'] === $slot['current_file']; ?>
                  <li>
                    <?php if (!$isVideo): ?><img src="../<?= e($h['file_path']) ?>" alt="" loading="lazy"><?php endif; ?>
                    <span><?= e(time_ago($h['created_at'])) ?><br><small><?= e($h['username'] ?? '—') ?></small></span>
                    <?php if ($live): ?>
                      <em>Live</em>
                    <?php else: ?>
                      <form method="post" action="./">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="restore">
                        <input type="hidden" name="slot" value="<?= e($slot['id']) ?>">
                        <input type="hidden" name="upload_id" value="<?= (int) $h['id'] ?>">
                        <input type="hidden" name="back" value="<?= e($back) ?>">
                        <button class="btn btn-ghost btn-sm">Use</button>
                      </form>
                    <?php endif; ?>
                  </li>
                <?php endforeach; ?>
              </ul>
            </details>
          <?php endif; ?>
        </div>
      </div>
    </article>
    <?php
}

// ---------------------------------------------------------------- login screen

if (!$admin) {
    head_html('Log in');
    ?>
    <body class="auth">
      <form method="post" action="./" class="auth-card">
        <img src="../media/logo.png" alt="" class="auth-logo">
        <h1>SBC Admin</h1>
        <p class="muted">Log in to manage the website photos, texts and DJ lineup.</p>
        <?php flash_html(); ?>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="login">
        <label>Username<input name="user" autocomplete="username" required autofocus></label>
        <label>Password<input type="password" name="pass" autocomplete="current-password" required></label>
        <button class="btn btn-block">Log in</button>
      </form>
    </body></html>
    <?php
    exit;
}

// ---------------------------------------------------------------- logged-in views

sync_slots();
$slots = all_slots();
$pageSlug = (string) ($_GET['p'] ?? '');
$pageName = null;
foreach (SITE_PAGES as $name => $info) {
    if ($info['slug'] === $pageSlug) $pageName = $name;
}
if ($view === 'page' && !$pageName) $view = 'dashboard';
if (!in_array($view, ['dashboard', 'page', 'sitewide', 'djs', 'info', 'events', 'vip', 'list', 'bookings', 'subscribers', 'history', 'account'], true)) $view = 'dashboard';
if ($view === 'subscribers' && ($_GET['export'] ?? '') === 'csv') export_subscribers_csv();
$inbox = inbox_counts();
$listName = (string) ($_GET['c'] ?? '');
if ($view === 'list' && !isset(COLLECTIONS[$listName])) $view = 'dashboard';
$listCounts = [];
foreach (array_keys(COLLECTIONS) as $c) $listCounts[$c] = count(list_items($c, false));
$pendingReviews = (int) db()->query("SELECT COUNT(*) FROM content_items WHERE collection = 'reviews' AND source = 'public' AND is_active = 0")->fetchColumn();

// Photo and text counts per page for the navbar
$perPage = array_fill_keys(array_keys(SITE_PAGES), 0);
$textsPerPage = array_fill_keys(array_keys(SITE_PAGES), 0);
$siteWideCount = 0;
$siteWideTexts = 0;
foreach ($slots as $s) {
    foreach (slot_pages($s) as $p) {
        if ($p === 'All pages') $siteWideCount++;
        elseif (isset($perPage[$p])) $perPage[$p]++;
    }
}
$textRegistry = text_registry();
foreach ($textRegistry as $t) {
    foreach ($t['usedOn'] as $p) {
        if ($p === 'All pages') $siteWideTexts++;
        elseif (isset($textsPerPage[$p])) $textsPerPage[$p]++;
    }
}
$tab = ($_GET['tab'] ?? '') === 'texts' ? 'texts' : 'photos';

$titles = ['dashboard' => 'Dashboard', 'page' => $pageName, 'sitewide' => 'All pages: logo, video & footer', 'djs' => 'DJ Lineup & Schedule', 'info' => 'Business Info', 'bookings' => 'VIP Bookings', 'subscribers' => 'Newsletter Subscribers', 'events' => 'Weekly Events', 'vip' => 'VIP Packages', 'list' => COLLECTIONS[$listName]['label'] ?? '', 'history' => 'Upload History', 'account' => 'Account'];
$title = $titles[$view];
$subtitles = [
    'dashboard' => 'Overview of your website',
    'page' => 'Photos and texts shown on this page',
    'sitewide' => 'Shown on every page — logo, hero video and contact details',
    'djs' => 'Who plays when — shown live on the website',
    'info' => 'Opening hours, contact details, social links and privacy policy',
    'bookings' => 'VIP table requests from the website',
    'subscribers' => 'Emails from the newsletter sign-up',
    'events' => 'The party for each night of the week',
    'vip' => 'VIP table packages, prices and guest limits',
    'list' => 'Add, edit, reorder or hide items',
    'history' => 'Every photo that has been uploaded',
    'account' => 'Your password and admin accounts',
];
$subtitle = $subtitles[$view];
$back = './' . ($_SERVER['QUERY_STRING'] ? '?' . $_SERVER['QUERY_STRING'] : '');

head_html((string) $title);
?>
<body>
<div class="layout">
  <!-- ===== Sidebar navbar ===== -->
  <aside class="sidebar" id="sidebar" aria-label="Admin navigation">
    <div class="sidebar-head">
      <a href="./" class="brand"><img src="../media/logo.png" alt=""><span><b>SBC Admin</b><small>Siargao Beach Club</small></span></a>
      <button type="button" class="icon-btn sidebar-close" data-sidebar-toggle aria-label="Close menu"><?= icon('x') ?></button>
    </div>
    <nav class="nav">
      <a href="./" class="nav-item <?= $view === 'dashboard' ? 'is-active' : '' ?>"><?= icon('dashboard') ?><span>Dashboard</span></a>

      <p class="nav-label">Inbox</p>
      <a href="./?view=bookings" class="nav-item <?= $view === 'bookings' ? 'is-active' : '' ?>"><?= icon('calendar') ?><span>VIP Bookings</span> <?php if ($inbox['bookings_new']): ?><b class="count count-alert"><?= $inbox['bookings_new'] ?> new</b><?php endif; ?></a>
      <a href="./?view=list&amp;c=reviews&amp;filter=pending" class="nav-item <?= $view === 'list' && $listName === 'reviews' && ($_GET['filter'] ?? '') === 'pending' ? 'is-active' : '' ?>"><?= icon('star') ?><span>Reviews to approve</span> <?php if ($pendingReviews): ?><b class="count count-alert"><?= $pendingReviews ?> new</b><?php endif; ?></a>
      <a href="./?view=subscribers" class="nav-item <?= $view === 'subscribers' ? 'is-active' : '' ?>"><?= icon('user') ?><span>Newsletter Subscribers</span> <b class="count"><?= $inbox['subscribers'] ?></b></a>

      <p class="nav-label">Manage content</p>
      <a href="./?view=info" class="nav-item <?= $view === 'info' ? 'is-active' : '' ?>"><?= icon('store') ?><span>Business Info</span></a>
      <a href="./?view=events" class="nav-item <?= $view === 'events' ? 'is-active' : '' ?>"><?= icon('calendar') ?><span>Weekly Events</span></a>
      <a href="./?view=djs" class="nav-item <?= $view === 'djs' ? 'is-active' : '' ?>"><?= icon('headphones') ?><span>DJ Lineup</span></a>
      <a href="./?view=list&amp;c=tracks" class="nav-item <?= $view === 'list' && $listName === 'tracks' ? 'is-active' : '' ?>"><?= icon('headphones') ?><span>Music</span> <b class="count"><?= $listCounts['tracks'] ?></b></a>
      <a href="./?view=list&amp;c=menu" class="nav-item <?= $view === 'list' && $listName === 'menu' ? 'is-active' : '' ?>"><?= icon('utensils') ?><span>Menu</span> <b class="count"><?= $listCounts['menu'] ?></b></a>
      <a href="./?view=vip" class="nav-item <?= $view === 'vip' ? 'is-active' : '' ?>"><?= icon('crown') ?><span>VIP Packages</span></a>
      <a href="./?view=list&amp;c=faq" class="nav-item <?= $view === 'list' && $listName === 'faq' ? 'is-active' : '' ?>"><?= icon('help') ?><span>FAQ</span> <b class="count"><?= $listCounts['faq'] ?></b></a>
      <a href="./?view=list&amp;c=reviews" class="nav-item <?= $view === 'list' && $listName === 'reviews' && ($_GET['filter'] ?? '') !== 'pending' ? 'is-active' : '' ?>"><?= icon('star') ?><span>Reviews</span> <b class="count"><?= $listCounts['reviews'] ?></b></a>
      <a href="./?view=list&amp;c=albums" class="nav-item <?= $view === 'list' && $listName === 'albums' ? 'is-active' : '' ?>"><?= icon('image') ?><span>Gallery Albums</span> <b class="count"><?= $listCounts['albums'] ?></b></a>
      <a href="./?view=list&amp;c=videos" class="nav-item <?= $view === 'list' && $listName === 'videos' ? 'is-active' : '' ?>"><?= icon('image') ?><span>Videos</span> <b class="count"><?= $listCounts['videos'] ?></b></a>
      <a href="./?view=list&amp;c=packages" class="nav-item <?= $view === 'list' && $listName === 'packages' ? 'is-active' : '' ?>"><?= icon('crown') ?><span>Packages</span> <b class="count"><?= $listCounts['packages'] ?></b></a>

      <p class="nav-label">Website pages · photos &amp; texts</p>
      <?php foreach (SITE_PAGES as $name => $info): if (!$perPage[$name] && !$textsPerPage[$name]) continue; ?>
        <a href="./?view=page&amp;p=<?= e($info['slug']) ?>" class="nav-item <?= $pageName === $name ? 'is-active' : '' ?>">
          <?= icon($info['icon']) ?><span><?= e($name) ?></span> <b class="count" title="Photos + texts"><?= $perPage[$name] + $textsPerPage[$name] ?></b>
        </a>
      <?php endforeach; ?>
      <a href="./?view=sitewide" class="nav-item <?= $view === 'sitewide' ? 'is-active' : '' ?>"><?= icon('globe') ?><span>All pages: logo &amp; video</span> <b class="count"><?= $siteWideCount + $siteWideTexts ?></b></a>

      <p class="nav-label">Settings</p>
      <a href="./?view=history" class="nav-item <?= $view === 'history' ? 'is-active' : '' ?>"><?= icon('clock') ?><span>Upload History</span></a>
      <a href="./?view=account" class="nav-item <?= $view === 'account' ? 'is-active' : '' ?>"><?= icon('user') ?><span>Account</span></a>
    </nav>
    <div class="sidebar-foot">
      <p class="muted small">Logged in as <b><?= e($admin['username']) ?></b></p>
      <form method="post" action="./"><?= csrf_field() ?><input type="hidden" name="action" value="logout"><button class="btn btn-ghost btn-block"><?= icon('logout') ?> Log out</button></form>
    </div>
  </aside>
  <div class="backdrop" data-sidebar-toggle></div>

  <!-- ===== Main ===== -->
  <div class="main">
    <header class="topbar">
      <button type="button" class="icon-btn menu-toggle" data-sidebar-toggle aria-label="Open menu" aria-controls="sidebar"><?= icon('menu') ?></button>
      <div class="topbar-title"><h1><?= e((string) $title) ?></h1><p><?= e($subtitle) ?></p></div>
      <a href="../<?= e($view === 'page' ? SITE_PAGES[$pageName]['url'] : ($view === 'djs' ? 'resident-djs.php' : 'index.php')) ?>" target="_blank" rel="noopener" class="btn btn-ghost btn-sm"><?= icon('external') ?><span class="hide-sm">View website</span></a>
    </header>

    <main class="content">
      <?php flash_html(true); ?>

<?php if ($view === 'dashboard'):
    $replaced = count(array_filter($slots, fn($s) => !empty($s['current_file'])));
    $recentCount = (int) db()->query('SELECT COUNT(*) FROM media_uploads WHERE created_at > NOW() - INTERVAL 30 DAY')->fetchColumn();
    $adminCount = (int) db()->query('SELECT COUNT(*) FROM admins')->fetchColumn();
    $editedTexts = (int) db()->query('SELECT COUNT(*) FROM site_texts')->fetchColumn();
    $recent = db()->query('SELECT u.*, s.label, s.group_name, a.username FROM media_uploads u JOIN media_slots s ON s.id = u.slot_id LEFT JOIN admins a ON a.id = u.uploaded_by ORDER BY u.created_at DESC, u.id DESC LIMIT 8')->fetchAll();
?>
      <p class="lead">Welcome, <b><?= e($admin['username']) ?></b>! Use <b>Manage content</b> for things that change often (hours, events, DJs, menu, prices, FAQ, reviews). Use <b>Website pages</b> to change the photos and texts of each page — photos are cropped and resized automatically.</p>
      <div class="stats">
        <div class="stat"><b><?= count($slots) ?></b><span>Photos &amp; videos</span></div>
        <div class="stat"><b><?= $replaced ?></b><span>Photos replaced</span></div>
        <div class="stat"><b><?= count($textRegistry) ?></b><span>Editable texts</span></div>
        <div class="stat"><b><?= $editedTexts ?></b><span>Texts edited</span></div>
        <div class="stat"><b><?= $recentCount ?></b><span>Uploads (30 days)</span></div>
        <div class="stat"><b><?= $adminCount ?></b><span>Admin accounts</span></div>
      </div>

      <?php if ($inbox['bookings_new']): ?>
        <a href="./?view=bookings" class="notice-card">
          <?= icon('calendar') ?>
          <span><b><?= plural($inbox['bookings_new'], 'new VIP booking request') ?></b><small>Guests are waiting for your reply. Contact them, then mark the request as Confirmed or Declined.</small></span>
          <span class="btn btn-sm">Open bookings</span>
        </a>
      <?php endif; ?>
      <?php if ($pendingReviews): ?>
        <a href="./?view=list&amp;c=reviews&amp;filter=pending" class="notice-card">
          <?= icon('star') ?>
          <span><b><?= plural($pendingReviews, 'new review') ?> waiting for approval</b><small>Guests sent these from the website. Approve them to show them on the Reviews page.</small></span>
          <span class="btn btn-sm">Review now</span>
        </a>
      <?php endif; ?>

      <?php
        $done = array_column(db()->query("SELECT name, value FROM settings WHERE name LIKE 'checklist.%'")->fetchAll(), 'value', 'name');
        $sampleReviews = count(array_filter(list_items('reviews', false), fn($r) => !empty($r['data']['sample'])));
        $checklist = [
            ['music', 'Upload your music', 'The music player and music buttons stay hidden until you add an MP3.', count(music_tracks()) > 0, './?view=list&c=tracks', 'Open Music'],
            ['reviews', 'Check the sample reviews', $sampleReviews ? "$sampleReviews reviews from the old website are hidden. Show only the ones that are real guest reviews, edit or delete the rest." : 'Done.', $sampleReviews === 0, './?view=list&c=reviews', 'Open Reviews'],
            ['djs', 'Confirm the DJs and their schedule', 'The DJ names and nightly sets came from the old website. Replace them with your real DJs and set times.', !empty($done['checklist.djs']), './?view=djs', 'Open DJ Lineup'],
            ['rating', 'Confirm the rating on the Reviews page', 'The page says “4.9 / 5.0 based on 250+ Google & Guest Reviews”. Change it to your real numbers.', !empty($done['checklist.rating']), './?view=info#footer', 'Open Business Info'],
            ['guides', 'Read the Siargao Guides page', 'These tips were written as a starting point. Check that they are correct for your guests.', !empty($done['checklist.guides']), './?view=page&p=guides&tab=texts', 'Open Guides texts'],
            ['password', 'Use a strong admin password', 'Before the website goes online, choose a long password that is hard to guess.', !empty($done['checklist.password']), './?view=account', 'Open Account'],
        ];
        $left = count(array_filter($checklist, fn($c) => !$c[3]));
      ?>
      <?php if ($left): ?>
        <section class="checklist settings-card">
          <div class="checklist-head"><h2>Before going live</h2><span class="pill"><?= $left ?> of <?= count($checklist) ?> left</span></div>
          <ul>
            <?php foreach ($checklist as [$key, $title, $text, $isDone, $url, $linkLabel]): ?>
              <li class="<?= $isDone ? 'is-done' : '' ?>">
                <span class="check-dot"><?= $isDone ? icon('check') : '' ?></span>
                <span class="checklist-text"><b><?= e($title) ?></b><?php if (!$isDone): ?><small><?= e($text) ?></small><?php endif; ?></span>
                <?php if (!$isDone): ?>
                  <a href="<?= e($url) ?>" class="btn btn-ghost btn-sm"><?= e($linkLabel) ?></a>
                  <?php if (in_array($key, ['djs', 'guides', 'rating', 'password'], true)): ?>
                    <form method="post" action="./"><?= csrf_field() ?><input type="hidden" name="action" value="checklist_done"><input type="hidden" name="key" value="<?= e($key) ?>"><button class="btn btn-sm"><?= icon('check') ?> Done</button></form>
                  <?php endif; ?>
                <?php endif; ?>
              </li>
            <?php endforeach; ?>
          </ul>
        </section>
      <?php endif; ?>

      <h2 class="section-h">Things that change often</h2>
      <div class="page-grid">
        <a href="./?view=info" class="page-tile"><span class="page-icon"><?= icon('store') ?></span><b>Business Info</b><small>Hours, contact, social links</small></a>
        <a href="./?view=events" class="page-tile"><span class="page-icon"><?= icon('calendar') ?></span><b>Weekly Events</b><small>The party each night</small></a>
        <a href="./?view=djs" class="page-tile"><span class="page-icon"><?= icon('headphones') ?></span><b>DJ Lineup</b><small>Who plays when</small></a>
        <a href="./?view=list&amp;c=tracks" class="page-tile"><span class="page-icon"><?= icon('headphones') ?></span><b>Music</b><small><?= plural($listCounts['tracks'], 'track') ?></small></a>
        <a href="./?view=list&amp;c=menu" class="page-tile"><span class="page-icon"><?= icon('utensils') ?></span><b>Menu</b><small><?= plural($listCounts['menu'], 'item') ?> &amp; prices</small></a>
        <a href="./?view=vip" class="page-tile"><span class="page-icon"><?= icon('crown') ?></span><b>VIP Packages</b><small>Prices &amp; guest limits</small></a>
        <a href="./?view=list&amp;c=faq" class="page-tile"><span class="page-icon"><?= icon('help') ?></span><b>FAQ</b><small><?= plural($listCounts['faq'], 'question') ?></small></a>
        <a href="./?view=list&amp;c=reviews" class="page-tile"><span class="page-icon"><?= icon('star') ?></span><b>Reviews</b><small><?= plural($listCounts['reviews'], 'review') ?></small></a>
        <a href="./?view=list&amp;c=albums" class="page-tile"><span class="page-icon"><?= icon('image') ?></span><b>Gallery Albums</b><small><?= plural($listCounts['albums'], 'album') ?></small></a>
        <a href="./?view=list&amp;c=videos" class="page-tile"><span class="page-icon"><?= icon('image') ?></span><b>Videos</b><small><?= plural($listCounts['videos'], 'video') ?></small></a>
        <a href="./?view=list&amp;c=packages" class="page-tile"><span class="page-icon"><?= icon('crown') ?></span><b>Packages</b><small><?= plural($listCounts['packages'], 'package') ?></small></a>
      </div>

      <h2 class="section-h">Website pages · photos &amp; texts</h2>
      <div class="page-grid">
        <?php foreach (SITE_PAGES as $name => $info): if (!$perPage[$name]) continue; ?>
          <a href="./?view=page&amp;p=<?= e($info['slug']) ?>" class="page-tile"><span class="page-icon"><?= icon($info['icon']) ?></span><b><?= e($name) ?></b><small><?= plural($perPage[$name], 'photo') ?> · <?= plural($textsPerPage[$name], 'text') ?></small></a>
        <?php endforeach; ?>
        <a href="./?view=sitewide" class="page-tile"><span class="page-icon"><?= icon('globe') ?></span><b>Logo, Video &amp; Contact</b><small><?= plural($siteWideCount, 'photo') ?> · <?= plural($siteWideTexts, 'text') ?></small></a>
      </div>

      <h2 class="section-h">Recent uploads</h2>
      <?php if (!$recent): ?>
        <p class="muted">No uploads yet.</p>
      <?php else: ?>
        <ul class="recent">
          <?php foreach ($recent as $r): ?>
            <li>
              <?php if (!str_ends_with($r['file_path'], '.mp4')): ?><img src="../<?= e($r['file_path']) ?>" alt="" loading="lazy"><?php else: ?><span class="vid">▶</span><?php endif; ?>
              <span><b><?= e($r['label']) ?></b><small><?= e($r['group_name']) ?> · <?= e($r['username'] ?? '—') ?> · <?= e(time_ago($r['created_at'])) ?></small></span>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>

<?php elseif ($view === 'page' || $view === 'sitewide'):
    $list = array_values(array_filter($slots, fn($s) => in_array($view === 'sitewide' ? 'All pages' : $pageName, slot_pages($s), true)));
    $ids = array_column($list, 'id');
    $history = [];
    if ($ids) {
        $in = implode(',', array_fill(0, count($ids), '?'));
        $stmt = db()->prepare("SELECT u.id, u.slot_id, u.file_path, u.created_at, a.username FROM media_uploads u LEFT JOIN admins a ON a.id = u.uploaded_by WHERE u.slot_id IN ($in) ORDER BY u.created_at DESC, u.id DESC");
        $stmt->execute($ids);
        foreach ($stmt as $h) {
            if (count($history[$h['slot_id']] ?? []) < 8) $history[$h['slot_id']][] = $h;
        }
    }
    $groups = [];
    foreach ($list as $s) $groups[$s['group_name']][] = $s;
    // Linked slots (same subject shown in several places), from the full slot list
    $byLink = [];
    foreach ($slots as $s) if ($s['link_group']) $byLink[$s['link_group']][] = $s;

    $pageKey = $view === 'sitewide' ? 'All pages' : $pageName;
    $pageTexts = array_filter($textRegistry, fn($t) => in_array($pageKey, $t['usedOn'], true));
    uasort($pageTexts, fn($a, $b) => ($a['positions'][$pageKey] ?? 0) <=> ($b['positions'][$pageKey] ?? 0));
    $textGroups = [];
    foreach ($pageTexts as $t) $textGroups[$t['group']][] = $t;
    $overrides = text_overrides();
    $baseUrl = './?' . ($view === 'sitewide' ? 'view=sitewide' : 'view=page&p=' . SITE_PAGES[$pageName]['slug']);
    if (!$list) $tab = 'texts';
    if (!$pageTexts) $tab = 'photos';
?>
      <nav class="tabs" aria-label="Edit">
        <?php if ($list): ?><a href="<?= e($baseUrl) ?>" class="tab <?= $tab === 'photos' ? 'is-active' : '' ?>"><?= icon('image') ?> Photos <b><?= count($list) ?></b></a><?php endif; ?>
        <?php if ($pageTexts): ?><a href="<?= e($baseUrl . '&tab=texts') ?>" class="tab <?= $tab === 'texts' ? 'is-active' : '' ?>"><?= icon('pencil') ?> Texts <b><?= count($pageTexts) ?></b></a><?php endif; ?>
      </nav>

  <?php if ($tab === 'photos'): ?>
      <div class="toolbar">
        <p class="muted">Choose a photo → check the preview → <b>Upload</b>. Use <b>Crop</b> to keep the top, middle or bottom of your photo.</p>
        <input id="search" type="search" placeholder="Search photos…" aria-label="Search photos">
      </div>
      <?php if (count($groups) > 1): ?>
        <nav class="jump" aria-label="Sections on this page">
          <?php $i = 0; foreach ($groups as $g => $_): ?><a href="#g<?= $i++ ?>"><?= e($g) ?></a><?php endforeach; ?>
        </nav>
      <?php endif; ?>
      <?php $i = 0; foreach ($groups as $g => $items): ?>
        <section class="group" id="g<?= $i++ ?>">
          <h2 class="section-h"><?= e($g) ?> <small><?= count($items) ?></small></h2>
          <div class="grid">
            <?php foreach ($items as $s) {
                $linked = $s['link_group'] ? array_values(array_filter($byLink[$s['link_group']], fn($o) => $o['id'] !== $s['id'])) : [];
                slot_card($s, $history[$s['id']] ?? [], $back, $linked);
            } ?>
          </div>
        </section>
      <?php endforeach; ?>
      <p class="empty muted" hidden>No photos match your search.</p>

  <?php else: ?>
      <div class="toolbar">
        <p class="muted">Edit the text, then click <b>Save changes</b>. Changes appear on the website right away. A text marked <span class="pill">Edited</span> can be put back with <b>Undo</b>.</p>
        <input id="search" type="search" placeholder="Search texts…" aria-label="Search texts">
      </div>
      <?php if (count($textGroups) > 1): ?>
        <nav class="jump" aria-label="Sections on this page">
          <?php $i = 0; foreach ($textGroups as $g => $_): ?><a href="#t<?= $i++ ?>"><?= e($g) ?></a><?php endforeach; ?>
        </nav>
      <?php endif; ?>
      <form method="post" action="./" id="reset-text-form"><?= csrf_field() ?><input type="hidden" name="action" value="reset_text"><input type="hidden" name="back" value="<?= e($back) ?>"></form>
      <form method="post" action="./" class="texts-form" data-unsaved-warning>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save_texts">
        <input type="hidden" name="back" value="<?= e($back) ?>">
        <?php $i = 0; foreach ($textGroups as $g => $items): ?>
          <section class="group text-group" id="t<?= $i++ ?>">
            <h2 class="section-h"><?= e($g) ?> <small><?= count($items) ?></small></h2>
            <div class="text-fields">
              <?php foreach ($items as $t):
                  $edited = isset($overrides[$t['key']]);
                  $value = $edited ? $overrides[$t['key']]['value'] : $t['default'];
                  $fid = 'f-' . preg_replace('/[^a-z0-9]+/i', '-', $t['key']);
                  $others = array_values(array_filter($t['usedOn'], fn($p) => $p !== $pageKey));
              ?>
                <div class="text-field card" data-search="<?= e(strtolower($t['label'] . ' ' . $t['group'] . ' ' . $value)) ?>">
                  <div class="text-field-head">
                    <label for="<?= e($fid) ?>"><?= e($t['label']) ?></label>
                    <?php if ($edited): ?>
                      <span class="pill">Edited</span>
                      <button type="submit" form="reset-text-form" name="key" value="<?= e($t['key']) ?>" class="link-btn" data-confirm="Put “<?= e($t['label']) ?>” back to the original text?">Undo</button>
                    <?php endif; ?>
                  </div>
                  <?php if ($t['type'] === 'textarea'): ?>
                    <textarea id="<?= e($fid) ?>" name="texts[<?= e($t['key']) ?>]" rows="<?= max(2, min(8, (int) ceil(mb_strlen($value) / 70) + substr_count($value, "\n"))) ?>" maxlength="<?= MAX_TEXT_LENGTH ?>"><?= e($value) ?></textarea>
                  <?php else: ?>
                    <input id="<?= e($fid) ?>" name="texts[<?= e($t['key']) ?>]" value="<?= e($value) ?>" maxlength="<?= MAX_TEXT_LENGTH ?>">
                  <?php endif; ?>
                  <?php if ($edited): ?><p class="hint">Original: <?= e($t['default']) ?></p><?php endif; ?>
                  <?php if ($others): ?><p class="hint">Also shown on: <?= e(implode(', ', $others)) ?></p><?php endif; ?>
                </div>
              <?php endforeach; ?>
            </div>
          </section>
        <?php endforeach; ?>
        <p class="empty muted" hidden>No texts match your search.</p>
        <div class="save-bar">
          <span class="save-status muted">No unsaved changes</span>
          <button class="btn" type="submit">Save changes</button>
        </div>
      </form>
  <?php endif; ?>

<?php elseif ($view === 'info'):
    render_info_view($back);
?>

<?php elseif ($view === 'events'):
    render_events_view($back);
?>

<?php elseif ($view === 'vip'):
    render_vip_view($back);
?>

<?php elseif ($view === 'list'):
    render_list_view($listName, $back);
?>

<?php elseif ($view === 'bookings'):
    render_bookings_view($back);
?>

<?php elseif ($view === 'subscribers'):
    render_subscribers_view($back);
?>

<?php elseif ($view === 'djs'):
    render_djs_view($back);
?>

<?php elseif ($view === 'history'):
    $rows = db()->query('SELECT u.*, s.label, s.group_name, s.current_file, s.type, a.username FROM media_uploads u JOIN media_slots s ON s.id = u.slot_id LEFT JOIN admins a ON a.id = u.uploaded_by ORDER BY u.created_at DESC, u.id DESC LIMIT 100')->fetchAll();
?>
      <?php if (!$rows): ?>
        <p class="muted">No uploads yet.</p>
      <?php else: ?>
        <div class="table-wrap">
          <table class="table">
            <thead><tr><th>Photo</th><th>Where</th><th>File</th><th>By</th><th>When</th><th></th></tr></thead>
            <tbody>
              <?php foreach ($rows as $r): $live = $r['file_path'] === $r['current_file']; ?>
                <tr>
                  <td data-label="Photo"><?php if ($r['type'] === 'video'): ?><span class="vid">▶</span><?php else: ?><img src="../<?= e($r['file_path']) ?>" alt="" loading="lazy"><?php endif; ?></td>
                  <td data-label="Where"><b><?= e($r['label']) ?></b><br><small class="muted"><?= e($r['group_name']) ?></small></td>
                  <td data-label="File"><small><?= e($r['original_name']) ?><br><?= number_format($r['bytes'] / 1024) ?> KB</small></td>
                  <td data-label="By"><?= e($r['username'] ?? '—') ?></td>
                  <td data-label="When"><?= e(time_ago($r['created_at'])) ?></td>
                  <td>
                    <?php if ($live): ?><span class="pill">Live</span><?php else: ?>
                      <form method="post" action="./"><?= csrf_field() ?>
                        <input type="hidden" name="action" value="restore"><input type="hidden" name="slot" value="<?= e($r['slot_id']) ?>">
                        <input type="hidden" name="upload_id" value="<?= (int) $r['id'] ?>"><input type="hidden" name="back" value="./?view=history">
                        <button class="btn btn-ghost btn-sm">Use again</button>
                      </form>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>

<?php elseif ($view === 'account'):
    $admins = db()->query('SELECT id, username, created_at, last_login_at FROM admins ORDER BY id')->fetchAll();
    $pw = fn(string $name, string $label, string $auto, bool $min = true) =>
        '<label class="field"><span class="field-label">' . e($label) . ' <span class="req">*</span></span><span class="input-group password-group">'
        . '<input type="password" name="' . $name . '" autocomplete="' . $auto . '"' . ($min ? ' minlength="10"' : '') . ' required>'
        . '<button type="button" class="input-btn" data-toggle-password aria-label="Show password">' . icon('eye') . '</button></span></label>';
?>
      <section class="settings-section">
        <div class="settings-intro"><h2><?= icon('user') ?> Your password</h2><p>Use at least 10 characters. A longer password with words and numbers is harder to guess.</p></div>
        <form method="post" action="./" class="settings-card account-form">
          <?= csrf_field() ?><input type="hidden" name="action" value="password">
          <div class="field-grid">
            <?= $pw('current', 'Current password', 'current-password', false) ?>
          </div>
          <div class="field-grid cols-2">
            <?= $pw('pass', 'New password', 'new-password') ?>
            <?= $pw('confirm', 'Confirm new password', 'new-password') ?>
          </div>
          <div class="form-actions"><button class="btn"><?= icon('check') ?> Save password</button></div>
        </form>
      </section>

      <section class="settings-section">
        <div class="settings-intro"><h2><?= icon('user') ?> Admin accounts</h2><p>People who can log in to this admin. You can sign in with an email address as the username.</p></div>
        <div class="settings-card">
          <div class="list-head">
            <p class="muted small"><?= plural(count($admins), 'account') ?></p>
            <details class="add-item">
              <summary class="btn btn-sm"><?= icon('plus') ?> Add admin</summary>
              <div class="modal-backdrop" data-close-details></div>
              <form method="post" action="./" class="add-item-form settings-card" role="dialog" aria-modal="true" aria-label="New admin account">
                <?= csrf_field() ?><input type="hidden" name="action" value="add_admin">
                <div class="form-head"><span class="page-icon"><?= icon('user') ?></span><div><h3>New admin account</h3><p>They will be able to change everything in this admin.</p></div><button type="button" class="icon-btn modal-x" data-close-details aria-label="Close"><?= icon('x') ?></button></div>
                <div class="field-grid">
                  <label class="field"><span class="field-label">Username or email <span class="req">*</span></span><input name="user" autocomplete="off" required placeholder="e.g. manager@gmail.com"></label>
                </div>
                <div class="field-grid cols-2">
                  <?= $pw('pass', 'Password', 'new-password') ?>
                  <?= $pw('confirm', 'Confirm password', 'new-password') ?>
                </div>
                <div class="form-actions"><button type="button" class="btn btn-ghost" data-close-details>Cancel</button><button class="btn"><?= icon('plus') ?> Create admin</button></div>
              </form>
            </details>
          </div>
          <ul class="admins">
            <?php foreach ($admins as $a): $me = (int) $a['id'] === (int) $admin['id']; ?>
              <li>
                <span class="avatar"><?= e(mb_strtoupper(mb_substr($a['username'], 0, 1))) ?></span>
                <span class="admin-info"><b><?= e($a['username']) ?></b><?= $me ? ' <span class="pill">You</span>' : '' ?>
                  <small class="muted">Last login: <?= e(time_ago($a['last_login_at'])) ?></small></span>
                <?php if (!$me): ?>
                  <form method="post" action="./"><?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete_admin"><input type="hidden" name="admin_id" value="<?= (int) $a['id'] ?>">
                    <button class="btn btn-ghost btn-sm btn-danger" data-confirm="Delete the admin account “<?= e($a['username']) ?>”? They will no longer be able to log in."><?= icon('trash') ?> <span class="hide-sm">Delete</span></button>
                  </form>
                <?php endif; ?>
              </li>
            <?php endforeach; ?>
          </ul>
        </div>
      </section>
<?php endif; ?>
    </main>
  </div>
</div>
<dialog id="confirm-dialog" class="confirm-dialog">
  <form method="dialog">
    <p class="confirm-title">Are you sure?</p>
    <p data-confirm-message></p>
    <div class="form-actions"><button value="cancel" class="btn btn-ghost">Cancel</button><button value="ok" class="btn" data-confirm-ok>Yes, continue</button></div>
  </form>
</dialog>
<script src="admin.js"></script>
</body>
</html>
