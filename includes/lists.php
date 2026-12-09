<?php
// Editable lists (FAQ, menu items, reviews, gallery albums) and the small JSON config that the
// website's JavaScript uses (opening hours, weekly events, VIP packages).
// Rows live in the content_items table and are managed in the admin.
declare(strict_types=1);
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/settings.php';

/**
 * Collection definitions. Field types: text, textarea, select, number, url, rating, checkbox.
 * 'title' / 'subtitle' are used for the admin list; 'photo' adds a cropped photo to each item.
 */
const COLLECTIONS = [
    'menu' => [
        'label' => 'Menu', 'singular' => 'menu item', 'icon' => 'utensils',
        'intro' => 'Drinks and food on the Food & Drink Menus page. Pick a category for each item; change the order with the ↑ ↓ buttons.',
        'title' => 'name', 'subtitle' => ['description'], 'price' => 'price', 'group_by' => 'category',
        'fields' => [
            'category' => ['label' => 'Category', 'type' => 'select', 'options' => ['Bottles' => 'Bottles (Champagnes & Spirits tab)', 'Cocktails' => 'Signature Cocktails', 'Food' => 'Island Eats'], 'required' => true],
            'name' => ['label' => 'Name', 'type' => 'text', 'max' => 80, 'required' => true],
            'price' => ['label' => 'Price', 'type' => 'text', 'max' => 30, 'placeholder' => 'e.g. ₱280'],
            'description' => ['label' => 'Short description', 'type' => 'text', 'max' => 140, 'placeholder' => 'Optional'],
        ],
    ],
    'faq' => [
        'label' => 'FAQ', 'singular' => 'question', 'icon' => 'help',
        'intro' => 'Questions and answers on the FAQ page.',
        'title' => 'question', 'subtitle' => ['tag'],
        'fields' => [
            'tag' => ['label' => 'Small label', 'type' => 'text', 'max' => 40, 'placeholder' => 'e.g. DRESS CODE'],
            'question' => ['label' => 'Question', 'type' => 'text', 'max' => 200, 'required' => true],
            'answer' => ['label' => 'Answer', 'type' => 'textarea', 'max' => 1500, 'required' => true],
        ],
    ],
    'reviews' => [
        'label' => 'Reviews', 'singular' => 'review', 'icon' => 'star',
        'intro' => 'Guest reviews on the Reviews page. Reviews sent by visitors wait here until you approve them.',
        'title' => 'name', 'subtitle' => ['category', 'date_label'],
        'fields' => [
            'name' => ['label' => 'Guest name', 'type' => 'text', 'max' => 40, 'required' => true],
            'location' => ['label' => 'From', 'type' => 'text', 'max' => 40, 'placeholder' => 'e.g. Manila'],
            'date_label' => ['label' => 'Date', 'type' => 'text', 'max' => 30, 'placeholder' => 'e.g. Sep 2026'],
            'rating' => ['label' => 'Stars', 'type' => 'select', 'options' => ['5' => '★★★★★ 5', '4' => '★★★★ 4', '3' => '★★★ 3', '2' => '★★ 2', '1' => '★ 1'], 'required' => true],
            'category' => ['label' => 'Category', 'type' => 'select', 'options' => ['VIP Table' => 'VIP Table', 'DJ & Music' => 'DJ & Music', 'Cocktails' => 'Cocktails', 'Sunset Vibe' => 'Sunset Vibe', 'Food' => 'Food']],
            'comment' => ['label' => 'Review', 'type' => 'textarea', 'max' => 400, 'required' => true],
            'verified' => ['label' => 'Show "Verified" badge', 'type' => 'checkbox'],
        ],
    ],
    'tracks' => [
        'label' => 'Music', 'singular' => 'track', 'icon' => 'headphones',
        'intro' => 'MP3 mixes for the “Listen to SBC Vibe” player. The first track also plays from the music buttons. Until you add a track, the player and music buttons are hidden on the website.',
        'title' => 'title', 'subtitle' => ['subtitle'],
        'audio' => true,
        'fields' => [
            'title' => ['label' => 'Track title', 'type' => 'text', 'max' => 80, 'required' => true, 'placeholder' => 'e.g. DJ Kalinaw — House Set'],
            'subtitle' => ['label' => 'Short description', 'type' => 'text', 'max' => 100, 'placeholder' => 'e.g. Resident DJ mix · Deep House'],
        ],
    ],
    'albums' => [
        'label' => 'Gallery Albums', 'singular' => 'album', 'icon' => 'image',
        'intro' => 'Party albums on the Gallery page. Each album links to the full photo album (e.g. on Facebook).',
        'title' => 'title', 'subtitle' => ['date_label', 'photo_count'],
        'photo' => [1200, 720],
        'fields' => [
            'title' => ['label' => 'Album name', 'type' => 'text', 'max' => 80, 'required' => true],
            'date_label' => ['label' => 'Date', 'type' => 'text', 'max' => 20, 'placeholder' => 'e.g. 08.29.2026'],
            'photo_count' => ['label' => 'Number of photos', 'type' => 'number'],
            'link' => ['label' => 'Album link', 'type' => 'url', 'max' => 300, 'placeholder' => 'https://facebook.com/…'],
        ],
    ],
    'packages' => [
        'label' => 'Packages', 'singular' => 'package', 'icon' => 'crown',
        'intro' => 'Extra packages on the Packages page, e.g. Birthday, Bachelorette or Group packages. (The three VIP Bottle Packages are edited under VIP Packages.) Until you add one, only the VIP Bottle Packages are shown.',
        'title' => 'name', 'subtitle' => ['price', 'guests'],
        'photo' => [1200, 800],
        'fields' => [
            'name' => ['label' => 'Package name', 'type' => 'text', 'max' => 60, 'required' => true, 'placeholder' => 'e.g. Birthday Package'],
            'tag' => ['label' => 'Small label', 'type' => 'text', 'max' => 30, 'placeholder' => 'e.g. BIRTHDAYS'],
            'price' => ['label' => 'Price', 'type' => 'text', 'max' => 30, 'placeholder' => 'e.g. ₱8,000 or "Ask us"'],
            'guests' => ['label' => 'Good for', 'type' => 'text', 'max' => 40, 'placeholder' => 'e.g. Up to 8 guests'],
            'description' => ['label' => 'Description', 'type' => 'textarea', 'max' => 600, 'required' => true],
            'inclusions' => ['label' => 'What’s included (one per line)', 'type' => 'textarea', 'max' => 1000, 'placeholder' => "1 premium bottle\nBirthday cake\nReserved VIP table"],
        ],
    ],
    'videos' => [
        'label' => 'Videos', 'singular' => 'video', 'icon' => 'image',
        'intro' => 'Videos on the Video Gallery page. Paste the link to the video on YouTube, Facebook, TikTok or Instagram and upload a cover photo. The official teaser video (All pages → video) is always shown at the top.',
        'title' => 'title', 'subtitle' => ['date_label', 'platform'],
        'photo' => [1280, 720],
        'fields' => [
            'title' => ['label' => 'Video title', 'type' => 'text', 'max' => 80, 'required' => true, 'placeholder' => 'e.g. Foam Party Highlights'],
            'date_label' => ['label' => 'Date', 'type' => 'text', 'max' => 20, 'placeholder' => 'e.g. Oct 2026'],
            'platform' => ['label' => 'Where it is posted', 'type' => 'select', 'options' => ['YouTube' => 'YouTube', 'Facebook' => 'Facebook', 'TikTok' => 'TikTok', 'Instagram' => 'Instagram'], 'required' => true],
            'link' => ['label' => 'Video link', 'type' => 'url', 'max' => 300, 'required' => true, 'placeholder' => 'https://youtube.com/watch?v=…'],
        ],
    ],
];

function list_items(string $collection, bool $visibleOnly = true): array
{
    try {
        $sql = 'SELECT * FROM content_items WHERE collection = ?' . ($visibleOnly ? ' AND is_active = 1' : '') . ' ORDER BY sort_order, id';
        $stmt = db()->prepare($sql);
        $stmt->execute([$collection]);
        $rows = $stmt->fetchAll();
    } catch (Throwable $e) {
        error_log('SBC lists unavailable: ' . $e->getMessage());
        return [];
    }
    foreach ($rows as &$row) {
        $row['data'] = json_decode($row['data'], true) ?: [];
    }
    return $rows;
}

function h(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}

// ---------------------------------------------------------------- website rendering

function render_faq(): void
{
    foreach (list_items('faq') as $item) {
        $d = $item['data'];
        ?>
      <div class="faq-item bg-white/5 backdrop-blur-md border border-white/10 hover:border-amber-500/40 rounded-xl overflow-hidden transition-all duration-300 ease-out">
        <button type="button" class="faq-toggle w-full flex items-center justify-between gap-4 px-6 py-5 text-left">
          <span class="min-w-0">
            <?php if (!empty($d['tag'])): ?><span class="block text-gold text-[10px] font-bold tracking-[0.2em] mb-1.5 uppercase"><?= h($d['tag']) ?></span><?php endif; ?>
            <span class="font-semibold text-white text-sm md:text-base"><?= h($d['question'] ?? '') ?></span>
          </span>
          <i data-lucide="plus" class="faq-icon w-5 h-5 text-gold shrink-0"></i>
        </button>
        <div class="faq-answer px-6">
          <p class="text-slate-300 text-sm leading-relaxed pb-5"><?= nl2br(h($d['answer'] ?? ''), false) ?></p>
        </div>
      </div>
        <?php
    }
}

function render_menu_category(string $category): void
{
    $items = array_filter(list_items('menu'), fn($i) => ($i['data']['category'] ?? '') === $category);
    if (!$items) {
        echo '<p class="text-slate-400 text-sm">Menu coming soon.</p>';
        return;
    }
    foreach ($items as $item) {
        $d = $item['data'];
        ?>
          <div class="bg-white/5 backdrop-blur-md border border-white/10 rounded-xl px-4 py-3.5 flex items-center justify-between gap-3 hover:border-amber-500/40 transition">
            <span class="min-w-0"><span class="block text-white/80 text-sm"><?= h($d['name'] ?? '') ?></span><?php if (!empty($d['description'])): ?><span class="block text-slate-500 text-xs mt-0.5"><?= h($d['description']) ?></span><?php endif; ?></span>
            <span class="text-gold font-semibold text-sm shrink-0"><?= h($d['price'] ?? '') ?></span>
          </div>
        <?php
    }
}
function render_menu_bottles(): void { render_menu_category('Bottles'); }
function render_menu_cocktails(): void { render_menu_category('Cocktails'); }
function render_menu_food(): void { render_menu_category('Food'); }

function initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $out = '';
    foreach (array_slice($parts, 0, 2) as $p) {
        $out .= mb_strtoupper(mb_substr($p, 0, 1));
    }
    return $out ?: 'G';
}

function render_reviews(): void
{
    $gradients = ['from-amber-400 to-amber-600', 'from-emerald-300 to-emerald-500', 'from-rose-300 to-rose-500', 'from-sky-300 to-sky-500', 'from-violet-300 to-violet-500'];
    $reviews = list_items('reviews');
    if (!$reviews) {
        echo '<p class="md:col-span-2 lg:col-span-4 text-center text-slate-400 text-sm py-10 border border-dashed border-white/15 rounded-2xl">No reviews yet — be the first to share your night at SBC!</p>';
        return;
    }
    foreach ($reviews as $n => $item) {
        $d = $item['data'];
        $rating = max(1, min(5, (int) ($d['rating'] ?? 5)));
        $meta = implode(' · ', array_filter([$d['location'] ?? '', $d['date_label'] ?? '']));
        ?>
      <article class="review-card bg-white/5 backdrop-blur-md border border-white/10 rounded-2xl p-6 hover:border-amber-500/40 transition-all duration-300 ease-out flex flex-col">
        <div class="flex items-center justify-between gap-3 mb-4">
          <div class="flex items-center gap-1" aria-label="<?= $rating ?> out of 5 stars">
            <?php for ($i = 1; $i <= 5; $i++): ?><i data-lucide="star" class="w-4 h-4 <?= $i <= $rating ? 'text-gold fill-gold' : 'text-white/20' ?>"></i><?php endfor; ?>
          </div>
          <?php if (!empty($d['category'])): ?><span class="text-[10px] font-semibold tracking-wider text-gold bg-gold/10 border border-gold/30 rounded-full px-2.5 py-0.5 whitespace-nowrap uppercase"><?= h($d['category']) ?></span><?php endif; ?>
        </div>
        <p class="text-slate-300 text-sm leading-relaxed mb-6 flex-1">"<?= h($d['comment'] ?? '') ?>"</p>
        <div class="flex items-center gap-3">
          <div class="w-10 h-10 rounded-full bg-gradient-to-br <?= $gradients[$n % count($gradients)] ?> flex items-center justify-center text-night-deep font-display font-bold text-sm shrink-0" aria-hidden="true"><?= h(initials($d['name'] ?? '')) ?></div>
          <div class="min-w-0 flex-1">
            <p class="text-sm font-semibold text-white truncate"><?= h($d['name'] ?? '') ?></p>
            <?php if ($meta): ?><p class="text-xs text-slate-400 truncate"><?= h($meta) ?></p><?php endif; ?>
          </div>
          <?php if (!empty($d['verified'])): ?>
            <span class="inline-flex items-center gap-1 text-[10px] font-semibold text-emerald-400 bg-emerald-500/10 border border-emerald-400/30 rounded-full px-2 py-0.5 shrink-0" title="Verified visit"><i data-lucide="badge-check" class="w-3 h-3"></i> Verified</span>
          <?php endif; ?>
        </div>
      </article>
        <?php
    }
}

function render_gallery_albums(): void
{
    foreach (list_items('albums') as $item) {
        $d = $item['data'];
        $link = ($d['link'] ?? '') ?: setting('social.albums');
        ?>
      <a href="<?= h($link) ?>" target="_blank" rel="noopener noreferrer" class="album-card hover-lift-neon group relative rounded-2xl overflow-hidden border border-night-line transition h-56 sm:h-60">
        <div class="absolute inset-0 bg-cover-dark group-hover:scale-110 transition duration-500" style="background-image:url('<?= h($item['photo_file'] ?: 'media/logo.png') ?>');"></div>
        <div class="absolute inset-0 bg-gradient-to-t from-black/90 via-black/25 to-black/10"></div>
        <?php if (!empty($d['date_label'])): ?>
          <div class="absolute top-3 left-3 bg-night-deep/85 backdrop-blur-sm border border-white/10 rounded-md px-2.5 py-1"><span class="text-[10px] font-semibold text-gold tracking-wide"><?= h($d['date_label']) ?></span></div>
        <?php endif; ?>
        <?php if (!empty($d['photo_count'])): ?>
          <div class="absolute top-3 right-3 bg-night-deep/85 backdrop-blur-sm border border-white/10 rounded-full px-2.5 py-1 flex items-center gap-1"><i data-lucide="image" class="w-3 h-3 text-white/80"></i><span class="text-[10px] font-semibold text-white/80"><?= (int) $d['photo_count'] ?> Photos</span></div>
        <?php endif; ?>
        <div class="relative h-full flex flex-col justify-end p-4">
          <h3 class="font-display font-bold text-white text-lg leading-snug group-hover:text-gold transition"><?= h($d['title'] ?? '') ?></h3>
          <p class="text-slate-400 text-[11px] mt-1 flex items-center gap-1">View Album <i data-lucide="external-link" class="w-3 h-3"></i></p>
        </div>
      </a>
        <?php
    }
}

// ---------------------------------------------------------------- packages & videos

function package_anchor(string $name): string
{
    return 'package-' . (trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($name)), '-') ?: 'item');
}

/** Extra packages (Admin → Packages) on the Packages page. Prints nothing until one is added. */
function render_package_cards(): void
{
    $items = list_items('packages');
    if (!$items) return;
    ?>
<section class="bg-black py-14 md:py-20">
  <div class="max-w-[1440px] mx-auto px-5 md:px-10">
    <div class="section-head text-white"><h2 class="section-title">More Packages</h2></div>
    <div class="grid gap-10">
    <?php foreach ($items as $i => $item):
        $d = $item['data'];
        $inclusions = array_filter(array_map('trim', explode("\n", $d['inclusions'] ?? '')));
        ?>
      <article id="<?= h(package_anchor($d['name'] ?? '')) ?>" class="zone-block<?= $i % 2 ? ' reverse' : '' ?> scroll-mt-24">
        <div class="zone-img" style="background-image:url('<?= h($item['photo_file'] ?: 'media/logo.png') ?>');"></div>
        <div>
          <?php if (!empty($d['tag'])): ?><p class="kicker"><?= h($d['tag']) ?></p><?php endif; ?>
          <h3 class="special-card-title mt-2 text-white"><?= h($d['name'] ?? '') ?></h3>
          <?php if (!empty($d['guests'])): ?><p class="text-white/60 text-sm mt-2"><?= h($d['guests']) ?></p><?php endif; ?>
          <div class="prose-sbc"><p><?= nl2br(h($d['description'] ?? ''), false) ?></p></div>
          <?php if ($inclusions): ?>
            <ul class="package-inclusions">
              <?php foreach ($inclusions as $line): ?><li><i data-lucide="check" class="w-4 h-4 text-gold shrink-0"></i><span><?= h($line) ?></span></li><?php endforeach; ?>
            </ul>
          <?php endif; ?>
          <?php if (!empty($d['price'])): ?><p class="package-price mt-6"><?= h($d['price']) ?></p><?php endif; ?>
          <button type="button" data-book-package="<?= h($d['name'] ?? '') ?>" class="btn-finns mt-6 text-sm px-8 py-3.5">Reserve</button>
        </div>
      </article>
    <?php endforeach; ?>
    </div>
  </div>
</section>
    <?php
}

/** Video cards (Admin → Videos) on the Video Gallery page; a "coming soon" note until one is added. */
function render_video_grid(): void
{
    $items = list_items('videos');
    if (!$items) {
        $links = array_filter(['YouTube' => setting('social.youtube'), 'TikTok' => setting('social.tiktok'), 'Instagram' => setting('social.instagram'), 'Facebook' => setting('social.facebook')]);
        echo '<div class="video-empty"><p>More party videos are coming soon. Until then, catch our latest clips on social media:</p><div class="video-empty-links">';
        foreach ($links as $label => $url) {
            echo '<a href="' . h($url) . '" target="_blank" rel="noopener noreferrer" class="btn-finns-alt text-xs px-5 py-2.5">' . h($label) . '</a>';
        }
        echo '</div></div>';
        return;
    }
    echo '<div class="video-grid">';
    foreach ($items as $item) {
        $d = $item['data'];
        ?>
      <a href="<?= h($d['link'] ?? '#') ?>" target="_blank" rel="noopener noreferrer" class="video-card group">
        <span class="video-card-img" style="background-image:url('<?= h($item['photo_file'] ?: 'media/global-video-cover-image.jpg') ?>');">
          <span class="video-play"><i data-lucide="play" class="w-6 h-6"></i></span>
        </span>
        <span class="video-card-body">
          <span class="video-card-meta"><?= h(implode(' · ', array_filter([$d['platform'] ?? '', $d['date_label'] ?? '']))) ?></span>
          <span class="video-card-title"><?= h($d['title'] ?? '') ?></span>
        </span>
      </a>
        <?php
    }
    echo '</div>';
}

// ---------------------------------------------------------------- music (Admin → Music)

/** Tracks that have an uploaded MP3, in admin order. */
function music_tracks(): array
{
    static $tracks = null;
    return $tracks ??= array_values(array_filter(list_items('tracks'), fn($t) => !empty($t['photo_file'])));
}

/** "Listen to SBC Vibe" player — only shown when at least one track has been uploaded. */
function render_vibe_player(): void
{
    $tracks = music_tracks();
    if (!$tracks) return;
    $first = $tracks[0];
    ?>
    <div class="mt-12 max-w-3xl mx-auto px-4 md:px-8">
      <div class="bg-white/5 backdrop-blur-md border border-white/10 rounded-2xl p-5 sm:p-6">
        <div class="flex items-center justify-between gap-4 mb-5">
          <div class="min-w-0">
            <p class="text-gold font-semibold tracking-[0.3em] text-[10px] mb-1">NOW STREAMING</p>
            <h3 class="font-display font-bold text-white text-lg">Listen to SBC Vibe</h3>
          </div>
          <button type="button" id="sbc-player-toggle" aria-label="Play SBC Vibe mix" aria-pressed="false" class="w-14 h-14 rounded-full bg-gradient-to-br from-amber-400 to-amber-600 text-night-deep shadow-lg flex items-center justify-center hover:brightness-110 transition shrink-0">
            <i data-lucide="play" id="sbc-player-icon" class="w-6 h-6 ml-0.5"></i>
          </button>
        </div>
        <div class="flex items-center gap-3 bg-white/5 border border-white/10 rounded-xl px-4 py-3 mb-4">
          <span id="sbc-player-eq" class="eq-bars hidden gap-[3px] text-gold shrink-0"><span class="eq-bar"></span><span class="eq-bar"></span><span class="eq-bar"></span><span class="eq-bar"></span></span>
          <i data-lucide="disc-3" id="sbc-player-idle-icon" class="w-4 h-4 text-gold shrink-0"></i>
          <div class="min-w-0">
            <p id="sbc-player-track-title" class="text-white text-sm font-semibold truncate"><?= h($first['data']['title'] ?? '') ?></p>
            <p id="sbc-player-track-sub" class="text-slate-400 text-xs truncate"><?= count($tracks) > 1 ? 'Tap a track to switch' : h($first['data']['subtitle'] ?? '') ?></p>
          </div>
        </div>
        <div class="space-y-1.5" id="sbc-player-tracklist">
          <?php foreach ($tracks as $i => $t): $d = $t['data']; ?>
            <button type="button" class="sbc-track-item<?= $i === 0 ? ' active bg-gold/10' : '' ?> w-full flex items-center gap-3 rounded-lg px-3 py-2.5 transition hover:bg-white/5" data-title="<?= h($d['title'] ?? '') ?>" data-src="<?= h($t['photo_file']) ?>">
              <span class="text-gold text-xs font-bold w-4 shrink-0"><?= $i + 1 ?></span>
              <span class="flex-1 text-left min-w-0">
                <span class="block text-white text-xs font-semibold truncate"><?= h($d['title'] ?? '') ?></span>
                <?php if (!empty($d['subtitle'])): ?><span class="block text-slate-400 text-[11px] truncate"><?= h($d['subtitle']) ?></span><?php endif; ?>
              </span>
              <i data-lucide="play" class="sbc-track-play-icon <?= $i === 0 ? 'text-gold' : 'text-slate-400' ?> w-3.5 h-3.5 shrink-0"></i>
            </button>
          <?php endforeach; ?>
        </div>
        <audio id="sbc-player-audio" preload="none"><source src="<?= h($first['photo_file']) ?>" type="audio/mpeg"></audio>
      </div>
    </div>
    <?php
}

/** Floating "Island Vibe" music button — plays the first track; hidden until a track is uploaded. */
function render_floating_audio(): void
{
    $tracks = music_tracks();
    if (!$tracks) return;
    ?>
<div class="fixed bottom-4 right-4 z-50 flex items-center gap-3">
  <p id="audio-label" class="hidden sm:block bg-night-card border border-night-line text-white/80 text-xs font-medium px-3 py-1.5 rounded-full shadow-lg">Island Vibe</p>
  <button id="audio-toggle" type="button" aria-label="Play island vibe music" aria-pressed="false"
    class="w-14 h-14 rounded-full bg-gradient-to-br from-amber-400 to-amber-600 text-night-deep shadow-2xl shadow-black/50 border-2 border-night-card flex items-center justify-center hover:brightness-110 transition">
    <i data-lucide="music" id="audio-icon" class="w-6 h-6"></i>
    <span id="audio-equalizer" class="eq-bars hidden gap-[3px]"><span class="eq-bar"></span><span class="eq-bar"></span><span class="eq-bar"></span><span class="eq-bar"></span></span>
  </button>
  <audio id="vibe-audio" loop preload="none"><source src="<?= h($tracks[0]['photo_file']) ?>" type="audio/mpeg"></audio>
</div>
    <?php
}

/** Sound button on the homepage hero video — hidden until a track is uploaded. */
function render_hero_audio_toggle(): void
{
    if (!music_tracks()) return;
    ?>
  <button id="hero-audio-toggle" type="button" aria-label="Play island vibe music" aria-pressed="false"
    class="absolute top-5 right-5 md:right-10 z-20 w-11 h-11 rounded-full bg-black/40 backdrop-blur-md border border-white/40 text-white flex items-center justify-center hover:bg-gold hover:text-black hover:border-gold transition">
    <i data-lucide="volume-2" id="hero-audio-icon" class="w-5 h-5"></i>
  </button>
    <?php
}

/** Weekly events (names from the editable texts, start time / filter from settings), Monday first. */
function weekly_events(): array
{
    $events = [];
    foreach (WEEK_DAYS as $d => $dayName) {
        $key = EVENT_DAY_KEYS[$d];
        $events[] = [
            'day' => $d, 'dayName' => $dayName, 'key' => $key,
            'name' => function_exists('text_map') ? (text_map()["event.$key.title"] ?? '') : '',
            'start' => setting("event.$key.start"),
            'category' => setting("event.$key.category"),
        ];
    }
    return $events;
}

/** Opening hours as one line, grouping days with the same hours, e.g. "Sun–Thu 4:00 PM – 2:00 AM · Fri–Sat 10:00 AM – 2:00 AM". */
function hours_summary(): string
{
    $order = [0, 1, 2, 3, 4, 5, 6];
    $short = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
    $label = function (int $d): string {
        if (setting("hours.$d.closed") === '1') return 'Closed';
        return time_12h(setting("hours.$d.open")) . ' – ' . time_12h(setting("hours.$d.close"));
    };
    $groups = [];
    foreach ($order as $d) {
        $l = $label($d);
        $last = count($groups) - 1;
        if ($last >= 0 && $groups[$last]['label'] === $l) $groups[$last]['to'] = $d;
        else $groups[] = ['from' => $d, 'to' => $d, 'label' => $l];
    }
    // Sunday can join a group that ends on Saturday (e.g. "Sun–Thu" written as one range)
    if (count($groups) > 1 && $groups[0]['label'] === $groups[count($groups) - 1]['label']) {
        $first = array_shift($groups);
        $groups[count($groups) - 1]['to'] = $first['to'];
    }
    if (count($groups) === 1) return 'Open Daily · ' . $groups[0]['label'];
    $parts = [];
    foreach ($groups as $g) {
        $days = $g['from'] === $g['to'] ? $short[$g['from']] : $short[$g['from']] . '–' . $short[$g['to']];
        $parts[] = $days . ' ' . $g['label'];
    }
    return implode(' · ', $parts);
}

function render_hours_summary(): void
{
    echo h(hours_summary());
}

/** <option>s for the "Party / Event" select in the booking form. */
function render_booking_event_options(): void
{
    echo '<option value="">Select an event</option><option>General Visit</option>';
    foreach (weekly_events() as $e) {
        echo '<option>' . h($e['dayName'] . ' — ' . $e['name']) . '</option>';
    }
}

/** JSON read by assets/js/site.js: opening hours, countdown events and VIP estimator packages. */
function render_site_config(): void
{
    $hours = [];
    foreach (WEEK_DAYS as $d => $_) {
        $hours[$d] = ['open' => setting("hours.$d.open"), 'close' => setting("hours.$d.close"), 'closed' => setting("hours.$d.closed") === '1'];
    }
    $events = [];
    foreach (weekly_events() as $e) {
        [$hh, $mm] = array_map('intval', explode(':', $e['start'] ?: '21:00'));
        $events[] = ['day' => $e['day'], 'name' => $e['name'], 'hour' => $hh, 'minute' => $mm];
    }
    $texts = function_exists('text_map') ? text_map() : [];
    $price = fn(string $key) => (int) preg_replace('/\D/', '', $texts[$key] ?? '0');
    $packages = [];
    foreach (['sunset', 'champagne', 'island-king'] as $p) {
        $packages[] = ['name' => $texts["package.$p.name"] ?? $p, 'max' => (int) setting("vip.$p.max"), 'price' => $price("package.$p.price")];
    }
    $config = [
        'hours' => $hours,
        'events' => $events,
        'packages' => $packages,
        'group' => ['base' => (int) setting('vip.group.base'), 'perGuest' => (int) setting('vip.group.per_guest')],
    ];
    echo '<script type="application/json" id="sbc-config">'
        . json_encode($config, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE)
        . '</script>';
}
