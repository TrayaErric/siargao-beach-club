// Builds the static pages in the project root from the sources in _src/.
//
//   node build.js
//
// _src/pages/<name>.html  -> <name>.php
// Each page starts with a front-matter block (title / description / page) and may use:
//   {{include sections/faq}}                 inline another file from _src/
//   {{hero Title | images/x.jpg | Subtitle}} FINNS-style page banner with breadcrumb
//   {{t key}}Default text{{/t}}              admin-editable text (Admin → page → Texts)
//   {{tel key}} / {{raw key}}                an editable text inside an attribute (tel: / mailto: links)
//   {{render dj-lineup}}                     live block rendered by PHP (includes/djs.php, includes/lists.php)
//   {{set key}} / {{setq key}}               a Business Info setting (escaped / URL-encoded), includes/settings.php
// Texts are listed in data/texts.json; edits made in the admin are stored in MySQL.
// The shared head, header, footer and global modals are wrapped around every page.
// Edit the files in _src/ (not the generated .html files) and re-run the build.
//
// Photos: every image is an admin-managed "slot" (media/<id>.jpg) listed in _src/slots.json.
// The photo admin (/admin) replaces those files in place, so changing photos needs no rebuild.
// To add a new image placement: reference media/<new-id>.jpg in _src, add the slot to
// _src/slots.json (id, group, label, width, height, type, file, source), then run
//   php tools/init-media.php   and   node build.js
const fs = require('fs');
const path = require('path');

const ROOT = __dirname;
const SRC = path.join(ROOT, '_src');
const read = (rel) => fs.readFileSync(path.join(SRC, rel), 'utf8');

// Where an in-page "#id" link should go when that section lives on another page.
const SECTION_PAGES = {
  home: 'index.html',
  about: 'index.html#about',
  venue: 'venue.html',
  experiences: 'venue.html#venue-map',
  'venue-map': 'venue.html#venue-map',
  menu: 'menus.html',
  specials: 'specials.html',
  events: 'upcoming-events.html',
  'dj-lineup': 'resident-djs.html',
  gallery: 'gallery.html',
  social: 'gallery.html#social',
  reviews: 'reviews.html',
  faq: 'faq.html',
  location: 'location.html',
  guides: 'guides.html',
};

let currentPage = 'home';

function hero(title, image, subtitle) {
  const k = `${currentPage}.banner`;
  title = `{{t ${k}.title}}${title}{{/t}}`;
  if (subtitle) subtitle = `{{t ${k}.subtitle}}${subtitle}{{/t}}`;
  return `<!-- ================= PAGE HERO ================= -->
<section class="page-hero">
  <div class="page-hero-img" style="background-image:url('${image}');"></div>
  <div class="relative z-10 max-w-[1440px] mx-auto px-5 md:px-10 w-full">
    <nav aria-label="Breadcrumb" class="page-hero-crumbs"><a href="index.html">Home</a><span>/</span><span>${title}</span></nav>
    <h1 class="page-hero-title">${title}</h1>
    ${subtitle ? `<p class="page-hero-sub">${subtitle}</p>` : ''}
  </div>
</section>`;
}

function expand(html, depth = 0) {
  if (depth > 5) throw new Error('include nesting too deep');
  return html
    .replace(/\{\{include ([\w/.-]+)\}\}/g, (_, rel) => expand(read(rel.endsWith('.html') ? rel : rel + '.html'), depth + 1))
    .replace(/\{\{hero ([^}]+)\}\}/g, (_, args) => hero(...args.split('|').map(s => s.trim())))
    // {{render dj-lineup}} → output of render_dj_lineup() in includes/djs.php (live data from MySQL)
    // {{render event-lineup 5}} → render_event_lineup(5): numbers are passed as ints, other words as strings
    .replace(/\{\{render ([\w-]+)((?: [\w-]+)*)\}\}/g, (_, name, args) => {
      const list = args.trim() ? args.trim().split(/\s+/).map(a => (/^\d+$/.test(a) ? a : `'${a}'`)) : [];
      return `<?php render_${name.replace(/-/g, '_')}(${list.join(', ')}); ?>`;
    })
    // {{set social.facebook}} / {{setq map.query}} → Business Info settings (includes/settings.php)
    .replace(/\{\{set ([\w.-]+)\}\}/g, (_, key) => `<?= s('${key}') ?>`)
    .replace(/\{\{setq ([\w.-]+)\}\}/g, (_, key) => `<?= s_q('${key}') ?>`);
}

function parsePage(text, file) {
  const m = text.match(/^---\n([\s\S]*?)\n---\n/);
  if (!m) throw new Error(file + ': missing front-matter');
  const meta = {};
  m[1].split('\n').forEach(line => {
    const i = line.indexOf(':');
    if (i > 0) meta[line.slice(0, i).trim()] = line.slice(i + 1).trim();
  });
  return { meta, body: text.slice(m[0].length) };
}

function fixHashLinks(html, file) {
  const ids = new Set([...html.matchAll(/\bid="([^"]+)"/g)].map(m => m[1]));
  return html.replace(/href="#([\w-]+)"/g, (whole, id) => {
    if (ids.has(id) || id === 'top') return whole;
    const target = SECTION_PAGES[id];
    if (!target) {
      console.warn(`  ! ${file}: dangling link #${id}`);
      return whole;
    }
    return target.startsWith(file + '#') ? `href="${target.slice(file.length)}"` : `href="${target}"`;
  });
}

// Shared layout parts; tokens like {{render}} / {{set}} work in them too.
const layout = {
  head: read('partials/head.html'),
  header: expand(read('partials/header.html')),
  footer: expand(read('partials/footer.html')),
  toast: read('partials/subscribe-toast.html'),
  global: expand(read('partials/global.html')),
};

const PAGE_LABELS = {
  'index.html': 'Homepage', 'menus.html': 'Menus', 'private-bookings.html': 'Private Bookings', 'specials.html': 'Specials',
  'upcoming-events.html': 'Upcoming Events', 'venue.html': 'The Venue', 'resident-djs.html': 'Resident DJs',
  'gallery.html': 'Gallery', 'reviews.html': 'Reviews', 'faq.html': 'FAQ', 'location.html': 'Location', 'guides.html': 'Guides',
  'privacy-policy.html': 'Privacy Policy', 'terms.html': 'Terms & Conditions',
  'packages.html': 'Packages', 'video-gallery.html': 'Video Gallery',
};
// ---------- editable texts ----------
const texts = new Map(); // key -> { default, pages: Set }
const decode = s => s.replace(/&amp;/g, '&').replace(/&lt;/g, '<').replace(/&gt;/g, '>').replace(/&quot;/g, '"').replace(/&#39;/g, "'");

// pageLabel: the page a text appears on, or 'All pages' for the shared header/footer/popups.
function processTexts(html, file, pageLabel = PAGE_LABELS[file] || file) {
  let position = 0;
  return html
    .replace(/\{\{t ([\w.-]+)\}\}([\s\S]*?)\{\{\/t\}\}/g, (_, key, raw) => {
      const value = decode(
        raw.replace(/\s*<br\s*\/?>\s*/g, '\u0000') // <br> = a line break the admin can edit
          .replace(/\s+/g, ' ')                   // source indentation is not part of the text
          .replace(/ ?\u0000 ?/g, '\n')
          .trim()
      );
      if (/[<>]/.test(value)) throw new Error(`${file}: text "${key}" contains HTML — only plain text (and <br>) is allowed`);
      const prev = texts.get(key);
      if (prev && prev.default !== value) throw new Error(`${file}: text "${key}" has two different defaults:\n  "${prev.default}"\n  "${value}"`);
      const entry = prev || { default: value, pages: new Set(), positions: {} };
      entry.pages.add(pageLabel);
      entry.positions[pageLabel] ??= position++;
      texts.set(key, entry);
      return `<?= t('${key}') ?>`;
    })
    .replace(/\{\{(tel|raw) ([\w.-]+)\}\}/g, (_, fn, key) => `<?= t_${fn}('${key}') ?>`);
}

const slots = JSON.parse(read('slots.json'));
const slotFiles = new Set(slots.map(s => s.file));
const usedOn = {};

// ---------- generated pages: one per weekly event night, from _src/templates/event.html ----------
// Template tokens: {{key}} {{Day}} {{day}} {{photo}} {{special}}, {{#special}}…{{/special}} (only when the night has
// a Specials section), {{tt text.key}} (an editable text with the default it has on the regular pages) and {{nights}}.
const EVENT_NIGHTS = [
  { day: 1, key: 'monday', Day: 'Monday', photo: 'event-cards-locals-night', special: 'locals-night' },
  { day: 2, key: 'tuesday', Day: 'Tuesday', photo: 'event-cards-foam-party', special: 'foam-party' },
  { day: 3, key: 'wednesday', Day: 'Wednesday', photo: 'event-cards-midweek', special: 'midweek' },
  { day: 4, key: 'thursday', Day: 'Thursday', photo: 'event-cards-retrospect', special: '' },
  { day: 5, key: 'friday', Day: 'Friday', photo: 'event-cards-live-sessions', special: '' },
  { day: 6, key: 'saturday', Day: 'Saturday', photo: 'event-cards-foam-party-2', special: 'foam-party' },
  { day: 0, key: 'sunday', Day: 'Sunday', photo: 'event-cards-ladies-night', special: 'ladies-night' },
];
const eventFile = n => `event-${n.key}.html`;
for (const n of EVENT_NIGHTS) PAGE_LABELS[eventFile(n)] = 'Event Pages';

const encodeDefault = v => v.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/\n/g, '<br>');
function eventPageSource(night) {
  const tt = key => {
    const entry = texts.get(key);
    if (!entry) throw new Error(`templates/event.html: unknown text "${key}" (it must appear on a regular page first)`);
    return `{{t ${key}}}${encodeDefault(entry.default)}{{/t}}`;
  };
  const nights = EVENT_NIGHTS.map(n => `<a href="${eventFile(n)}" class="event-night${n.key === night.key ? ' is-current' : ''}"${n.key === night.key ? ' aria-current="page"' : ''}>`
    + `<span class="event-night-day">${n.Day.slice(0, 3)}</span><span class="event-night-name">${tt(`event.${n.key}.title`)}</span></a>`).join('\n      ');
  return read('templates/event.html')
    .replace(/\{\{#special\}\}([\s\S]*?)\{\{\/special\}\}/g, (_, inner) => (night.special ? inner : ''))
    .replace(/\{\{(key|Day|day|photo|special)\}\}/g, (_, k) => String(night[k]))
    .replace(/\{\{tt ([\w.-]+)\}\}/g, (_, key) => tt(key))
    .replace('{{nights}}', nights);
}

const pages = fs.readdirSync(path.join(SRC, 'pages')).filter(f => f.endsWith('.html'));
const generatedPages = EVENT_NIGHTS.map(eventFile);
// Regular pages first: generated pages reuse the text defaults collected from them.
for (const file of [...pages, ...generatedPages]) {
  const night = EVENT_NIGHTS.find(n => eventFile(n) === file);
  const source = night ? eventPageSource(night) : read('pages/' + file);
  const { meta, body } = parsePage(source, night ? 'templates/event.html' : file);
  currentPage = file === 'index.html' ? 'home' : file.replace(/\.html$/, '');
  const head = layout.head
    .replaceAll('{{title}}', meta.title)
    .replaceAll('{{description}}', meta.description)
    // Canonical / og:url must be the real address of the page (pages are served as .php)
    .replaceAll('{{path}}', file === 'index.html' ? '' : file.replace(/\.html$/, '.php'));

  let html = `${head}
<body class="font-body bg-night text-white antialiased overflow-x-hidden" data-page="${meta.page}">

${layout.header}
<main>
${processTexts(expand(body), file).trim()}
</main>

${layout.footer}
${layout.toast}
${layout.global}
<script src="assets/js/site.js"></script>
</body>
</html>
`;
  html = fixHashLinks(html, file);

  const ids = [...html.matchAll(/\bid="([^"]+)"/g)].map(m => m[1]);
  const dupes = [...new Set(ids.filter((id, i) => ids.indexOf(id) !== i))];
  if (dupes.length) throw new Error(`${file}: duplicate ids ${dupes.join(', ')}`);

  // Every media/ file must be an admin-managed slot that exists on disk.
  for (const [, ref] of html.matchAll(/(media\/[\w.-]+\.(?:jpg|png|mp4))/g)) {
    if (!slotFiles.has(ref)) throw new Error(`${file}: ${ref} is not in _src/slots.json`);
    if (!fs.existsSync(path.join(ROOT, ref))) throw new Error(`${file}: ${ref} is missing — run: php tools/init-media.php`);
    (usedOn[ref] ||= new Set()).add(PAGE_LABELS[file] || file);
  }

  // Output as PHP: links point at .php pages, and every photo is printed by m('<slot>')
  // so the admin's latest upload (stored in MySQL) is what visitors see.
  const slotByFile = Object.fromEntries(slots.map(s => [s.file, s.id]));
  const pageNames = new Set([...pages, ...generatedPages].map(p => p.replace(/\.html$/, '')));
  html = html
    .replace(/(href=")([\w-]+)\.html(?=["#])/g, (whole, lead, name) => (pageNames.has(name) ? `${lead}${name}.php` : whole))
    .replace(/media\/[\w.-]+\.(?:jpg|png|mp4)/g, ref => `<?= m('${slotByFile[ref]}') ?>`)
    // Keep the admin's chosen focus point in view when a screen crops the photo further
    .replace(/background-image:url\('<\?= m\('([\w-]+)'\) \?>'\);/g, (all, id) => `${all}<?= mfocus('${id}') ?>`);
  html = processTexts(html, file, 'All pages'); // texts left are in the shared header/footer/popups
  html = `<?php require __DIR__ . '/includes/content.php'; ?>\n` + html;

  const out = file.replace(/\.html$/, '.php');
  fs.writeFileSync(path.join(ROOT, out), html);
  // Remove the static .html version from older builds so it can't be served by mistake.
  if (fs.existsSync(path.join(ROOT, file))) fs.unlinkSync(path.join(ROOT, file));
  console.log('built', out);
}

// Slot registry for the photo admin (admin/ reads data/slots.json).
const pageLabelCount = new Set([...pages, ...generatedPages].map(f => PAGE_LABELS[f] || f)).size;
const registry = slots.map(({ source, ...slot }) => ({
  ...slot,
  usedOn: usedOn[slot.file]?.size === pageLabelCount ? ['All pages'] : usedOn[slot.file] ? [...usedOn[slot.file]].sort((a, b) => (a === 'Homepage' ? -1 : b === 'Homepage' ? 1 : a.localeCompare(b))) : [],
}));
const unused = registry.filter(s => !s.usedOn.length).map(s => s.id);
if (unused.length) console.warn('  ! slots not used on any page:', unused.join(', '));
fs.mkdirSync(path.join(ROOT, 'data'), { recursive: true });
fs.writeFileSync(path.join(ROOT, 'data/slots.json'), JSON.stringify(registry, null, 2) + '\n');
console.log('wrote data/slots.json (' + registry.length + ' slots)');

// Text registry for the admin: labels, groups and default values (edits live in the site_texts table).
const humanize = s => s.replace(/[-_]/g, ' ').replace(/\b\w/g, c => c.toUpperCase())
  .replace(/\bDj\b/g, 'DJ').replace(/\bVip\b/g, 'VIP').replace(/^Eat Drink$/, 'Eat & Drink');
const FIELD_LABELS = {
  kicker: 'Small label above the title', title: 'Title', short: 'Short text (on cards)', body: 'Description', text: 'Text',
  heading: 'Heading', subheading: 'Sub-heading', subtitle: 'Subtitle', desc: 'Description', when: 'Day & time',
  name: 'Name', 'menu-name': 'Name on the Menu page', details: 'Details', 'menu-details': 'Details on the Menu page', price: 'Price',
  question: 'Question', answer: 'Answer', tag: 'Category tag', days: 'Days', time: 'Hours', intro: 'Intro text',
  'address-line': 'Address (one line)', address: 'Address', directions: 'How to get here', phone: 'Phone number', email: 'Email',
  tagline: 'Tagline', services: 'Services line', newsletter: 'Newsletter text', 'door-fee': 'Door fee note',
  'main-stage': 'Main Stage card', 'red-bar': 'Red Bar card', 'beachfront-lounge': 'Beachfront Lounge card',
  'vip-tables': 'VIP Tables card', 'foam-parties': 'Foam Parties card', 'food-drinks': 'Food & Drinks card',
};
const GROUPS = {
  home: 'Homepage', venue: 'The Venue', zone: 'VIP Zones', special: 'Specials', event: 'Weekly Events',
  package: 'VIP Bottle Packages', menu: 'Menu', faq: 'FAQ', contact: 'Contact Info', footer: 'Footer',
  hours: 'Opening Hours', note: 'Notes', guide: 'Guides', location: 'Location',
  'privacy-page': 'Privacy Policy page', terms: 'Terms & Conditions page',
};
const textRegistry = [...texts].map(([key, v], order) => {
  const parts = key.split('.');
  const [head] = parts;
  const last = parts[parts.length - 1];
  const mid = parts.slice(1, -1).join(' ');
  let group;
  if (parts[1] === 'banner') group = `${PAGE_LABELS[(head === 'home' ? 'index' : head) + '.html'] || humanize(head)} · Page banner`;
  else if (head === 'faq') group = `FAQ · Question ${parts[1]}`;
  else if (head === 'home' && parts[1] === 'venue') group = 'Homepage · The Venue';
  else group = `${GROUPS[head] || humanize(head)}${mid ? ' · ' + humanize(mid) : ''}`;
  let label = FIELD_LABELS[last] || humanize(last);
  if (/^p\d$/.test(last)) label = 'Paragraph ' + last.slice(1);
  const numbered = last.match(/^(\d+)-(number|label|name|price)$/);
  if (numbered) label = `#${numbered[1]} ${humanize(numbered[2])}`;
  if (head === 'home' && parts[1] === 'amenities') label = `Item ${last}`;
  return {
    key, group, label, order,
    type: v.default.includes('\n') || v.default.length > 90 ? 'textarea' : 'line',
    default: v.default,
    usedOn: [...v.pages].sort((a, b) => (a === 'All pages' ? -1 : b === 'All pages' ? 1 : 0)),
    // where the text first appears on each page, so the admin lists texts in page order
    positions: v.positions,
  };
});
fs.writeFileSync(path.join(ROOT, 'data/texts.json'), JSON.stringify(textRegistry, null, 2) + '\n');
console.log('wrote data/texts.json (' + textRegistry.length + ' texts)');
