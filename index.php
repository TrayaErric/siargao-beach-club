<?php require __DIR__ . '/includes/content.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Siargao Beach Club | Your Night in Siargao Starts Here</title>

<!-- Content-Security-Policy: allow only the trusted sources this page actually loads.
     'unsafe-inline'/'unsafe-eval' on script-src are required because this site uses the
     Tailwind Play CDN (in-browser JIT compiler) plus inline onclick/onerror handlers;
     'unsafe-inline' on style-src is required for Tailwind's injected <style> tag and the
     inline background-image styles.
     Note: 'frame-ancestors' is intentionally omitted here — the CSP spec ignores it when
     delivered via <meta>; it's enforced instead as a real HTTP header in vercel.json
     (alongside X-Frame-Options: DENY). -->
<meta http-equiv="Content-Security-Policy" content="
  default-src 'self';
  script-src 'self' 'unsafe-inline' 'unsafe-eval' https://cdn.tailwindcss.com https://unpkg.com https://va.vercel-scripts.com;
  style-src 'self' 'unsafe-inline' https://fonts.googleapis.com;
  font-src 'self' https://fonts.gstatic.com;
  img-src 'self' data:;
  media-src 'self';
  frame-src https://www.google.com;
  connect-src 'self' https://api.open-meteo.com https://unpkg.com https://vitals.vercel-insights.com;
  object-src 'none';
  base-uri 'self';
  form-action 'self';
">

<!-- SEO Meta Tags -->
<meta name="description" content="Siargao Beach Club is the island's ultimate nightlife destination in Cloud 9, Siargao — live DJs, fire shows, beachfront cocktails, and unforgettable island parties every night.">
<meta name="keywords" content="Siargao Beach Club, Siargao nightlife, Cloud 9 Siargao, beach club Philippines, Siargao party, beach bar Siargao, live music Siargao, fire show Siargao">
<meta name="author" content="Siargao Beach Club">
<meta name="robots" content="index, follow">
<link rel="canonical" href="https://www.siargaobeachclub.ph/">

<!-- Open Graph / Facebook -->
<meta property="og:type" content="website">
<meta property="og:site_name" content="Siargao Beach Club">
<meta property="og:title" content="Siargao Beach Club | Your Night in Siargao Starts Here">
<meta property="og:description" content="Siargao Beach Club is the island's ultimate nightlife destination in Cloud 9, Siargao — live DJs, fire shows, beachfront cocktails, and unforgettable island parties every night.">
<meta property="og:image" content="<?= m('home-video-cover-image') ?>">
<meta property="og:url" content="https://www.siargaobeachclub.ph/">
<meta property="og:locale" content="en_PH">

<!-- Twitter Card -->
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="Siargao Beach Club | Your Night in Siargao Starts Here">
<meta name="twitter:description" content="Siargao Beach Club is the island's ultimate nightlife destination in Cloud 9, Siargao — live DJs, fire shows, beachfront cocktails, and unforgettable island parties every night.">
<meta name="twitter:image" content="<?= m('home-video-cover-image') ?>">

<!-- Favicon -->
<link rel="shortcut icon" type="image/png" href="<?= m('logo') ?>">
<link rel="icon" type="image/png" href="<?= m('logo') ?>">
<link rel="apple-touch-icon" href="<?= m('logo') ?>">

<!-- Google Fonts -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Archivo:wdth,wght@125,700;125,800;125,900&family=Noto+Sans:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">

<!-- Tailwind CSS -->
<script src="https://cdn.tailwindcss.com"></script>
<script src="assets/js/tailwind.config.js"></script>

<!-- Lucide Icons -->
<script src="https://unpkg.com/lucide@latest/dist/umd/lucide.js"></script>

<link rel="stylesheet" href="assets/css/site.css">
</head>

<body class="font-body bg-night text-white antialiased overflow-x-hidden" data-page="home">

<!-- ================= HEADER ================= -->
<header id="site-header" data-top class="fixed top-0 left-0 w-full z-50 bg-black border-b border-white/10">
  <div class="max-w-[1440px] mx-auto flex items-center justify-between gap-6 px-5 md:px-10 h-[76px]">
    <!-- Logo -->
    <a href="index.php" class="flex items-center gap-3 shrink-0" aria-label="Siargao Beach Club home">
      <img src="<?= m('logo') ?>" alt="Siargao Beach Club Logo" class="w-12 h-12 rounded-full object-cover">
      <div class="hidden sm:block leading-none">
        <p class="font-display font-black text-base uppercase text-white">Siargao</p>
        <p class="text-[9px] font-bold tracking-[0.35em] text-white/60 mt-1">BEACH CLUB</p>
      </div>
    </a>

    <!-- Desktop Nav -->
    <nav class="hidden lg:flex items-center gap-9 text-[15px] font-semibold" aria-label="Main">
      <a href="menus.php" data-nav="menus" class="nav-link">Food &amp; Drink Menus</a>
      <a href="private-bookings.php" data-nav="private-bookings" class="nav-link">Private Bookings</a>
      <a href="specials.php" data-nav="specials" class="nav-link">Specials</a>
      <a href="upcoming-events.php" data-nav="upcoming-events" class="nav-link">Upcoming Events</a>
    </nav>

    <!-- Actions -->
    <div class="flex items-center gap-3">
      <span class="hidden lg:block w-px h-8 bg-white/15 mr-2"></span>
      <button type="button" data-open-modal="modal-booking" class="btn-finns hidden md:inline-block text-[13px] px-5 py-3">
        Book VIP Table
      </button>
      <button type="button" data-open-modal="modal-video" class="btn-finns-alt hidden md:inline-block text-[13px] px-5 py-3">
        Watch Our Vibe
      </button>
      <button id="menu-btn" type="button" aria-label="Open full menu" class="ml-2 text-white hover:text-gold transition">
        <i data-lucide="menu" class="w-8 h-8"></i>
      </button>
    </div>
  </div>

  <!-- Full-site menu (off-canvas, all screen sizes) -->
  <div id="mobile-menu" class="fixed inset-0 z-[95] hidden">
    <div class="absolute inset-0 bg-black/70 backdrop-blur-sm" data-mobile-menu-close></div>
    <div class="mobile-drawer absolute top-0 right-0 h-full w-full max-w-5xl bg-black border-l border-white/10 shadow-2xl translate-x-full transition-transform duration-300 ease-out flex flex-col overflow-y-auto">
      <div class="flex items-center justify-between px-6 md:px-10 h-[76px] border-b border-white/10 shrink-0">
        <a href="index.php" class="flex items-center gap-3">
          <img src="<?= m('logo') ?>" alt="Siargao Beach Club Logo" class="w-10 h-10 rounded-full object-cover">
          <span class="font-display font-black text-sm uppercase text-white">Siargao Beach Club</span>
        </a>
        <button type="button" aria-label="Close menu" data-mobile-menu-close class="w-10 h-10 flex items-center justify-center text-white hover:text-gold transition">
          <i data-lucide="x" class="w-7 h-7"></i>
        </button>
      </div>

      <nav class="grid sm:grid-cols-2 lg:grid-cols-3 gap-x-10 gap-y-10 px-6 md:px-10 py-10" aria-label="Full site">
        <div>
          <a href="venue.php" data-nav="venue" class="menu-group-title">The Venue</a>
          <ul class="menu-group-links">
            <li><a href="venue.php#main-stage">Main Stage</a></li>
            <li><a href="venue.php#red-bar">Red Bar After Party</a></li>
            <li><a href="venue.php#beachfront-lounge">Beachfront Lounge</a></li>
            <li><a href="venue.php#dj-booth-vip">DJ Booth VIP</a></li>
            <li><a href="venue.php#stage-front">Stage Front</a></li>
            <li><a href="venue.php#venue-map">Venue Map</a></li>
          </ul>
        </div>
        <div>
          <a href="menus.php" data-nav="menus" class="menu-group-title">Food &amp; Drinks Menus</a>
          <ul class="menu-group-links">
            <li><a href="menus.php">Champagnes &amp; Spirits</a></li>
            <li><a href="menus.php">Signature Cocktails</a></li>
            <li><a href="menus.php">Island Eats</a></li>
            <li><a href="specials.php#happy-hour">Happy Hour</a></li>
          </ul>
        </div>
        <div>
          <a href="upcoming-events.php" data-nav="upcoming-events" class="menu-group-title">Entertainment</a>
          <ul class="menu-group-links">
            <li><a href="upcoming-events.php">Upcoming Events</a></li>
            <li><a href="resident-djs.php">Resident DJs &amp; Live Acts</a></li>
            <li><a href="specials.php#foam-party">Foam Party</a></li>
            <li><a href="specials.php#locals-night">Locals Night</a></li>
            <li><a href="specials.php#ladies-night">Ladies Night</a></li>
          </ul>
        </div>
        <div>
          <a href="private-bookings.php" data-nav="private-bookings" class="menu-group-title">Private Bookings</a>
          <ul class="menu-group-links">
            <li><a href="private-bookings.php">VIP Tables</a></li>
            <li><a href="packages.php">Packages</a></li>
            <li><a href="private-bookings.php#vip-zones">VIP Zones</a></li>
            <li><button type="button" data-open-modal="modal-vip-terms">VIP Table Terms</button></li>
          </ul>
        </div>
        <div>
          <a href="gallery.php" data-nav="gallery" class="menu-group-title">Media</a>
          <ul class="menu-group-links">
            <li><a href="gallery.php">Photo Gallery</a></li>
            <li><a href="video-gallery.php">Video Gallery</a></li>
            <li><a href="reviews.php">Guest Reviews</a></li>
          </ul>
        </div>
        <div>
          <a href="guides.php" data-nav="guides" class="menu-group-title">Visitor Guide</a>
          <ul class="menu-group-links">
            <li><a href="location.php">Location</a></li>
            <li><a href="guides.php">Siargao Guides</a></li>
            <li><a href="faq.php">FAQ &amp; House Rules</a></li>
            <li><a href="privacy-policy.php">Privacy Policy</a></li>
            <li><a href="terms.php">Terms &amp; Conditions</a></li>
          </ul>
        </div>
      </nav>

      <div class="mt-auto px-6 md:px-10 py-6 border-t border-white/10 flex flex-col sm:flex-row gap-3">
        <button type="button" data-open-modal="modal-booking" class="btn-finns text-sm px-6 py-3.5">Book VIP Table</button>
        <a href="menus.php" class="btn-finns-alt text-center text-sm px-6 py-3.5">Food &amp; Drink Menus</a>
      </div>
    </div>
  </div>
</header>
<div class="h-[76px]" aria-hidden="true"></div>

<main>
<!-- ================= HERO VIDEO ================= -->
<section id="home" class="relative bg-black">
  <video class="block w-full aspect-video lg:aspect-auto lg:h-[calc(100vh-76px)] lg:min-h-[520px] lg:max-h-[860px] object-cover bg-black" autoplay muted loop playsinline webkit-playsinline preload="metadata" poster="<?= m('home-video-cover-image') ?>" aria-label="Siargao Beach Club party highlights">
    <source src="<?= m('hero-video') ?>" type="video/mp4">
  </video>
  <?php render_hero_audio_toggle(); ?>
</section>

<!-- ================= THE VENUE ================= -->
<section id="venue" class="section-light py-14 md:py-20">
  <div class="max-w-[1440px] mx-auto px-5 md:px-10">
    <div class="section-head">
      <h2 class="section-title"><?= t('home.venue.title') ?></h2>
      <a href="venue.php" class="hidden sm:inline-flex items-center gap-2 text-xs font-black uppercase tracking-wider hover:text-gold-dark transition">Explore the Venue <i data-lucide="arrow-up-right" class="w-4 h-4"></i></a>
    </div>
    <div class="h-carousel lg:grid-flow-row lg:grid-cols-6 lg:overflow-visible">
      <a href="venue.php#main-stage" class="venue-card w-[42vw] sm:w-[30vw] lg:w-auto">
        <div class="venue-card-img" style="background-image:url('<?= m('home-sbc-main-stage') ?>');<?= mfocus('home-sbc-main-stage') ?>"></div>
        <span class="venue-card-title pr-8"><?= t('home.venue.main-stage') ?></span>
        <i data-lucide="arrow-up-right" class="venue-card-arrow w-5 h-5"></i>
      </a>
      <a href="venue.php#red-bar" class="venue-card w-[42vw] sm:w-[30vw] lg:w-auto">
        <div class="venue-card-img" style="background-image:url('<?= m('home-red-bar-after-party') ?>');<?= mfocus('home-red-bar-after-party') ?>"></div>
        <span class="venue-card-title pr-8"><?= t('home.venue.red-bar') ?></span>
        <i data-lucide="arrow-up-right" class="venue-card-arrow w-5 h-5"></i>
      </a>
      <a href="venue.php#beachfront-lounge" class="venue-card w-[42vw] sm:w-[30vw] lg:w-auto">
        <div class="venue-card-img" style="background-image:url('<?= m('home-beachfront-lounge') ?>');<?= mfocus('home-beachfront-lounge') ?>"></div>
        <span class="venue-card-title pr-8"><?= t('home.venue.beachfront-lounge') ?></span>
        <i data-lucide="arrow-up-right" class="venue-card-arrow w-5 h-5"></i>
      </a>
      <a href="private-bookings.php" class="venue-card w-[42vw] sm:w-[30vw] lg:w-auto">
        <div class="venue-card-img" style="background-image:url('<?= m('home-vip-tables') ?>');<?= mfocus('home-vip-tables') ?>"></div>
        <span class="venue-card-title pr-8"><?= t('home.venue.vip-tables') ?></span>
        <i data-lucide="arrow-up-right" class="venue-card-arrow w-5 h-5"></i>
      </a>
      <a href="specials.php#foam-party" class="venue-card w-[42vw] sm:w-[30vw] lg:w-auto">
        <div class="venue-card-img" style="background-image:url('<?= m('home-foam-parties') ?>');<?= mfocus('home-foam-parties') ?>"></div>
        <span class="venue-card-title pr-8"><?= t('home.venue.foam-parties') ?></span>
        <i data-lucide="arrow-up-right" class="venue-card-arrow w-5 h-5"></i>
      </a>
      <a href="menus.php" class="venue-card w-[42vw] sm:w-[30vw] lg:w-auto">
        <div class="venue-card-img" style="background-image:url('<?= m('home-food-and-drinks') ?>');<?= mfocus('home-food-and-drinks') ?>"></div>
        <span class="venue-card-title pr-8"><?= t('home.venue.food-drinks') ?></span>
        <i data-lucide="arrow-up-right" class="venue-card-arrow w-5 h-5"></i>
      </a>
    </div>
  </div>
</section>

<!-- ================= WELCOME ================= -->
<section id="about" class="grid lg:grid-cols-2 bg-gold text-black">
  <div class="px-6 md:px-14 py-14 md:py-20 flex flex-col justify-center">
    <h2 class="font-display font-black uppercase leading-[0.95] text-3xl sm:text-5xl"><?= t('home.welcome.heading') ?></h2>
    <p class="mt-2 font-display font-black uppercase text-lg sm:text-2xl text-black/80"><?= t('home.welcome.subheading') ?></p>
    <p class="mt-6 text-black/80 text-base leading-relaxed max-w-xl">
      <?= t('home.welcome.text') ?>
    </p>
    <div class="mt-8 flex flex-wrap gap-x-8 gap-y-3 text-sm sm:text-base">
      <span class="welcome-icon"><i data-lucide="waves" class="w-6 h-6"></i> <?= t('home.welcome.badge1') ?></span>
      <span class="welcome-icon"><i data-lucide="id-card" class="w-6 h-6"></i> <?= t('home.welcome.badge2') ?></span>
    </div>
    <div id="operating-status-badge" class="mt-6 w-fit flex items-center gap-2 bg-black text-white px-4 py-2.5 text-sm font-black uppercase tracking-wide" role="status" aria-live="polite">
      <span class="w-4 h-4 flex items-center justify-center shrink-0" aria-hidden="true">
        <span id="operating-status-dot" class="block w-2 h-2 rounded-full bg-gold"></span>
      </span>
      <p>
        <span id="operating-status-label">OPEN DAILY</span> :
        <span id="operating-status-hours">4:00 PM – 2:00 AM</span>
      </p>
    </div>
    <div class="mt-6 flex w-fit items-center gap-2 bg-black/10 px-3 py-1.5">
      <span id="weather-badge-icon" class="text-sm leading-none">🌤️</span>
      <p id="weather-badge-text" class="text-xs font-bold uppercase tracking-wider">Cloud 9, Siargao · 30°C</p>
    </div>
  </div>
  <div class="min-h-[320px] lg:min-h-0 bg-cover bg-center" style="background-image:url('<?= m('home-book-your-vip-table') ?>');<?= mfocus('home-book-your-vip-table') ?>" role="img" aria-label="Party crowd at Siargao Beach Club"></div>
</section>

<!-- ================= BOOK BANNER ================= -->
<section class="section-white py-16 md:py-20 text-center">
  <div class="max-w-4xl mx-auto px-5">
    <h2 class="font-display font-black uppercase text-gold-dark leading-[0.95] text-3xl sm:text-5xl md:text-6xl"><?= t('home.book.heading') ?></h2>
    <p class="mt-4 font-black uppercase tracking-wide text-black/70 text-sm sm:text-base"><?= t('home.book.text') ?></p>
    <button type="button" data-open-modal="modal-booking" class="btn-finns mt-8 text-sm px-10 py-4 !bg-black !text-white hover:!bg-gold hover:!text-black">Book Now</button>
  </div>
</section>

<!-- ================= STATS ================= -->
<section class="bg-black">
  <div class="grid sm:grid-cols-2 lg:grid-cols-3">
    <a href="upcoming-events.php" class="stat-tile"><div class="stat-tile-img" style="background-image:url('<?= m('home-party-nights-a-week') ?>');<?= mfocus('home-party-nights-a-week') ?>"></div><p><span class="stat-num"><?= t('home.stats.1-number') ?></span><span class="stat-label"><?= t('home.stats.1-label') ?></span></p></a>
    <a href="venue.php" class="stat-tile"><div class="stat-tile-img" style="background-image:url('<?= m('home-stages') ?>');<?= mfocus('home-stages') ?>"></div><p><span class="stat-num"><?= t('home.stats.2-number') ?></span><span class="stat-label"><?= t('home.stats.2-label') ?></span></p></a>
    <a href="private-bookings.php#vip-zones" class="stat-tile"><div class="stat-tile-img" style="background-image:url('<?= m('home-vip-zones') ?>');<?= mfocus('home-vip-zones') ?>"></div><p><span class="stat-num"><?= t('home.stats.3-number') ?></span><span class="stat-label"><?= t('home.stats.3-label') ?></span></p></a>
    <a href="specials.php#foam-party" class="stat-tile"><div class="stat-tile-img" style="background-image:url('<?= m('home-foam-parties-weekly') ?>');<?= mfocus('home-foam-parties-weekly') ?>"></div><p><span class="stat-num"><?= t('home.stats.4-number') ?></span><span class="stat-label"><?= t('home.stats.4-label') ?></span></p></a>
    <a href="resident-djs.php" class="stat-tile"><div class="stat-tile-img" style="background-image:url('<?= m('home-resident-djs-and-acts') ?>');<?= mfocus('home-resident-djs-and-acts') ?>"></div><p><span class="stat-num"><?= t('home.stats.5-number') ?></span><span class="stat-label"><?= t('home.stats.5-label') ?></span></p></a>
    <a href="resident-djs.php" class="stat-tile"><div class="stat-tile-img" style="background-image:url('<?= m('home-bands-and-firedancers') ?>');<?= mfocus('home-bands-and-firedancers') ?>"></div><p><span class="stat-num"><?= t('home.stats.6-number') ?></span><span class="stat-label"><?= t('home.stats.6-label') ?></span></p></a>
  </div>
  <div class="max-w-[1440px] mx-auto px-5 md:px-10 py-12 grid sm:grid-cols-3 gap-y-3 gap-x-10 text-white/80 text-sm">
    <ul class="space-y-3 list-disc list-inside marker:text-gold"><li><?= t('home.amenities.1') ?></li><li><?= t('home.amenities.2') ?></li><li><?= t('home.amenities.3') ?></li><li><?= t('home.amenities.4') ?></li></ul>
    <ul class="space-y-3 list-disc list-inside marker:text-gold"><li><?= t('home.amenities.5') ?></li><li><?= t('home.amenities.6') ?></li><li><?= t('home.amenities.7') ?></li><li><?= t('home.amenities.8') ?></li></ul>
    <ul class="space-y-3 list-disc list-inside marker:text-gold"><li><?= t('home.amenities.9') ?></li><li><?= t('home.amenities.10') ?></li><li><?= t('home.amenities.11') ?></li><li><?= t('home.amenities.12') ?></li></ul>
  </div>
</section>

<!-- ================= SPECIALS ================= -->
<section id="specials" class="section-light py-14 md:py-20">
  <div class="max-w-[1440px] mx-auto px-5 md:px-10">
    <div class="section-head">
      <h2 class="section-title"><?= t('home.specials.title') ?></h2>
      <div class="flex items-center gap-2">
        <button type="button" class="carousel-arrow" data-carousel-prev="specials-track" aria-label="Previous special"><i data-lucide="chevron-left" class="w-5 h-5"></i></button>
        <button type="button" class="carousel-arrow" data-carousel-next="specials-track" aria-label="Next special"><i data-lucide="chevron-right" class="w-5 h-5"></i></button>
      </div>
    </div>
    <div id="specials-track" class="h-carousel">
      <a href="specials.php#happy-hour" class="special-card">
        <div class="special-card-img" style="background-image:url('<?= m('home-happy-hour') ?>');<?= mfocus('home-happy-hour') ?>"></div>
        <div class="special-card-body"><p class="special-card-kicker"><?= t('special.happy-hour.kicker') ?></p><h3 class="special-card-title"><?= t('special.happy-hour.title') ?></h3><p class="special-card-text"><?= t('special.happy-hour.short') ?></p></div>
      </a>
      <a href="specials.php#foam-party" class="special-card">
        <div class="special-card-img" style="background-image:url('<?= m('home-foam-party') ?>');<?= mfocus('home-foam-party') ?>"></div>
        <div class="special-card-body"><p class="special-card-kicker"><?= t('special.foam-party.kicker') ?></p><h3 class="special-card-title"><?= t('special.foam-party.title') ?></h3><p class="special-card-text"><?= t('special.foam-party.short') ?></p></div>
      </a>
      <a href="specials.php#locals-night" class="special-card">
        <div class="special-card-img" style="background-image:url('<?= m('home-locals-night') ?>');<?= mfocus('home-locals-night') ?>"></div>
        <div class="special-card-body"><p class="special-card-kicker"><?= t('special.locals-night.kicker') ?></p><h3 class="special-card-title"><?= t('special.locals-night.title') ?></h3><p class="special-card-text"><?= t('special.locals-night.short') ?></p></div>
      </a>
      <a href="specials.php#ladies-night" class="special-card">
        <div class="special-card-img" style="background-image:url('<?= m('home-ladies-night') ?>');<?= mfocus('home-ladies-night') ?>"></div>
        <div class="special-card-body"><p class="special-card-kicker"><?= t('special.ladies-night.kicker') ?></p><h3 class="special-card-title"><?= t('special.ladies-night.title') ?></h3><p class="special-card-text"><?= t('special.ladies-night.short') ?></p></div>
      </a>
      <a href="specials.php#midweek" class="special-card">
        <div class="special-card-img" style="background-image:url('<?= m('home-midweek') ?>');<?= mfocus('home-midweek') ?>"></div>
        <div class="special-card-body"><p class="special-card-kicker"><?= t('special.midweek.kicker') ?></p><h3 class="special-card-title"><?= t('special.midweek.title') ?></h3><p class="special-card-text"><?= t('special.midweek.short') ?></p></div>
      </a>
      <a href="private-bookings.php#vip-packages" class="special-card">
        <div class="special-card-img" style="background-image:url('<?= m('home-vip-bottle-packages') ?>');<?= mfocus('home-vip-bottle-packages') ?>"></div>
        <div class="special-card-body"><p class="special-card-kicker"><?= t('special.vip-packages.kicker') ?></p><h3 class="special-card-title"><?= t('special.vip-packages.title') ?></h3><p class="special-card-text"><?= t('special.vip-packages.short') ?></p></div>
      </a>
    </div>
  </div>
</section>

<!-- ================= UPCOMING EVENTS ================= -->
<section id="events" class="bg-black py-14 md:py-20">
  <div class="max-w-[1440px] mx-auto px-5 md:px-10">
    <div class="section-head text-white">
      <h2 class="section-title"><?= t('home.events.title') ?></h2>
      <div class="flex items-center gap-2">
        <button type="button" class="carousel-arrow" data-carousel-prev="events-track" aria-label="Previous event"><i data-lucide="chevron-left" class="w-5 h-5"></i></button>
        <button type="button" class="carousel-arrow" data-carousel-next="events-track" aria-label="Next event"><i data-lucide="chevron-right" class="w-5 h-5"></i></button>
      </div>
    </div>
    <div id="events-track" class="h-carousel" data-event-list>
      <a href="event-monday.php" class="event-card text-left group" data-day="1" aria-label="Locals Night — details and line-up">
  <div class="overflow-hidden"><div class="event-card-img" style="background-image:url('<?= m('event-cards-locals-night') ?>');<?= mfocus('event-cards-locals-night') ?>"></div></div>
  <div class="event-card-body">
    <div class="event-date"><span class="event-day-num">--</span><span class="event-month">---</span></div>
    <div class="min-w-0">
      <h3 class="event-title"><?= t('event.monday.title') ?></h3>
      <p class="event-desc"><?= t('event.monday.desc') ?></p>
      <p class="event-when mt-2"><?= t('event.monday.when') ?></p>
    </div>
  </div>
</a>
<a href="event-tuesday.php" class="event-card text-left group" data-day="2" aria-label="Foam Party — details and line-up">
  <div class="overflow-hidden"><div class="event-card-img" style="background-image:url('<?= m('event-cards-foam-party') ?>');<?= mfocus('event-cards-foam-party') ?>"></div></div>
  <div class="event-card-body">
    <div class="event-date"><span class="event-day-num">--</span><span class="event-month">---</span></div>
    <div class="min-w-0">
      <h3 class="event-title"><?= t('event.tuesday.title') ?></h3>
      <p class="event-desc"><?= t('event.tuesday.desc') ?></p>
      <p class="event-when mt-2"><?= t('event.tuesday.when') ?></p>
    </div>
  </div>
</a>
<a href="event-wednesday.php" class="event-card text-left group" data-day="3" aria-label="Midweek — details and line-up">
  <div class="overflow-hidden"><div class="event-card-img" style="background-image:url('<?= m('event-cards-midweek') ?>');<?= mfocus('event-cards-midweek') ?>"></div></div>
  <div class="event-card-body">
    <div class="event-date"><span class="event-day-num">--</span><span class="event-month">---</span></div>
    <div class="min-w-0">
      <h3 class="event-title"><?= t('event.wednesday.title') ?></h3>
      <p class="event-desc"><?= t('event.wednesday.desc') ?></p>
      <p class="event-when mt-2"><?= t('event.wednesday.when') ?></p>
    </div>
  </div>
</a>
<a href="event-thursday.php" class="event-card text-left group" data-day="4" aria-label="Retrospect — details and line-up">
  <div class="overflow-hidden"><div class="event-card-img" style="background-image:url('<?= m('event-cards-retrospect') ?>');<?= mfocus('event-cards-retrospect') ?>"></div></div>
  <div class="event-card-body">
    <div class="event-date"><span class="event-day-num">--</span><span class="event-month">---</span></div>
    <div class="min-w-0">
      <h3 class="event-title"><?= t('event.thursday.title') ?></h3>
      <p class="event-desc"><?= t('event.thursday.desc') ?></p>
      <p class="event-when mt-2"><?= t('event.thursday.when') ?></p>
    </div>
  </div>
</a>
<a href="event-friday.php" class="event-card text-left group" data-day="5" aria-label="Live Sessions — details and line-up">
  <div class="overflow-hidden"><div class="event-card-img" style="background-image:url('<?= m('event-cards-live-sessions') ?>');<?= mfocus('event-cards-live-sessions') ?>"></div></div>
  <div class="event-card-body">
    <div class="event-date"><span class="event-day-num">--</span><span class="event-month">---</span></div>
    <div class="min-w-0">
      <h3 class="event-title"><?= t('event.friday.title') ?></h3>
      <p class="event-desc"><?= t('event.friday.desc') ?></p>
      <p class="event-when mt-2"><?= t('event.friday.when') ?></p>
    </div>
  </div>
</a>
<a href="event-saturday.php" class="event-card text-left group" data-day="6" aria-label="Foam Party — details and line-up">
  <div class="overflow-hidden"><div class="event-card-img" style="background-image:url('<?= m('event-cards-foam-party-2') ?>');<?= mfocus('event-cards-foam-party-2') ?>"></div></div>
  <div class="event-card-body">
    <div class="event-date"><span class="event-day-num">--</span><span class="event-month">---</span></div>
    <div class="min-w-0">
      <h3 class="event-title"><?= t('event.saturday.title') ?></h3>
      <p class="event-desc"><?= t('event.saturday.desc') ?></p>
      <p class="event-when mt-2"><?= t('event.saturday.when') ?></p>
    </div>
  </div>
</a>
<a href="event-sunday.php" class="event-card text-left group" data-day="0" aria-label="Ladies Night — details and line-up">
  <div class="overflow-hidden"><div class="event-card-img" style="background-image:url('<?= m('event-cards-ladies-night') ?>');<?= mfocus('event-cards-ladies-night') ?>"></div></div>
  <div class="event-card-body">
    <div class="event-date"><span class="event-day-num">--</span><span class="event-month">---</span></div>
    <div class="min-w-0">
      <h3 class="event-title"><?= t('event.sunday.title') ?></h3>
      <p class="event-desc"><?= t('event.sunday.desc') ?></p>
      <p class="event-when mt-2"><?= t('event.sunday.when') ?></p>
    </div>
  </div>
</a>

    </div>
    <div class="mt-8 text-center">
      <a href="upcoming-events.php" class="btn-finns-alt inline-block text-sm px-8 py-3.5">View All Events</a>
    </div>
  </div>
</section>

<!-- ================= WHO'S PLAYING (DJ lineup tonight) ================= -->
<section id="whos-playing" class="bg-[#0d0d0d] border-t border-white/10 py-14 md:py-20 scroll-mt-24">
  <?php render_dj_tonight(); ?>
</section>

<!-- ================= ABOUT TEXT ================= -->
<section class="section-white py-16 md:py-20">
  <div class="max-w-5xl mx-auto px-5 text-center">
    <h2 class="font-display font-black uppercase text-2xl md:text-3xl leading-tight"><?= t('home.about.heading') ?></h2>
    <div class="prose-sbc mt-6 text-left md:text-center">
      <p><?= t('home.about.p1') ?></p>
      <p><?= t('home.about.p2') ?></p>
      <p><?= t('home.about.p3') ?></p>
    </div>
    <div class="mt-8 flex flex-wrap justify-center gap-3">
      <a href="venue.php" class="inline-flex items-center gap-2 text-sm font-black uppercase tracking-wider border-b-2 border-black pb-1 hover:text-gold-dark hover:border-gold-dark transition">Read More <i data-lucide="chevron-down" class="w-4 h-4"></i></a>
    </div>
    <button type="button" data-open-modal="modal-booking" class="btn-finns mt-8 text-sm px-10 py-4">Book Now</button>
  </div>
</section>

<!-- ================= GUIDES ================= -->
<section id="guides" class="section-light py-14 md:py-20">
  <div class="max-w-[1440px] mx-auto px-5 md:px-10">
    <div class="section-head">
      <h2 class="section-title"><?= t('home.guides.title') ?></h2>
      <a href="guides.php" class="hidden sm:inline-flex items-center gap-2 text-xs font-black uppercase tracking-wider hover:text-gold-dark transition">All Guides <i data-lucide="arrow-up-right" class="w-4 h-4"></i></a>
    </div>
    <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
      <a href="guides.php#do" class="guide-tile"><div class="guide-tile-img" style="background-image:url('<?= m('guide-tiles-do') ?>');<?= mfocus('guide-tiles-do') ?>"></div><span class="guide-tile-title"><?= t('guide.do.title') ?> <i data-lucide="arrow-up-right" class="w-5 h-5"></i></span></a>
<a href="guides.php#eat-drink" class="guide-tile"><div class="guide-tile-img" style="background-image:url('<?= m('guide-tiles-eat-and-drink') ?>');<?= mfocus('guide-tiles-eat-and-drink') ?>"></div><span class="guide-tile-title"><?= t('guide.eat-drink.title') ?> <i data-lucide="arrow-up-right" class="w-5 h-5"></i></span></a>
<a href="guides.php#locations" class="guide-tile"><div class="guide-tile-img" style="background-image:url('<?= m('guide-tiles-locations') ?>');<?= mfocus('guide-tiles-locations') ?>"></div><span class="guide-tile-title"><?= t('guide.locations.title') ?> <i data-lucide="arrow-up-right" class="w-5 h-5"></i></span></a>
<a href="guides.php#getting-here" class="guide-tile"><div class="guide-tile-img" style="background-image:url('<?= m('guide-tiles-getting-here') ?>');<?= mfocus('guide-tiles-getting-here') ?>"></div><span class="guide-tile-title"><?= t('guide.getting-here.title') ?> <i data-lucide="arrow-up-right" class="w-5 h-5"></i></span></a>
<a href="guides.php#see" class="guide-tile"><div class="guide-tile-img" style="background-image:url('<?= m('guide-tiles-see') ?>');<?= mfocus('guide-tiles-see') ?>"></div><span class="guide-tile-title"><?= t('guide.see.title') ?> <i data-lucide="arrow-up-right" class="w-5 h-5"></i></span></a>
<a href="guides.php#party" class="guide-tile"><div class="guide-tile-img" style="background-image:url('<?= m('guide-tiles-party') ?>');<?= mfocus('guide-tiles-party') ?>"></div><span class="guide-tile-title"><?= t('guide.party.title') ?> <i data-lucide="arrow-up-right" class="w-5 h-5"></i></span></a>

    </div>
  </div>
</section>
</main>

<!-- ================= FOOTER ================= -->
<footer id="contact" class="scroll-mt-24">

  <!-- Contact Us + map -->
  <div class="bg-[#f4f4f2] text-black">
    <div class="max-w-[1440px] mx-auto px-5 md:px-10 py-14 md:py-20 grid lg:grid-cols-2 gap-10 items-center">
      <div class="lg:pl-10">
        <h2 class="section-title text-black">Contact Us</h2>
        <p class="mt-5 text-black/70 text-base leading-relaxed">
          <?= t('contact.address') ?>
        </p>
        <p class="mt-2 text-black/50 text-sm"><?= t('contact.directions') ?></p>
        <div class="mt-6 flex items-center gap-3">
          <a href="mailto:<?= t_raw('contact.email') ?>" aria-label="Email" class="contact-icon"><i data-lucide="mail" class="w-5 h-5"></i></a>
          <a href="tel:<?= t_tel('contact.phone') ?>" aria-label="Call 0915 808 5135" class="contact-icon"><i data-lucide="phone" class="w-5 h-5"></i></a>
          <a href="https://wa.me/<?= s('contact.whatsapp') ?>" target="_blank" rel="noopener noreferrer" aria-label="WhatsApp" class="contact-icon">
            <svg viewBox="0 0 32 32" class="w-5 h-5" fill="currentColor" aria-hidden="true"><path d="M16.02 3C9.4 3 4 8.4 4 15.02c0 2.23.62 4.35 1.7 6.16L3 29l7.98-2.63a12.9 12.9 0 0 0 5.04 1.02h.01c6.62 0 12.02-5.4 12.02-12.02C28.05 8.4 22.65 3 16.02 3Zm0 21.98h-.01a10 10 0 0 1-5.1-1.4l-.36-.21-4.73 1.56 1.58-4.6-.24-.38a9.9 9.9 0 0 1-1.53-5.33c0-5.5 4.48-9.97 9.99-9.97 2.67 0 5.18 1.04 7.06 2.93a9.9 9.9 0 0 1 2.92 7.05c0 5.51-4.48 9.35-9.58 9.35Z"/></svg>
          </a>
          <a href="location.php" aria-label="Directions" class="contact-icon"><i data-lucide="map-pin" class="w-5 h-5"></i></a>
        </div>
        <ul class="mt-6 space-y-1.5 text-sm text-black/70">
          <li><a href="tel:<?= t_tel('contact.phone') ?>" class="hover:underline"><?= t('contact.phone') ?></a></li>
          <li><a href="mailto:<?= t_raw('contact.email') ?>" class="hover:underline"><?= t('contact.email') ?></a></li>
        </ul>
      </div>
      <div class="relative aspect-[4/3] lg:aspect-[16/10] w-full overflow-hidden rounded-md bg-black/10">
        <iframe
          src="https://www.google.com/maps?q=<?= s_q('map.query') ?>&output=embed"
          class="absolute inset-0 w-full h-full border-0"
          loading="lazy"
          referrerpolicy="no-referrer-when-downgrade"
          title="Siargao Beach Club Location Map">
        </iframe>
      </div>
    </div>
  </div>

  <!-- Brand + newsletter -->
  <div class="bg-black border-t border-white/10">
    <div class="max-w-[1440px] mx-auto px-5 md:px-10 py-12 grid lg:grid-cols-2 gap-10 items-center">
      <div>
        <a href="index.php" class="flex items-center gap-3">
          <img src="<?= m('logo') ?>" alt="Siargao Beach Club Logo" class="w-16 h-16 rounded-full object-cover">
          <div class="leading-none">
            <p class="font-display font-black text-lg uppercase text-white">Siargao</p>
            <p class="text-[10px] font-bold tracking-[0.35em] text-white/60 mt-1">BEACH CLUB</p>
          </div>
        </a>
        <p class="mt-4 text-white/50 text-sm max-w-sm"><?= t('footer.tagline') ?></p>
        <p class="mt-2 text-white/35 text-[11px] font-bold uppercase tracking-wider"><?= t('footer.services') ?></p>
      </div>
      <div class="lg:justify-self-end w-full max-w-md">
        <p class="text-white font-bold text-lg leading-snug"><?= t('footer.newsletter') ?></p>
        <form id="subscribe-form" novalidate class="mt-4 flex items-stretch bg-white overflow-hidden ring-2 ring-transparent transition rounded-sm">
          <input type="email" id="subscribe-email" required aria-label="Email address" placeholder="Enter your email address" class="flex-1 min-w-0 px-4 py-3 text-sm text-black placeholder-gray-500 outline-none">
          <button type="submit" id="subscribe-btn" class="shrink-0 bg-gradient-to-r from-gold-light to-gold text-night-deep font-black uppercase tracking-wider text-xs px-6 py-3 transition whitespace-nowrap">Join Now</button>
        </form>
        <label class="mt-3 flex items-start gap-2.5 text-xs text-white/60 leading-relaxed cursor-pointer">
          <input type="checkbox" id="subscribe-consent" value="1" class="mt-0.5 w-4 h-4 shrink-0 accent-[#F6C445] cursor-pointer">
          <span>I agree to receive Siargao Beach Club updates by email and to the <button type="button" data-open-modal="modal-privacy" class="underline hover:text-gold">Privacy Policy</button>. You can unsubscribe at any time.</span>
        </label>
      </div>
    </div>

    <!-- Legal links -->
    <nav aria-label="Legal" class="max-w-[1440px] mx-auto px-5 md:px-10 py-5 border-t border-white/10 flex flex-wrap items-center justify-center gap-x-8 gap-y-2 text-sm text-white/70">
      <a href="faq.php" class="hover:text-gold transition">FAQ</a>
      <a href="faq.php" class="hover:text-gold transition">House Rules</a>
      <button type="button" data-open-modal="modal-vip-terms" class="hover:text-gold transition">VIP Terms</button>
      <a href="privacy-policy.php" class="hover:text-gold transition">Privacy Policy</a>
      <a href="terms.php" class="hover:text-gold transition">Terms &amp; Conditions</a>
      <a href="location.php" class="hover:text-gold transition">Location</a>
      <a href="guides.php" class="hover:text-gold transition">Visitor Guide</a>
    </nav>

    <!-- Copyright + socials -->
    <div class="max-w-[1440px] mx-auto px-5 md:px-10 py-6 border-t border-white/10 flex flex-col md:flex-row items-center justify-between gap-5">
      <p class="text-white/45 text-xs text-center md:text-left">
        Copyright © <span id="footer-year">2026</span> Siargao Beach Club. All Rights Reserved.
        <span class="text-white/20 mx-1">·</span>
        <span class="text-white/30">Designed &amp; Developed by IAO DEVS</span>
      </p>
      <div class="flex items-center gap-3">
        <a href="https://wa.me/<?= s('contact.whatsapp') ?>" target="_blank" rel="noopener noreferrer" aria-label="WhatsApp" class="footer-social">
          <svg viewBox="0 0 32 32" class="w-4 h-4" fill="currentColor" aria-hidden="true"><path d="M16.02 3C9.4 3 4 8.4 4 15.02c0 2.23.62 4.35 1.7 6.16L3 29l7.98-2.63a12.9 12.9 0 0 0 5.04 1.02h.01c6.62 0 12.02-5.4 12.02-12.02C28.05 8.4 22.65 3 16.02 3Z"/></svg>
        </a>
        <a href="<?= s('social.facebook') ?>" target="_blank" rel="noopener noreferrer" aria-label="Facebook" class="footer-social">
          <svg viewBox="0 0 24 24" fill="currentColor" class="w-4 h-4" aria-hidden="true"><path d="M22 12.07C22 6.48 17.52 2 12 2S2 6.48 2 12.07c0 5.02 3.66 9.18 8.44 9.93v-7.03H7.9v-2.9h2.54V9.85c0-2.51 1.49-3.89 3.77-3.89 1.09 0 2.23.2 2.23.2v2.46h-1.26c-1.24 0-1.63.77-1.63 1.56v1.88h2.78l-.44 2.9h-2.34V22c4.78-.75 8.44-4.91 8.44-9.93z"/></svg>
        </a>
        <a href="<?= s('social.instagram') ?>" target="_blank" rel="noopener noreferrer" aria-label="Instagram" class="footer-social">
          <svg viewBox="0 0 24 24" fill="currentColor" class="w-4 h-4" aria-hidden="true"><path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z"/></svg>
        </a>
        <a href="<?= s('social.tiktok') ?>" target="_blank" rel="noopener noreferrer" aria-label="TikTok" class="footer-social">
          <svg viewBox="0 0 24 24" fill="currentColor" class="w-4 h-4" aria-hidden="true"><path d="M16.6 5.82c-.7-.77-1.13-1.76-1.22-2.82h-3.05v13.14c0 1.5-1.22 2.72-2.72 2.72a2.72 2.72 0 0 1-2.72-2.72 2.72 2.72 0 0 1 2.72-2.72c.28 0 .55.04.8.12v-3.1a5.8 5.8 0 0 0-.8-.06A5.78 5.78 0 0 0 3.83 16.1a5.78 5.78 0 0 0 5.78 5.78 5.78 5.78 0 0 0 5.78-5.78V8.97a8.9 8.9 0 0 0 5.2 1.67V7.6a5.86 5.86 0 0 1-4-1.78z"/></svg>
        </a>
        <a href="<?= s('social.youtube') ?>" target="_blank" rel="noopener noreferrer" aria-label="YouTube" class="footer-social">
          <svg viewBox="0 0 24 24" fill="currentColor" class="w-4 h-4" aria-hidden="true"><path d="M23.498 6.186a2.994 2.994 0 0 0-2.107-2.117C19.505 3.5 12 3.5 12 3.5s-7.505 0-9.391.569A2.994 2.994 0 0 0 .502 6.186 31.26 31.26 0 0 0 0 12a31.26 31.26 0 0 0 .502 5.814 2.994 2.994 0 0 0 2.107 2.117C4.495 20.5 12 20.5 12 20.5s7.505 0 9.391-.569a2.994 2.994 0 0 0 2.107-2.117A31.26 31.26 0 0 0 24 12a31.26 31.26 0 0 0-.502-5.814zM9.75 15.5v-7l6.5 3.5-6.5 3.5z"/></svg>
        </a>
        <a href="#top" id="back-to-top" aria-label="Back to top" class="footer-social"><i data-lucide="arrow-up" class="w-4 h-4"></i></a>
      </div>
    </div>
  </div>
</footer>

<!-- Newsletter success toast -->
<div id="subscribe-toast" role="status" aria-live="polite" class="fixed bottom-24 left-1/2 z-[60] w-[calc(100%-2rem)] max-w-sm -translate-x-1/2 translate-y-4 opacity-0 pointer-events-none transition duration-300">
  <div class="flex items-center gap-3 bg-night-card/90 backdrop-blur-xl border border-emerald-400/40 rounded-2xl shadow-2xl shadow-black/50 px-4 py-3">
    <span class="w-8 h-8 rounded-full bg-emerald-500/15 border border-emerald-400/40 flex items-center justify-center shrink-0">
      <i data-lucide="check" class="w-4 h-4 text-emerald-400"></i>
    </span>
    <p class="text-white/90 text-sm leading-snug">Welcome to the SBC VIP List! <span class="text-slate-400">Check your inbox soon.</span></p>
  </div>
</div>

<!-- ================= FLOATING AUDIO VIBE PLAYER ================= -->
<!-- Plays the first track from Admin → Music; hidden until one is uploaded -->
<?php render_floating_audio(); ?>

<!-- ================= FLOATING WHATSAPP VIP BUTTON ================= -->
<div class="fixed bottom-4 left-4 z-50 flex items-center gap-3">
  <a href="https://wa.me/<?= s('contact.whatsapp') ?>?text=Hi%20Siargao%20Beach%20Club!%20I'd%20like%20to%20inquire%20about%20a%20VIP%20table%20reservation."
     target="_blank" rel="noopener noreferrer" aria-label="Chat with us on WhatsApp for VIP table reservations"
     class="whatsapp-pulse relative w-14 h-14 rounded-full bg-[#25D366] text-white shadow-2xl shadow-black/50 border-2 border-night-card flex items-center justify-center hover:brightness-110 transition">
    <svg viewBox="0 0 32 32" class="w-7 h-7" fill="currentColor" aria-hidden="true">
      <path d="M16.02 3C9.4 3 4 8.4 4 15.02c0 2.23.62 4.35 1.7 6.16L3 29l7.98-2.63a12.9 12.9 0 0 0 5.04 1.02h.01c6.62 0 12.02-5.4 12.02-12.02C28.05 8.4 22.65 3 16.02 3Zm0 21.98h-.01a10 10 0 0 1-5.1-1.4l-.36-.21-4.73 1.56 1.58-4.6-.24-.38a9.9 9.9 0 0 1-1.53-5.33c0-5.5 4.48-9.97 9.99-9.97 2.67 0 5.18 1.04 7.06 2.93a9.9 9.9 0 0 1 2.92 7.05c0 5.51-4.48 9.35-9.58 9.35Zm5.47-7.44c-.3-.15-1.77-.87-2.04-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.17-.17.2-.35.22-.65.07-.3-.15-1.25-.46-2.38-1.47-.88-.79-1.47-1.75-1.65-2.05-.17-.3-.02-.46.13-.61.13-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.07-.15-.67-1.61-.92-2.2-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.79.37-.27.3-1.04 1.02-1.04 2.48s1.07 2.87 1.22 3.07c.15.2 2.1 3.2 5.08 4.49.71.31 1.26.49 1.69.63.71.23 1.36.19 1.87.12.57-.09 1.77-.72 2.02-1.42.25-.7.25-1.29.17-1.42-.07-.12-.27-.2-.57-.35Z"/>
    </svg>
  </a>
  <p class="hidden sm:block bg-night-card border border-night-line text-white/80 text-xs font-medium px-3 py-1.5 rounded-full shadow-lg">
    Chat for VIP Table
  </p>
</div>

<!-- ================= PRIVACY POLICY MODAL (RA 10173) ================= -->
<div id="modal-privacy" class="modal-overlay fixed inset-0 z-[100] hidden items-center justify-center p-4" data-close-modal>
  <div class="absolute inset-0 bg-black/70 backdrop-blur-sm"></div>
  <div class="modal-card relative bg-white/10 backdrop-blur-2xl border border-white/20 rounded-2xl w-full max-w-lg max-h-[85vh] overflow-y-auto shadow-2xl shadow-black/50" onclick="event.stopPropagation()">
    <div class="flex items-center justify-between px-4 sm:px-6 pt-4 pb-3 border-b border-white/15 sticky top-0 bg-night-deep/95 backdrop-blur-2xl z-10">
      <div>
        <p class="text-gold font-semibold tracking-[0.3em] text-[10px] mb-0.5">LEGAL</p>
        <h3 class="font-display font-bold text-lg text-white">Privacy Policy</h3>
      </div>
      <button type="button" data-close-modal aria-label="Close" class="w-8 h-8 rounded-full border border-white/20 flex items-center justify-center text-slate-300 hover:text-gold hover:border-gold transition shrink-0">
        <i data-lucide="x" class="w-4 h-4"></i>
      </button>
    </div>
    <div class="p-4 sm:p-6 space-y-4 text-slate-300 text-sm leading-relaxed">
      <p><?= t('privacy.intro') ?></p>
      <div>
        <h4 class="text-white font-semibold text-sm mb-1"><?= t('privacy.collect-title') ?></h4>
        <p><?= t('privacy.collect-text') ?></p>
      </div>
      <div>
        <h4 class="text-white font-semibold text-sm mb-1"><?= t('privacy.use-title') ?></h4>
        <p><?= t('privacy.use-text') ?></p>
      </div>
      <div>
        <h4 class="text-white font-semibold text-sm mb-1"><?= t('privacy.third-title') ?></h4>
        <p><?= t('privacy.third-text') ?></p>
      </div>
      <div>
        <h4 class="text-white font-semibold text-sm mb-1"><?= t('privacy.rights-title') ?></h4>
        <p><?= t('privacy.rights-text') ?> <a href="mailto:<?= t_raw('contact.email') ?>" class="text-gold hover:underline"><?= t('contact.email') ?></a>.</p>
      </div>
      <a href="privacy-policy.php" class="inline-flex items-center gap-1.5 text-gold font-semibold hover:underline">Read the full Privacy Policy <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i></a>
    </div>
  </div>
</div>

<!-- ================= VIP TERMS MODAL (mirrors the FAQ answers above — keep both in sync) ================= -->
<div id="modal-vip-terms" class="modal-overlay fixed inset-0 z-[100] hidden items-center justify-center p-4" data-close-modal>
  <div class="absolute inset-0 bg-black/70 backdrop-blur-sm"></div>
  <div class="modal-card vip-card-glow relative bg-white/10 backdrop-blur-2xl border border-white/20 rounded-2xl w-full max-w-lg max-h-[85vh] overflow-y-auto shadow-2xl shadow-black/50" onclick="event.stopPropagation()">
    <div class="flex items-center justify-between px-4 sm:px-6 pt-4 pb-3 border-b border-white/15 sticky top-0 bg-night-deep/95 backdrop-blur-2xl z-10">
      <div>
        <p class="text-gold font-semibold tracking-[0.3em] text-[10px] mb-0.5">VIP RESERVATIONS</p>
        <h3 class="font-display font-bold text-lg text-white">VIP Table Terms</h3>
      </div>
      <button type="button" data-close-modal aria-label="Close" class="w-8 h-8 rounded-full border border-white/20 flex items-center justify-center text-slate-300 hover:text-gold hover:border-gold transition shrink-0">
        <i data-lucide="x" class="w-4 h-4"></i>
      </button>
    </div>
    <ul class="p-4 sm:p-6 space-y-3 text-slate-300 text-sm leading-relaxed">
      <li class="flex gap-3"><i data-lucide="wallet" class="w-4 h-4 text-gold mt-0.5 shrink-0"></i><span><span class="text-white font-semibold"><?= t('vip-terms.deposit-label') ?></span> <?= t('vip-terms.deposit') ?></span></li>
      <li class="flex gap-3"><i data-lucide="receipt" class="w-4 h-4 text-gold mt-0.5 shrink-0"></i><span><span class="text-white font-semibold"><?= t('vip-terms.deductible-label') ?></span> <?= t('vip-terms.deductible') ?></span></li>
      <li class="flex gap-3"><i data-lucide="calendar-x" class="w-4 h-4 text-gold mt-0.5 shrink-0"></i><span><span class="text-white font-semibold"><?= t('vip-terms.cancel-label') ?></span> <?= t('vip-terms.cancel') ?></span></li>
      <li class="flex gap-3"><i data-lucide="crown" class="w-4 h-4 text-gold mt-0.5 shrink-0"></i><span><span class="text-white font-semibold"><?= t('vip-terms.min-label') ?></span> <?= t('package.sunset.name') ?> <?= t('package.sunset.price') ?> · <?= t('package.champagne.name') ?> <?= t('package.champagne.price') ?> · <?= t('package.island-king.menu-name') ?> <?= t('package.island-king.price') ?> — <?= t('vip-terms.min-note') ?></span></li>
      <li class="flex gap-3"><i data-lucide="id-card" class="w-4 h-4 text-gold mt-0.5 shrink-0"></i><span><span class="text-white font-semibold"><?= t('vip-terms.id-label') ?></span> <?= t('vip-terms.id') ?></span></li>
      <li class="flex gap-3"><i data-lucide="shirt" class="w-4 h-4 text-gold mt-0.5 shrink-0"></i><span><span class="text-white font-semibold"><?= t('vip-terms.rules-label') ?></span> <?= t('vip-terms.rules') ?></span></li>
    </ul>
    <div class="px-4 sm:px-6 pb-5">
      <a href="terms.php#vip-bookings" class="block text-center text-gold text-xs font-semibold hover:underline mb-3">Full Terms &amp; Conditions</a>
      <button type="button" data-open-modal="modal-booking" class="cta-neon-glow w-full inline-flex items-center justify-center gap-2 bg-gradient-to-r from-amber-400 to-amber-600 text-night-deep font-semibold text-sm px-6 py-3 rounded-full hover:brightness-110 transition">
        Book a VIP Table <i data-lucide="arrow-right" class="w-4 h-4"></i>
      </button>
    </div>
  </div>
</div>

<!-- ================= LEAVE A REVIEW MODAL ================= -->
<div id="modal-review" class="modal-overlay fixed inset-0 z-[100] hidden items-center justify-center p-4" data-close-modal>
  <div class="absolute inset-0 bg-black/70 backdrop-blur-sm"></div>
  <div class="modal-card vip-card-glow relative bg-white/10 backdrop-blur-2xl border border-white/20 rounded-2xl w-full max-w-lg max-h-[85vh] overflow-y-auto shadow-2xl shadow-black/50" onclick="event.stopPropagation()">
    <div class="flex items-center justify-between px-4 sm:px-6 pt-4 pb-3 border-b border-white/15 sticky top-0 bg-night-deep/95 backdrop-blur-2xl z-10">
      <div>
        <p class="text-gold font-semibold tracking-[0.3em] text-[10px] mb-0.5">SHARE YOUR NIGHT</p>
        <h3 class="font-display font-bold text-lg text-white">Leave a Review</h3>
      </div>
      <button type="button" data-close-modal aria-label="Close" class="w-8 h-8 rounded-full border border-white/20 flex items-center justify-center text-slate-300 hover:text-gold hover:border-gold transition shrink-0">
        <i data-lucide="x" class="w-4 h-4"></i>
      </button>
    </div>

    <form id="review-form" novalidate class="p-4 sm:p-6 space-y-4">
      <div class="hidden" aria-hidden="true"><label>Leave this empty <input type="text" name="website" id="review-website" tabindex="-1" autocomplete="off"></label></div>
      <div>
        <label for="review-name" class="block text-slate-300 text-xs font-semibold mb-1.5">Guest Name</label>
        <input type="text" id="review-name" maxlength="40" required placeholder="e.g. Maria S." class="form-input w-full h-10 bg-white/5 border border-white/20 rounded-lg px-3 text-sm text-white placeholder-white/30 outline-none focus:border-gold transition">
      </div>

      <div>
        <p id="review-rating-label" class="text-slate-300 text-xs font-semibold mb-1.5">Your Rating</p>
        <div id="review-stars" role="radiogroup" aria-labelledby="review-rating-label" class="flex items-center gap-1">
          <button type="button" role="radio" aria-checked="false" aria-label="1 star" data-rating="1" class="review-star-btn p-0.5 text-white/25 hover:scale-110 transition"><i data-lucide="star" class="w-7 h-7"></i></button>
          <button type="button" role="radio" aria-checked="false" aria-label="2 stars" data-rating="2" class="review-star-btn p-0.5 text-white/25 hover:scale-110 transition"><i data-lucide="star" class="w-7 h-7"></i></button>
          <button type="button" role="radio" aria-checked="false" aria-label="3 stars" data-rating="3" class="review-star-btn p-0.5 text-white/25 hover:scale-110 transition"><i data-lucide="star" class="w-7 h-7"></i></button>
          <button type="button" role="radio" aria-checked="false" aria-label="4 stars" data-rating="4" class="review-star-btn p-0.5 text-white/25 hover:scale-110 transition"><i data-lucide="star" class="w-7 h-7"></i></button>
          <button type="button" role="radio" aria-checked="false" aria-label="5 stars" data-rating="5" class="review-star-btn p-0.5 text-white/25 hover:scale-110 transition"><i data-lucide="star" class="w-7 h-7"></i></button>
          <span id="review-rating-text" class="ml-2 text-slate-400 text-xs">Tap to rate</span>
        </div>
      </div>

      <div>
        <label for="review-category" class="block text-slate-300 text-xs font-semibold mb-1.5">Category</label>
        <select id="review-category" required class="form-input w-full h-10 bg-night-deep border border-white/20 rounded-lg px-3 text-sm text-white outline-none focus:border-gold transition">
          <option value="">Select a category</option>
          <option value="VIP Table">VIP Table</option>
          <option value="DJ &amp; Music">DJ &amp; Music</option>
          <option value="Cocktails">Cocktails</option>
          <option value="Sunset Vibe">Sunset Vibe</option>
          <option value="Food">Food</option>
        </select>
      </div>

      <div>
        <label for="review-comment" class="block text-slate-300 text-xs font-semibold mb-1.5">Review Comment</label>
        <textarea id="review-comment" rows="4" maxlength="400" required placeholder="Tell us about your night at SBC..." class="form-input w-full bg-white/5 border border-white/20 rounded-lg px-3 py-2.5 text-sm text-white placeholder-white/30 outline-none focus:border-gold transition resize-none"></textarea>
        <p class="text-right text-white/35 text-[11px] mt-1"><span id="review-comment-count">0</span> / 400</p>
      </div>

      <label class="flex items-start gap-2.5 text-xs text-slate-300 leading-relaxed cursor-pointer">
          <input type="checkbox" id="review-consent" name="consent" value="1" required class="mt-0.5 w-4 h-4 shrink-0 accent-[#F6C445] cursor-pointer">
          <span>I agree that my name and review may be shown on this website, and to the <button type="button" data-open-modal="modal-privacy" data-stack class="underline text-gold hover:text-gold-light">Privacy Policy</button>.</span>
        </label>
      <p id="review-error" class="hidden text-rose-400 text-xs" role="alert"></p>

      <button type="submit" class="cta-neon-glow w-full inline-flex items-center justify-center gap-2 bg-gradient-to-r from-amber-400 to-amber-600 text-night-deep font-semibold text-sm px-6 py-3 rounded-full hover:brightness-110 transition">
        Submit Review <i data-lucide="send" class="w-4 h-4"></i>
      </button>
    </form>
  </div>
</div>

<!-- Timed "Rate your experience" prompt (appears after 1 min of active browsing) -->
<div id="review-prompt" role="dialog" aria-modal="false" aria-labelledby="review-prompt-title" aria-hidden="true" class="fixed bottom-24 left-1/2 z-[90] w-[calc(100%-2rem)] max-w-sm -translate-x-1/2 translate-y-6 opacity-0 pointer-events-none transition-all duration-500 ease-out">
  <div class="relative bg-night-card/90 backdrop-blur-xl border border-amber-500/40 rounded-2xl shadow-2xl shadow-black/60 p-5 text-center">
    <button type="button" id="review-prompt-close" aria-label="Close" class="absolute top-3 right-3 w-7 h-7 rounded-full border border-white/15 flex items-center justify-center text-slate-400 hover:text-gold hover:border-gold transition">
      <i data-lucide="x" class="w-3.5 h-3.5"></i>
    </button>
    <p class="text-gold font-semibold tracking-[0.3em] text-[10px] mb-1">QUICK QUESTION</p>
    <h3 id="review-prompt-title" class="font-display font-bold text-lg text-white mb-1">Enjoying the SBC vibe?</h3>
    <p class="text-slate-400 text-xs mb-4">Tap a star to rate your experience at Siargao Beach Club.</p>
    <div class="flex items-center justify-center gap-1.5 mb-4" id="review-prompt-stars">
      <button type="button" data-prompt-rating="1" aria-label="Rate 1 star" class="review-prompt-star p-0.5 text-white/25 hover:scale-110 transition"><i data-lucide="star" class="w-8 h-8"></i></button>
      <button type="button" data-prompt-rating="2" aria-label="Rate 2 stars" class="review-prompt-star p-0.5 text-white/25 hover:scale-110 transition"><i data-lucide="star" class="w-8 h-8"></i></button>
      <button type="button" data-prompt-rating="3" aria-label="Rate 3 stars" class="review-prompt-star p-0.5 text-white/25 hover:scale-110 transition"><i data-lucide="star" class="w-8 h-8"></i></button>
      <button type="button" data-prompt-rating="4" aria-label="Rate 4 stars" class="review-prompt-star p-0.5 text-white/25 hover:scale-110 transition"><i data-lucide="star" class="w-8 h-8"></i></button>
      <button type="button" data-prompt-rating="5" aria-label="Rate 5 stars" class="review-prompt-star p-0.5 text-white/25 hover:scale-110 transition"><i data-lucide="star" class="w-8 h-8"></i></button>
    </div>
    <button type="button" id="review-prompt-later" class="text-slate-400 text-xs hover:text-gold transition">Maybe later</button>
  </div>
</div>

<!-- Review success toast -->
<div id="review-toast" role="status" aria-live="polite" class="fixed bottom-24 left-1/2 z-[120] w-[calc(100%-2rem)] max-w-sm -translate-x-1/2 translate-y-4 opacity-0 pointer-events-none transition duration-300">
  <div class="flex items-center gap-3 bg-night-card/90 backdrop-blur-xl border border-emerald-400/40 rounded-2xl shadow-2xl shadow-black/50 px-4 py-3">
    <span class="w-8 h-8 rounded-full bg-emerald-500/15 border border-emerald-400/40 flex items-center justify-center shrink-0">
      <i data-lucide="check" class="w-4 h-4 text-emerald-400"></i>
    </span>
    <p class="text-white/90 text-sm leading-snug">Thanks for your review! <span class="text-slate-400">It will appear on the website once our team approves it.</span></p>
  </div>
</div>

<!-- ================= BOOKING MODAL (glassmorphic, compact 2-step wizard) ================= -->
<div id="modal-booking" class="modal-overlay fixed inset-0 z-[100] hidden items-center justify-center p-4" data-close-modal>
  <div class="absolute inset-0 bg-black/70 backdrop-blur-sm"></div>
  <div class="modal-card vip-card-glow relative bg-white/10 backdrop-blur-2xl border border-white/20 rounded-2xl w-full max-w-lg max-h-[85vh] overflow-y-auto shadow-2xl shadow-black/50" onclick="event.stopPropagation()">
    <div class="flex items-center justify-between px-4 sm:px-6 pt-4 pb-3 border-b border-white/15 sticky top-0 bg-night-deep/95 backdrop-blur-2xl z-10">
      <div>
        <p class="text-gold font-semibold tracking-[0.3em] text-[10px] mb-0.5">RESERVE YOUR SPOT</p>
        <h3 class="font-display font-bold text-lg text-white">Book Your Night</h3>
      </div>
      <button type="button" data-close-modal aria-label="Close" class="w-8 h-8 rounded-full border border-white/20 flex items-center justify-center text-slate-300 hover:text-gold hover:border-gold transition shrink-0">
        <i data-lucide="x" class="w-4 h-4"></i>
      </button>
    </div>

    <!-- Step Indicator -->
    <div class="flex items-center gap-3 px-4 sm:px-6 pt-4">
      <div class="flex items-center gap-1.5 flex-1">
        <span class="booking-step-dot h-1.5 flex-1 rounded-full bg-gold transition-colors" data-step-dot="1"></span>
        <span class="booking-step-dot h-1.5 flex-1 rounded-full bg-white/15 transition-colors" data-step-dot="2"></span>
      </div>
      <p id="booking-step-label" class="text-slate-400 text-[10px] font-semibold tracking-wide shrink-0">STEP 1 OF 2</p>
    </div>

    <form id="booking-form" class="p-4 sm:p-6 space-y-3">

      <!-- Honeypot anti-spam field: hidden from real users, bots tend to fill every field -->
      <div class="absolute -left-[9999px] w-px h-px overflow-hidden opacity-0" aria-hidden="true">
        <label for="booking-website">Website</label>
        <input type="text" id="booking-website" name="website" tabindex="-1" autocomplete="off">
      </div>

      <!-- ===== STEP 1: Reservation Details ===== -->
      <div id="booking-step-1" class="booking-step space-y-3">
        <p class="text-white font-semibold text-xs tracking-wide">Reservation Details</p>

        <div class="grid sm:grid-cols-2 gap-3">
          <div>
            <label class="block text-[11px] font-semibold text-slate-300 mb-1">Full Name</label>
            <input type="text" id="booking-name" name="name" required placeholder="Juan Dela Cruz" maxlength="100" class="form-input w-full h-10 bg-white/5 border border-white/20 rounded-lg px-3 text-xs sm:text-sm text-white placeholder-white/30 outline-none focus:border-gold transition">
          </div>
          <div>
            <label class="block text-[11px] font-semibold text-slate-300 mb-1">Phone Number</label>
            <input type="tel" name="phone" required maxlength="30" placeholder="+63 9XX XXX XXXX" class="form-input w-full h-10 bg-white/5 border border-white/20 rounded-lg px-3 text-xs sm:text-sm text-white placeholder-white/30 outline-none focus:border-gold transition">
          </div>
        </div>

        <div class="grid sm:grid-cols-2 gap-3">
          <div>
            <label class="block text-[11px] font-semibold text-slate-300 mb-1">Email Address</label>
            <input type="email" name="email" required maxlength="120" placeholder="you@email.com" class="form-input w-full h-10 bg-white/5 border border-white/20 rounded-lg px-3 text-xs sm:text-sm text-white placeholder-white/30 outline-none focus:border-gold transition">
          </div>
          <div>
            <label class="block text-[11px] font-semibold text-slate-300 mb-1">Reservation Date</label>
            <input type="date" name="date" required class="form-input w-full h-10 bg-white/5 border border-white/20 rounded-lg px-3 text-xs sm:text-sm text-white placeholder-white/30 outline-none focus:border-gold transition">
          </div>
        </div>

        <div class="grid sm:grid-cols-2 gap-3">
          <div>
            <label class="block text-[11px] font-semibold text-slate-300 mb-1">Number of Guests</label>
            <input type="number" name="guests" min="1" max="200" required placeholder="2" class="form-input w-full h-10 bg-white/5 border border-white/20 rounded-lg px-3 text-xs sm:text-sm text-white placeholder-white/30 outline-none focus:border-gold transition">
          </div>
          <div>
            <label class="block text-[11px] font-semibold text-slate-300 mb-1">Party / Event</label>
            <select id="booking-event-select" name="event" required class="form-input w-full h-10 bg-white/5 border border-white/20 rounded-lg px-3 text-xs sm:text-sm text-white outline-none focus:border-gold transition">
              <?php render_booking_event_options(); ?>
            </select>
          </div>
        </div>

        <div id="vip-area-field">
          <label class="block text-[11px] font-semibold text-slate-300 mb-1.5">Select Your Table Zone <span class="text-slate-400 font-normal normal-case">— tap a zone on the floor plan</span></label>
          <div class="bg-white/5 border border-white/15 rounded-xl p-3 space-y-2">
            <div class="text-center">
              <span class="inline-block bg-gold/20 text-gold text-[9px] font-bold tracking-[0.25em] px-3 py-0.5 rounded-full">STAGE</span>
            </div>
            <div class="grid grid-cols-2 gap-2">
              <button type="button" class="floor-zone vip-option relative flex flex-col items-center gap-1 rounded-xl border border-white/20 bg-white/5 px-2 py-2.5 text-center" data-value="DJ Booth VIP">
                <i data-lucide="check-circle-2" class="vip-check hidden absolute -top-2 -right-2 w-4 h-4 text-gold bg-night-card rounded-full"></i>
                <i data-lucide="disc-3" class="w-4 h-4 text-gold"></i>
                <span class="text-[9px] sm:text-[10px] font-semibold text-white leading-tight">DJ Booth VIP</span>
              </button>
              <button type="button" class="floor-zone vip-option relative flex flex-col items-center gap-1 rounded-xl border border-white/20 bg-white/5 px-2 py-2.5 text-center" data-value="Stage Front">
                <i data-lucide="check-circle-2" class="vip-check hidden absolute -top-2 -right-2 w-4 h-4 text-gold bg-night-card rounded-full"></i>
                <i data-lucide="mic-vocal" class="w-4 h-4 text-gold"></i>
                <span class="text-[9px] sm:text-[10px] font-semibold text-white leading-tight">Stage Front</span>
              </button>
            </div>
            <div class="flex items-center gap-2 py-0.5">
              <span class="flex-1 border-t border-dashed border-white/15"></span>
              <span class="text-white/30 text-[8px] tracking-[0.2em]">DANCE FLOOR</span>
              <span class="flex-1 border-t border-dashed border-white/15"></span>
            </div>
            <button type="button" class="floor-zone vip-option relative w-full flex items-center justify-center gap-2 rounded-xl border border-white/20 bg-white/5 px-2 py-2.5 text-center" data-value="Beachfront Lounge">
              <i data-lucide="check-circle-2" class="vip-check hidden absolute -top-2 -right-2 w-4 h-4 text-gold bg-night-card rounded-full"></i>
              <i data-lucide="palmtree" class="w-4 h-4 text-gold"></i>
              <span class="text-[9px] sm:text-[10px] font-semibold text-white leading-tight">Beachfront Lounge</span>
            </button>
            <div class="text-center">
              <span class="inline-flex items-center gap-1.5 text-white/30 text-[9px] tracking-[0.2em]">
                <i data-lucide="waves" class="w-3 h-3"></i> BEACHFRONT
              </span>
            </div>
          </div>
          <input type="hidden" id="vip-area-input" name="vip_area">
          <p id="vip-area-error" class="hidden text-red-400 text-xs mt-2">Please select your preferred area.</p>
        </div>

        <button type="button" id="booking-next-btn" class="w-full inline-flex items-center justify-center gap-2 bg-gradient-to-r from-amber-400 to-amber-600 text-night-deep font-bold text-sm px-6 py-3 rounded-full hover:brightness-110 transition">
          Next: Choose Package <span aria-hidden="true">→</span>
        </button>
      </div>

      <!-- ===== STEP 2: Select VIP Package & Confirm ===== -->
      <div id="booking-step-2" class="booking-step hidden space-y-3">
        <div class="flex items-center justify-between">
          <p class="text-white font-semibold text-xs tracking-wide">Select VIP Package & Confirm</p>
          <button type="button" id="booking-back-btn" class="inline-flex items-center gap-1 text-slate-400 hover:text-gold text-[11px] font-semibold transition">
            <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i> Back
          </button>
        </div>

        <div>
          <label class="block text-[11px] font-semibold text-slate-300 mb-1.5">VIP Bottle Menu <span class="text-slate-400 font-normal normal-case">(optional)</span></label>
          <div class="space-y-1.5">
            <button type="button" class="vip-package-option w-full flex items-center gap-2.5 rounded-lg border border-white/15 bg-white/5 px-3 py-2 transition hover:border-amber-500/40" data-value="Sunset Lounge Package">
              <span class="text-base shrink-0">🌅</span>
              <span class="flex-1 text-left min-w-0">
                <span class="block text-xs font-bold text-white truncate">Sunset Lounge Package</span>
                <span class="block text-[10px] text-slate-400 truncate">Up to 4 pax • 1 bottle + 4 mixers</span>
              </span>
              <span class="text-gold font-semibold text-xs shrink-0"><?= t('package.sunset.price') ?></span>
              <i data-lucide="circle" class="vip-package-radio w-3.5 h-3.5 text-white/30 shrink-0"></i>
            </button>
            <button type="button" class="primary-card-glow vip-package-option relative w-full flex items-center gap-2.5 rounded-lg border border-gold/40 bg-white/5 px-3 py-2 transition hover:border-amber-500/40" data-value="Champagne Showers">
              <span class="absolute -top-2 left-3 bg-gold text-night-deep text-[8px] font-bold tracking-wide px-2 py-0.5 rounded-full">MOST POPULAR</span>
              <span class="text-base shrink-0">🍾</span>
              <span class="flex-1 text-left min-w-0">
                <span class="block text-xs font-bold text-white truncate">Champagne Showers</span>
                <span class="block text-[10px] text-slate-400 truncate">Up to 6 pax • 2 bottles + welcome shots</span>
              </span>
              <span class="text-gold font-semibold text-xs shrink-0"><?= t('package.champagne.price') ?></span>
              <i data-lucide="circle" class="vip-package-radio w-3.5 h-3.5 text-white/30 shrink-0"></i>
            </button>
            <button type="button" class="vip-package-option w-full flex items-center gap-2.5 rounded-lg border border-white/15 bg-white/5 px-3 py-2 transition hover:border-amber-500/40" data-value="The Island King Package">
              <span class="text-base shrink-0">👑</span>
              <span class="flex-1 text-left min-w-0">
                <span class="block text-xs font-bold text-white truncate">The Island King Package</span>
                <span class="block text-[10px] text-slate-400 truncate">Up to 10 pax • 3 bottles + server</span>
              </span>
              <span class="text-gold font-semibold text-xs shrink-0"><?= t('package.island-king.price') ?></span>
              <i data-lucide="circle" class="vip-package-radio w-3.5 h-3.5 text-white/30 shrink-0"></i>
            </button>
          </div>
          <input type="hidden" id="vip-package-input" name="vip_package">
        </div>

        <label class="flex items-start gap-2.5 text-xs text-slate-300 leading-relaxed cursor-pointer">
          <input type="checkbox" id="booking-consent" name="consent" value="1" required class="mt-0.5 w-4 h-4 shrink-0 accent-[#F6C445] cursor-pointer">
          <span>I agree to the <button type="button" data-open-modal="modal-privacy" data-stack class="underline text-gold hover:text-gold-light">Privacy Policy</button> and the <button type="button" data-open-modal="modal-vip-terms" data-stack class="underline text-gold hover:text-gold-light">VIP Table Terms</button>, and allow Siargao Beach Club to contact me about this booking.</span>
        </label>
        <p id="booking-error" class="hidden text-rose-400 text-xs" role="alert"></p>
        <button type="submit" disabled class="w-full bg-gradient-to-r from-amber-400 to-amber-600 text-night-deep font-bold text-sm px-6 py-3 rounded-full hover:brightness-110 hover:shadow-[0_0_25px_rgba(229,169,60,0.6)] transition-all shadow-lg shadow-gold/30 flex items-center justify-center gap-2 disabled:opacity-50">
          Confirm VIP Reservation <span aria-hidden="true">➔</span>
        </button>
      </div>

    </form>

    <div id="booking-success" class="hidden px-6 py-10 text-center">
      <div class="w-16 h-16 rounded-full bg-gold/15 border border-gold/40 flex items-center justify-center mx-auto mb-5">
        <i data-lucide="check" class="w-8 h-8 text-gold"></i>
      </div>
      <h4 class="font-display font-bold text-xl text-white mb-2">Booking Request Sent!</h4>
      <p class="text-slate-300 text-sm max-w-xs mx-auto mb-6">
        Salamat! Our team will reach out shortly to confirm your reservation at Siargao Beach Club.
      </p>
      <button type="button" data-close-modal class="inline-flex items-center gap-2 border border-gold text-gold text-sm font-semibold px-6 py-2.5 rounded-full hover:bg-gold hover:text-night-deep transition">
        Close
      </button>
    </div>
  </div>
</div>

<!-- ================= VIDEO VIBE MODAL ================= -->
<div id="modal-video" class="modal-overlay fixed inset-0 z-[100] hidden items-center justify-center p-4" data-close-modal>
  <div class="absolute inset-0 bg-black/85 backdrop-blur-sm"></div>
  <div class="cinema-modal relative w-full max-w-3xl rounded-2xl overflow-hidden border border-amber-500/30 shadow-[0_0_50px_rgba(245,158,11,0.25)] bg-night-deep" onclick="event.stopPropagation()">

    <!-- Header strip -->
    <div class="flex items-center justify-between gap-3 px-4 py-3 bg-night-deep/95 backdrop-blur-md border-b border-white/10">
      <div class="flex items-center gap-2.5 min-w-0">
        <span class="relative flex h-2.5 w-2.5 shrink-0">
          <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-red-500 opacity-75"></span>
          <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-red-500"></span>
        </span>
        <p class="text-[11px] sm:text-xs font-semibold tracking-wide truncate">
          <span class="text-gold">SIARGAO BEACH CLUB</span>
          <span class="text-white/30 mx-1">|</span>
          <span class="text-white/80">OFFICIAL TEASER</span>
        </p>
      </div>
      <button type="button" data-close-modal aria-label="Close" class="w-8 h-8 rounded-full bg-white/5 backdrop-blur-md border border-white/20 flex items-center justify-center text-white hover:text-gold hover:border-gold transition cursor-pointer shrink-0">
        <i data-lucide="x" class="w-4 h-4"></i>
      </button>
    </div>

    <div class="relative bg-black aspect-video">
      <video id="vibe-video" class="w-full h-full object-cover rounded-b-2xl" controls playsinline webkit-playsinline muted preload="metadata" poster="<?= m('global-video-cover-image') ?>" onerror="this.closest('.aspect-video').classList.add('flex','items-center','justify-center');this.replaceWith(document.getElementById('video-fallback').content.cloneNode(true));lucide.createIcons()">
        <source src="<?= m('hero-video') ?>" type="video/mp4">
      </video>
    </div>
  </div>
</div>
<template id="video-fallback">
  <div class="text-center px-6">
    <i data-lucide="film" class="w-10 h-10 text-gold mx-auto mb-3"></i>
    <p class="text-white font-semibold mb-1">Vibe video coming soon</p>
    <p class="text-slate-400 text-sm">Add your clip at <code class="text-gold"><?= m('hero-video') ?></code></p>
  </div>
</template>

<!-- ================= STORY HIGHLIGHT PREVIEW MODAL ================= -->
<div id="story-modal" class="modal-overlay fixed inset-0 z-[100] hidden items-center justify-center p-4" data-close-modal>
  <div class="absolute inset-0 bg-black/85 backdrop-blur-sm"></div>
  <div class="modal-card relative w-full max-w-sm rounded-2xl overflow-hidden border border-gold/30 shadow-[0_0_50px_rgba(245,158,11,0.2)]" onclick="event.stopPropagation()">
    <button type="button" data-close-modal aria-label="Close" class="absolute top-3 right-3 z-10 w-9 h-9 rounded-full bg-black/40 backdrop-blur-md border border-white/20 flex items-center justify-center text-white hover:text-gold hover:border-gold transition cursor-pointer">
      <i data-lucide="x" class="w-4 h-4"></i>
    </button>
    <div class="relative aspect-[9/16] max-h-[75vh] bg-black">
      <img id="story-modal-img" src="" alt="" class="absolute inset-0 w-full h-full object-cover">
      <div class="absolute inset-0 bg-gradient-to-t from-black/90 via-black/10 to-transparent"></div>
      <div class="absolute bottom-0 left-0 right-0 p-5">
        <p class="text-gold font-semibold tracking-[0.25em] text-[10px] mb-1">SBC STORY</p>
        <h3 id="story-modal-title" class="font-display font-bold text-2xl text-white mb-2"></h3>
        <p id="story-modal-desc" class="text-slate-300 text-sm leading-relaxed"></p>
      </div>
    </div>
  </div>
</div>

<!-- ================= GALLERY LIGHTBOX MODAL ================= -->
<div id="modal-lightbox" class="modal-overlay fixed inset-0 z-[110] hidden items-center justify-center p-4" data-close-modal>
  <div class="absolute inset-0 bg-black/90 backdrop-blur-sm"></div>

  <button type="button" data-close-modal aria-label="Close" class="absolute top-5 right-5 z-10 w-10 h-10 rounded-full border border-white/30 flex items-center justify-center text-white hover:text-gold hover:border-gold transition">
    <i data-lucide="x" class="w-5 h-5"></i>
  </button>

  <button type="button" id="lightbox-prev" aria-label="Previous photo" class="absolute left-3 md:left-8 top-1/2 -translate-y-1/2 z-10 w-11 h-11 rounded-full bg-white/10 border border-white/20 flex items-center justify-center text-white hover:bg-gold hover:text-night-deep transition">
    <i data-lucide="chevron-left" class="w-5 h-5"></i>
  </button>
  <button type="button" id="lightbox-next" aria-label="Next photo" class="absolute right-3 md:right-8 top-1/2 -translate-y-1/2 z-10 w-11 h-11 rounded-full bg-white/10 border border-white/20 flex items-center justify-center text-white hover:bg-gold hover:text-night-deep transition">
    <i data-lucide="chevron-right" class="w-5 h-5"></i>
  </button>

  <div class="modal-card relative max-w-4xl w-full" onclick="event.stopPropagation()">
    <img id="lightbox-img" src="" alt="Siargao Beach Club gallery photo" class="w-full max-h-[80vh] object-contain rounded-lg shadow-2xl mx-auto">
    <p id="lightbox-counter" class="text-center text-slate-400 text-xs mt-3"></p>
  </div>
</div>

<!-- Opening hours, weekly events and VIP packages for site.js (edited in the admin) -->
<?php render_site_config(); ?>

<script src="assets/js/site.js"></script>
</body>
</html>
