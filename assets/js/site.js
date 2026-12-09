lucide.createIcons();

// ---------- Shared reference-counted body scroll lock ----------
let scrollLockCount = 0;
function lockScroll() {
  scrollLockCount++;
  document.body.classList.add('overflow-hidden');
}
function unlockScroll() {
  scrollLockCount = Math.max(0, scrollLockCount - 1);
  if (scrollLockCount === 0) document.body.classList.remove('overflow-hidden');
}

// ---------- Mobile Nav Drawer ----------
const menuBtn = document.getElementById('menu-btn');
const mobileMenu = document.getElementById('mobile-menu');
const mobileDrawer = mobileMenu ? mobileMenu.querySelector('.mobile-drawer') : null;
let mobileMenuOpen = false;

function openMobileMenu() {
  if (mobileMenuOpen || !mobileMenu || !mobileDrawer) return;
  mobileMenuOpen = true;
  mobileMenu.classList.remove('hidden');
  lockScroll();
  requestAnimationFrame(() => mobileDrawer.classList.remove('translate-x-full'));
  menuBtn.innerHTML = '<i data-lucide="x" class="w-7 h-7"></i>';
  lucide.createIcons();
}

function closeMobileMenu() {
  if (!mobileMenuOpen || !mobileMenu || !mobileDrawer) return;
  mobileMenuOpen = false;
  mobileDrawer.classList.add('translate-x-full');
  menuBtn.innerHTML = '<i data-lucide="menu" class="w-7 h-7"></i>';
  lucide.createIcons();
  unlockScroll();
  setTimeout(() => { mobileMenu.classList.add('hidden'); }, 300);
}

menuBtn.addEventListener('click', () => {
  if (mobileMenuOpen) closeMobileMenu(); else openMobileMenu();
});


// ---------- Active nav link for the current page ----------
// Each page sets <body data-page="...">; header/menu links carry a matching data-nav.
const currentPage = document.body.getAttribute('data-page');
document.querySelectorAll('[data-nav]').forEach(link => {
  if (link.getAttribute('data-nav') === currentPage) {
    link.classList.add('is-active');
    link.setAttribute('aria-current', 'page');
  }
});

// Close mobile menu on backdrop click, close button, or any link/button click inside it
document.querySelectorAll('#mobile-menu [data-mobile-menu-close], #mobile-menu a, #mobile-menu button').forEach(el => {
  el.addEventListener('click', closeMobileMenu);
});

document.addEventListener('keydown', (e) => {
  if (e.key === 'Escape' && mobileMenuOpen) closeMobileMenu();
});

// ---------- Smooth scroll for all navbar / in-page anchor links ----------
document.querySelectorAll('a[href^="#"]').forEach(link => {
  link.addEventListener('click', (e) => {
    const href = link.getAttribute('href');
    if (href.length > 1) {
      const target = document.querySelector(href);
      if (target) {
        e.preventDefault();
        target.scrollIntoView({ behavior: 'smooth', block: 'start' });
      }
    }
  });
});

// ---------- Modal system (Booking / Menu Drawer / Video) ----------
function openModal(id, stacked = false) {
  const modal = document.getElementById(id);
  if (!modal) return;
  closeMobileMenu();
  // A stacked modal (e.g. Privacy Policy opened from the booking form) sits on top without closing the first one
  if (stacked) { modal.style.zIndex = '130'; modal.dataset.stacked = '1'; }
  modal.classList.remove('hidden');
  modal.classList.add('flex');
  lockScroll();

  if (id === 'modal-video') {
    const video = document.getElementById('vibe-video');
    if (video && video.play) {
      video.muted = false;
      video.play().catch(() => {
        // Autoplay-with-sound was blocked — fall back to a muted autoplay so the vibe still plays.
        video.muted = true;
        video.play().catch(() => {});
      });
    }
  }

  lucide.createIcons();
}

function closeModal(id) {
  const modal = document.getElementById(id);
  if (!modal) return;

  modal.classList.add('hidden');
  modal.classList.remove('flex');
  modal.style.zIndex = '';
  delete modal.dataset.stacked;
  unlockScroll();

  if (id === 'modal-booking') {
    const form = document.getElementById('booking-form');
    const success = document.getElementById('booking-success');
    if (form) form.classList.remove('hidden');
    if (success) success.classList.add('hidden');
    if (form) form.reset();
    document.querySelectorAll('.vip-option.selected').forEach(el => {
      el.classList.remove('selected');
      const check = el.querySelector('.vip-check');
      if (check) check.classList.add('hidden');
    });
    document.querySelectorAll('.vip-package-option.selected').forEach(el => {
      el.classList.remove('selected');
      const radio = el.querySelector('.vip-package-radio');
      if (radio) radio.setAttribute('data-lucide', 'circle');
    });
    const vipPackageInputReset = document.getElementById('vip-package-input');
    if (vipPackageInputReset) vipPackageInputReset.value = '';
    lucide.createIcons();
    const vipError = document.getElementById('vip-area-error');
    if (vipError) vipError.classList.add('hidden');
    if (typeof goToBookingStep === 'function') goToBookingStep(1);
  }

  if (id === 'modal-review') resetReviewForm();

  if (id === 'modal-video') {
    const video = document.getElementById('vibe-video');
    if (video && video.pause) {
      video.pause();
      video.currentTime = 0;
    }
  }
}

document.querySelectorAll('[data-open-modal]').forEach(btn => {
  btn.addEventListener('click', (e) => {
    e.preventDefault();
    // Opening a modal from inside another one (e.g. VIP Terms → Booking) swaps them instead of stacking,
    // unless the link has data-stack (e.g. "Privacy Policy" inside a form, so the form keeps what was typed)
    const parentModal = btn.closest('.modal-overlay');
    const stack = btn.hasAttribute('data-stack') && parentModal;
    if (parentModal && !stack) closeModal(parentModal.id);
    openModal(btn.getAttribute('data-open-modal'), !!stack);
  });
});

document.querySelectorAll('[data-close-modal]').forEach(el => {
  el.addEventListener('click', () => {
    const overlay = el.closest('.modal-overlay');
    if (overlay) closeModal(overlay.id);
  });
});

document.addEventListener('keydown', (e) => {
  if (e.key === 'Escape') {
    // Close only the top-most modal (a stacked one first)
    const open = Array.from(document.querySelectorAll('.modal-overlay')).filter(m => !m.classList.contains('hidden'));
    const top = open.find(m => m.dataset.stacked) || open[0];
    if (top) closeModal(top.id);
  }
});

// ---------- Input sanitization helper (defense-in-depth against XSS / malformed input) ----------
function sanitizeInput(value) {
  if (typeof value !== 'string') return '';
  // Strip angle brackets (blocks stray tags/script injection) and cap length.
  return value.replace(/[<>]/g, '').trim().slice(0, 200);
}

// Booking form submission -> show inline success state
const bookingForm = document.getElementById('booking-form');
if (bookingForm) {
  bookingForm.addEventListener('submit', (e) => {
    e.preventDefault();

    // Honeypot check: if this hidden field got filled, it was a bot — drop silently.
    const bookingHoneypot = document.getElementById('booking-website');
    if (bookingHoneypot && bookingHoneypot.value) return;

    const bookingNameInput = document.getElementById('booking-name');
    if (bookingNameInput) bookingNameInput.value = sanitizeInput(bookingNameInput.value);

    const vipInput = document.getElementById('vip-area-input');
    const vipError = document.getElementById('vip-area-error');
    if (vipInput && !vipInput.value) {
      if (vipError) vipError.classList.remove('hidden');
      document.getElementById('vip-area-field').scrollIntoView({ behavior: 'smooth', block: 'center' });
      return;
    }
    if (vipError) vipError.classList.add('hidden');

    // Send the request to the team (saved in Admin → Bookings).
    const bookingError = document.getElementById('booking-error');
    const submitBtn = bookingForm.querySelector('button[type="submit"]');
    if (bookingError) bookingError.classList.add('hidden');
    if (submitBtn) submitBtn.disabled = true;
    fetch('api/booking.php', { method: 'POST', body: new FormData(bookingForm), headers: { Accept: 'application/json' } })
      .then(r => r.json().catch(() => ({ ok: false })))
      .then(res => {
        if (!res.ok) throw new Error(res.error || 'Could not send your request. Please message us on WhatsApp instead.');
        bookingForm.classList.add('hidden');
        const success = document.getElementById('booking-success');
        if (success) success.classList.remove('hidden');
      })
      .catch(err => {
        if (bookingError) {
          bookingError.textContent = err.message;
          bookingError.classList.remove('hidden');
        }
      })
      .finally(() => { if (submitBtn) submitBtn.disabled = false; });
  });
}


// ---------- VIP Area visual selector ----------
document.querySelectorAll('.vip-option').forEach(btn => {
  btn.addEventListener('click', () => {
    document.querySelectorAll('.vip-option').forEach(other => {
      other.classList.remove('selected');
      const check = other.querySelector('.vip-check');
      if (check) check.classList.add('hidden');
    });
    btn.classList.add('selected');
    const check = btn.querySelector('.vip-check');
    if (check) check.classList.remove('hidden');
    const vipInput = document.getElementById('vip-area-input');
    if (vipInput) vipInput.value = btn.getAttribute('data-value');
    const vipError = document.getElementById('vip-area-error');
    if (vipError) vipError.classList.add('hidden');
  });
});

// ---------- VIP Bottle Package selector (optional, toggleable) ----------
document.querySelectorAll('.vip-package-option').forEach(btn => {
  btn.addEventListener('click', () => {
    const alreadySelected = btn.classList.contains('selected');
    document.querySelectorAll('.vip-package-option').forEach(other => {
      other.classList.remove('selected');
      const radio = other.querySelector('.vip-package-radio');
      if (radio) radio.setAttribute('data-lucide', 'circle');
    });
    const vipPackageInput = document.getElementById('vip-package-input');
    if (alreadySelected) {
      if (vipPackageInput) vipPackageInput.value = '';
      lucide.createIcons();
      return;
    }
    btn.classList.add('selected');
    const radio = btn.querySelector('.vip-package-radio');
    if (radio) radio.setAttribute('data-lucide', 'circle-dot');
    if (vipPackageInput) vipPackageInput.value = btn.getAttribute('data-value');
    lucide.createIcons();
  });
});

// ---------- Booking Modal: 2-Step Wizard (Reservation Details -> VIP Package & Confirm) ----------
const bookingStep1 = document.getElementById('booking-step-1');
const bookingStep2 = document.getElementById('booking-step-2');
const bookingNextBtn = document.getElementById('booking-next-btn');
const bookingBackBtn = document.getElementById('booking-back-btn');
const bookingStepLabel = document.getElementById('booking-step-label');
const bookingStepDots = document.querySelectorAll('.booking-step-dot');
const bookingSubmitBtn = bookingForm ? bookingForm.querySelector('button[type="submit"]') : null;

function goToBookingStep(step) {
  if (!bookingStep1 || !bookingStep2) return;
  bookingStep1.classList.toggle('hidden', step !== 1);
  bookingStep2.classList.toggle('hidden', step !== 2);
  if (bookingStepLabel) bookingStepLabel.textContent = `STEP ${step} OF 2`;
  bookingStepDots.forEach(dot => {
    const dotStep = Number(dot.getAttribute('data-step-dot'));
    dot.classList.toggle('bg-gold', dotStep <= step);
    dot.classList.toggle('bg-white/15', dotStep > step);
  });
  if (bookingSubmitBtn) bookingSubmitBtn.disabled = step !== 2;
  const modalCard = document.querySelector('#modal-booking .modal-card');
  if (modalCard) modalCard.scrollTop = 0;
}

if (bookingNextBtn && bookingStep1) {
  bookingNextBtn.addEventListener('click', () => {
    const step1Fields = bookingStep1.querySelectorAll('input[required], select[required]');
    for (const field of step1Fields) {
      if (!field.checkValidity()) {
        field.reportValidity();
        return;
      }
    }
    const vipInput = document.getElementById('vip-area-input');
    const vipError = document.getElementById('vip-area-error');
    if (vipInput && !vipInput.value) {
      if (vipError) vipError.classList.remove('hidden');
      document.getElementById('vip-area-field').scrollIntoView({ behavior: 'smooth', block: 'center' });
      return;
    }
    if (vipError) vipError.classList.add('hidden');
    goToBookingStep(2);
  });
}

if (bookingBackBtn) {
  bookingBackBtn.addEventListener('click', () => goToBookingStep(1));
}

// ---------- Weekly Schedule Filter Tabs ----------
document.querySelectorAll('.schedule-filter').forEach(btn => {
  btn.addEventListener('click', () => {
    const filter = btn.getAttribute('data-filter');

    document.querySelectorAll('.schedule-filter').forEach(b => {
      b.classList.remove('active', 'bg-gold', 'border-gold', 'text-night-deep');
      b.classList.add('border-night-line', 'text-slate-300');
    });
    btn.classList.add('active', 'bg-gold', 'border-gold', 'text-night-deep');
    btn.classList.remove('border-night-line', 'text-slate-300');

    document.querySelectorAll('.schedule-card').forEach(card => {
      const match = filter === 'all' || card.getAttribute('data-category') === filter;
      card.classList.toggle('hidden', !match);
    });
  });
});

// ---------- Upcoming Events: real dates, sorted from today ----------
// Any [data-event-list] container whose children carry data-day (0 = Sunday)
// gets each child's next calendar date filled in and is re-ordered from today.
(function fillEventDates() {
  const months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
  const today = new Date();
  today.setHours(0, 0, 0, 0);
  document.querySelectorAll('[data-event-list]').forEach(list => {
    const items = Array.from(list.querySelectorAll(':scope > [data-day]')).map(item => {
      const offset = (Number(item.dataset.day) - today.getDay() + 7) % 7;
      const date = new Date(today.getFullYear(), today.getMonth(), today.getDate() + offset);
      const dayNum = item.querySelector('.event-day-num');
      const month = item.querySelector('.event-month');
      if (dayNum) dayNum.textContent = String(date.getDate()).padStart(2, '0');
      if (month) month.textContent = months[date.getMonth()];
      return { item, offset };
    });
    items.sort((a, b) => a.offset - b.offset).forEach(({ item }) => list.appendChild(item));
    list.scrollLeft = 0;
  });
})();

// ---------- Generic horizontal carousels (Specials, Events, Venue) ----------
document.querySelectorAll('[data-carousel-prev], [data-carousel-next]').forEach(btn => {
  const track = document.getElementById(btn.getAttribute('data-carousel-prev') || btn.getAttribute('data-carousel-next'));
  if (!track) return;
  const direction = btn.hasAttribute('data-carousel-prev') ? -1 : 1;
  btn.addEventListener('click', () => {
    const first = track.firstElementChild;
    const step = first ? first.getBoundingClientRect().width + 16 : track.clientWidth * 0.8;
    track.scrollBy({ left: direction * step, behavior: 'smooth' });
  });
});

// ---------- DJ Lineup Carousel ----------
const djCarousel = document.getElementById('dj-carousel');
const djCarouselPrev = document.getElementById('dj-carousel-prev');
const djCarouselNext = document.getElementById('dj-carousel-next');
if (djCarousel && djCarouselPrev && djCarouselNext) {
  // Arrows scroll whichever tab panel (Weekly Schedule / Featured & Past DJs) is visible
  const scrollDjCarousel = (direction) => {
    const panel = document.querySelector('.dj-view-panel:not(.hidden)') || djCarousel;
    const card = panel.querySelector('.dj-lineup-card');
    const amount = card ? card.getBoundingClientRect().width + 20 : 280;
    panel.scrollBy({ left: direction * amount, behavior: 'smooth' });
  };
  djCarouselPrev.addEventListener('click', () => scrollDjCarousel(-1));
  djCarouselNext.addEventListener('click', () => scrollDjCarousel(1));
}

// ---------- Featured Artists tabs: Weekly Schedule vs All-Time Roster ----------
const djViewTabs = document.querySelectorAll('.dj-view-tab');
djViewTabs.forEach(tab => {
  tab.addEventListener('click', () => {
    const targetId = tab.getAttribute('data-dj-tab');

    djViewTabs.forEach(t => {
      const isActive = t === tab;
      t.setAttribute('aria-selected', isActive ? 'true' : 'false');
      t.classList.toggle('bg-gold', isActive);
      t.classList.toggle('border-gold', isActive);
      t.classList.toggle('text-night-deep', isActive);
      t.classList.toggle('border-night-line', !isActive);
      t.classList.toggle('text-slate-300', !isActive);
      t.classList.toggle('hover:border-gold', !isActive);
      t.classList.toggle('hover:text-gold', !isActive);
    });

    document.querySelectorAll('.dj-view-panel').forEach(panel => {
      const isMatch = panel.id === targetId;
      panel.classList.toggle('hidden', !isMatch);
      if (isMatch) {
        panel.scrollLeft = 0;
        panel.classList.remove('tab-active');
        void panel.offsetWidth; // restart fade-in animation
        panel.classList.add('tab-active');
      }
    });
  });
});

// ---------- "Book Table for Event" buttons: pre-fill booking form's event ----------
document.querySelectorAll('.book-event-btn').forEach(btn => {
  btn.addEventListener('click', () => {
    const eventSelect = document.getElementById('booking-event-select');
    const eventName = btn.getAttribute('data-event');
    if (eventSelect && eventName) eventSelect.value = eventName;
    openModal('modal-booking');
  });
});

// ---------- Interactive VIP Menu Tabs ----------
document.querySelectorAll('.menu-tab-btn').forEach(btn => {
  btn.addEventListener('click', () => {
    const tab = btn.getAttribute('data-tab');

    document.querySelectorAll('.menu-tab-btn').forEach(b => {
      b.classList.remove('active', 'bg-gold', 'border-gold', 'text-night-deep');
      b.classList.add('border-night-line', 'text-slate-300');
    });
    btn.classList.add('active', 'bg-gold', 'border-gold', 'text-night-deep');
    btn.classList.remove('border-night-line', 'text-slate-300');

    document.querySelectorAll('.menu-tab-panel').forEach(panel => {
      const isMatch = panel.getAttribute('data-tab-panel') === tab;
      panel.classList.toggle('hidden', !isMatch);
      if (isMatch) {
        panel.classList.remove('tab-active');
        void panel.offsetWidth; // restart the fade-in animation on repeated clicks
        panel.classList.add('tab-active');
      }
    });
  });
});

// ---------- Instagram-style Story Highlights ----------
document.querySelectorAll('.story-avatar').forEach(btn => {
  btn.addEventListener('click', () => {
    const img = document.getElementById('story-modal-img');
    const title = document.getElementById('story-modal-title');
    const desc = document.getElementById('story-modal-desc');
    if (img) img.src = btn.getAttribute('data-story-img');
    if (title) title.textContent = btn.getAttribute('data-story-title');
    if (desc) desc.textContent = btn.getAttribute('data-story-desc');
    openModal('story-modal');
  });
});

// ---------- Gallery Lightbox Viewer ----------
const galleryPhotoEls = Array.from(document.querySelectorAll('.gallery-photo'));
const galleryImageSrcs = galleryPhotoEls.map(el => el.getAttribute('data-src'));
const lightboxImg = document.getElementById('lightbox-img');
const lightboxCounter = document.getElementById('lightbox-counter');
let lightboxIndex = 0;

function updateLightboxImage() {
  if (!lightboxImg || galleryImageSrcs.length === 0) return;
  lightboxImg.src = galleryImageSrcs[lightboxIndex];
  if (lightboxCounter) lightboxCounter.textContent = (lightboxIndex + 1) + ' / ' + galleryImageSrcs.length;
}

galleryPhotoEls.forEach((el, index) => {
  el.addEventListener('click', () => {
    lightboxIndex = index;
    updateLightboxImage();
    openModal('modal-lightbox');
  });
});

const lightboxPrevBtn = document.getElementById('lightbox-prev');
const lightboxNextBtn = document.getElementById('lightbox-next');
if (lightboxPrevBtn) {
  lightboxPrevBtn.addEventListener('click', (e) => {
    e.stopPropagation();
    lightboxIndex = (lightboxIndex - 1 + galleryImageSrcs.length) % galleryImageSrcs.length;
    updateLightboxImage();
  });
}
if (lightboxNextBtn) {
  lightboxNextBtn.addEventListener('click', (e) => {
    e.stopPropagation();
    lightboxIndex = (lightboxIndex + 1) % galleryImageSrcs.length;
    updateLightboxImage();
  });
}

document.addEventListener('keydown', (e) => {
  const lightbox = document.getElementById('modal-lightbox');
  if (!lightbox || lightbox.classList.contains('hidden')) return;
  if (e.key === 'ArrowRight' && lightboxNextBtn) lightboxNextBtn.click();
  if (e.key === 'ArrowLeft' && lightboxPrevBtn) lightboxPrevBtn.click();
});

// ---------- FAQ Accordion ----------
document.querySelectorAll('.faq-item').forEach(item => {
  const toggle = item.querySelector('.faq-toggle');
  toggle.setAttribute('aria-expanded', 'false');
  toggle.addEventListener('click', () => {
    const isOpen = item.classList.contains('open');
    document.querySelectorAll('.faq-item.open').forEach(openItem => {
      if (openItem !== item) {
        openItem.classList.remove('open');
        openItem.querySelector('.faq-toggle').setAttribute('aria-expanded', 'false');
        const openIcon = openItem.querySelector('.faq-icon');
        if (openIcon) openIcon.setAttribute('data-lucide', 'plus');
      }
    });
    item.classList.toggle('open', !isOpen);
    toggle.setAttribute('aria-expanded', !isOpen ? 'true' : 'false');
    // Re-query: lucide.createIcons() replaces the <i> with an <svg>, so a cached node goes stale
    const icon = item.querySelector('.faq-icon');
    if (icon) icon.setAttribute('data-lucide', !isOpen ? 'minus' : 'plus');
    lucide.createIcons();
  });
});

// ---------- Floating Audio Vibe Player (+ Hero corner toggle, shared state) ----------
const audioToggle = document.getElementById('audio-toggle');
const audioIcon = document.getElementById('audio-icon');
const audioEqualizer = document.getElementById('audio-equalizer');
const audioLabel = document.getElementById('audio-label');
const vibeAudio = document.getElementById('vibe-audio');
const heroAudioToggle = document.getElementById('hero-audio-toggle');
const heroAudioIcon = document.getElementById('hero-audio-icon');
let audioPlaying = false;

function setAudioPlayingUI(playing) {
  audioPlaying = playing;
  if (audioToggle) {
    audioToggle.setAttribute('aria-pressed', playing ? 'true' : 'false');
    audioToggle.setAttribute('aria-label', playing ? 'Pause island vibe music' : 'Play island vibe music');
    audioToggle.classList.toggle('audio-playing', playing);
  }
  if (audioIcon) audioIcon.classList.toggle('hidden', playing);
  if (audioEqualizer) {
    audioEqualizer.classList.toggle('hidden', !playing);
    audioEqualizer.classList.toggle('flex', playing);
  }
  if (audioLabel) audioLabel.textContent = playing ? 'Now Playing' : 'Island Vibe';
  if (heroAudioToggle) {
    heroAudioToggle.setAttribute('aria-pressed', playing ? 'true' : 'false');
    heroAudioToggle.setAttribute('aria-label', playing ? 'Pause island vibe music' : 'Play island vibe music');
  }
  if (heroAudioIcon) heroAudioIcon.setAttribute('data-lucide', playing ? 'volume-x' : 'volume-2');
  lucide.createIcons();
}

function toggleVibeAudio() {
  if (!vibeAudio) return;
  if (!audioPlaying) {
    // Pause the resident DJ mix player, if it's playing, so only one track plays at a time
    if (sbcPlayerAudio && !sbcPlayerAudio.paused) {
      sbcPlayerAudio.pause();
      setSbcPlayerUI(false);
    }
    vibeAudio.play().then(() => {
      setAudioPlayingUI(true);
    }).catch(() => {
      if (audioLabel) {
        const original = audioLabel.textContent;
        audioLabel.textContent = "Couldn't play — tap again";
        audioLabel.classList.remove('hidden');
        setTimeout(() => { audioLabel.textContent = original; }, 3000);
      }
    });
  } else {
    vibeAudio.pause();
    setAudioPlayingUI(false);
  }
}

if (vibeAudio) {
  if (audioToggle) audioToggle.addEventListener('click', toggleVibeAudio);
  if (heroAudioToggle) heroAudioToggle.addEventListener('click', toggleVibeAudio);

  vibeAudio.addEventListener('ended', () => setAudioPlayingUI(false));
  vibeAudio.addEventListener('pause', () => {
    if (audioPlaying && vibeAudio.paused) setAudioPlayingUI(false);
  });
}

// ---------- Site config from the admin (opening hours, weekly events, VIP packages) ----------
const SBC_CONFIG = (() => {
  try { return JSON.parse(document.getElementById('sbc-config').textContent); } catch (e) { return null; }
})();

// Current time in Siargao (Asia/Manila), whatever the visitor's own time zone is.
const manilaClock = new Intl.DateTimeFormat('en-US', { timeZone: 'Asia/Manila', weekday: 'short', hour: 'numeric', minute: 'numeric', second: 'numeric', hourCycle: 'h23' });
function manilaNow() {
  const p = Object.fromEntries(manilaClock.formatToParts(new Date()).map(x => [x.type, x.value]));
  return { day: ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'].indexOf(p.weekday), min: Number(p.hour) * 60 + Number(p.minute), sec: Number(p.second) };
}
const toMinutes = hhmm => { const [h, m] = String(hhmm || '0:0').split(':').map(Number); return h * 60 + m; };
const to12h = hhmm => { const [h, m] = String(hhmm).split(':').map(Number); return `${((h + 11) % 12) + 1}:${String(m).padStart(2, '0')} ${h < 12 ? 'AM' : 'PM'}`; };
const DAY_SHORT = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];

// ---------- Next Event Countdown ----------
function getNextEvent() {
  const events = (SBC_CONFIG && SBC_CONFIG.events) || [];
  const now = manilaNow();
  const nowSec = now.min * 60 + now.sec;
  for (let i = 0; i < 8; i++) {
    const day = (now.day + i) % 7;
    const entry = events.find(e => e.day === day);
    if (!entry) continue;
    const secondsLeft = (i * 1440 + entry.hour * 60 + entry.minute) * 60 - nowSec;
    if (secondsLeft > 0) return { secondsLeft, name: entry.name };
  }
  return null;
}

function updateCountdown() {
  const nameEl = document.getElementById('countdown-event-name');
  const timerEl = document.getElementById('countdown-timer');
  if (!nameEl || !timerEl) return;
  const next = getNextEvent();
  if (!next) { timerEl.textContent = '--h --m --s'; return; }
  nameEl.textContent = next.name;
  const totalSeconds = Math.max(0, next.secondsLeft);
  const days = Math.floor(totalSeconds / 86400);
  const hours = Math.floor((totalSeconds % 86400) / 3600);
  const minutes = Math.floor((totalSeconds % 3600) / 60);
  const seconds = totalSeconds % 60;
  const pad = n => String(n).padStart(2, '0');
  timerEl.textContent = (days > 0 ? days + 'd ' : '') + pad(hours) + 'h ' + pad(minutes) + 'm ' + pad(seconds) + 's';
}

updateCountdown();
setInterval(updateCountdown, 1000);

// ---------- Live Siargao Weather Badge (Open-Meteo, no API key needed) ----------
function weatherCodeToIcon(code, isDay) {
  if (code === 0) return isDay ? '☀️' : '🌙';
  if (code === 1) return isDay ? '🌤️' : '🌙';
  if (code === 2) return '⛅';
  if (code === 3) return '☁️';
  if (code === 45 || code === 48) return '🌫️';
  if ([51, 53, 55, 56, 57].includes(code)) return '🌦️';
  if ([61, 63, 65, 66, 67, 80, 81, 82].includes(code)) return '🌧️';
  if ([71, 73, 75, 77, 85, 86].includes(code)) return '❄️';
  if ([95, 96, 99].includes(code)) return '⛈️';
  return '🌤️';
}

async function updateWeatherBadge() {
  const badgeText = document.getElementById('weather-badge-text');
  const badgeIcon = document.getElementById('weather-badge-icon');
  if (!badgeText) return; // badge not on this page — nothing to do

  try {
    const controller = new AbortController();
    const timeoutId = setTimeout(() => controller.abort(), 6000);

    const response = await fetch(
      'https://api.open-meteo.com/v1/forecast?latitude=9.8008&longitude=126.1593&current_weather=true&timezone=Asia%2FManila',
      { signal: controller.signal }
    );
    clearTimeout(timeoutId);

    if (!response.ok) throw new Error('Weather request failed with status ' + response.status);
    const data = await response.json();
    const current = data && data.current_weather;
    if (!current || typeof current.temperature !== 'number') throw new Error('Unexpected weather response');

    const temp = Math.round(current.temperature);
    const icon = weatherCodeToIcon(current.weathercode, current.is_day);

    if (badgeIcon) badgeIcon.textContent = icon;
    badgeText.textContent = 'Cloud 9, Siargao · ' + temp + '°C';
  } catch (err) {
    // Offline or the API failed for any reason — silently keep the static
    // fallback text already baked into the HTML ("Cloud 9, Siargao · 28°C").
  }
}

updateWeatherBadge();
// Refresh every 15 minutes so the badge stays current during a long visit.
setInterval(updateWeatherBadge, 15 * 60 * 1000);

// ---------- Live Open/Closed status badge ----------
// Uses the opening hours set in Admin → Business Info, in Siargao time.
// A closing time earlier than the opening time means "after midnight" (e.g. 4:00 PM – 2:00 AM).
function openingStatus() {
  const hours = SBC_CONFIG && SBC_CONFIG.hours;
  if (!hours) return null;
  const now = manilaNow();
  const span = day => {
    const h = hours[day];
    if (!h || h.closed) return null;
    const open = toMinutes(h.open);
    let close = toMinutes(h.close);
    if (close <= open) close += 1440;
    return { open, close, h };
  };
  const yesterday = span((now.day + 6) % 7);
  if (yesterday && now.min + 1440 < yesterday.close) return { open: true, until: yesterday.h.close };
  const today = span(now.day);
  if (today && now.min >= today.open && now.min < today.close) return { open: true, until: today.h.close };
  if (today && now.min < today.open) return { open: false, opens: to12h(today.h.open) };
  for (let i = 1; i <= 7; i++) {
    const d = (now.day + i) % 7;
    const next = span(d);
    if (next) return { open: false, opens: (i === 1 ? 'tomorrow ' : DAY_SHORT[d] + ' ') + to12h(next.h.open) };
  }
  return { open: false, opens: '' };
}

function updateOperatingStatus() {
  const dot = document.getElementById('operating-status-dot');
  const label = document.getElementById('operating-status-label');
  const hours = document.getElementById('operating-status-hours');
  if (!dot || !label || !hours) return;
  const status = openingStatus();
  if (!status) return;

  dot.className = 'block w-2 h-2 rounded-full ' + (status.open
    ? 'bg-emerald-500 animate-pulse shadow-[0_0_8px_rgba(16,185,129,0.8)]'
    : 'bg-amber-500/80');
  label.className = 'font-semibold tracking-wider ' + (status.open ? 'text-emerald-400' : 'text-amber-400/90');
  label.textContent = status.open ? 'OPEN NOW' : 'CLOSED NOW';
  hours.textContent = status.open ? 'until ' + to12h(status.until) : (status.opens ? 'Opens ' + status.opens : '');
}

updateOperatingStatus();
// Re-check every 30 seconds so the badge flips right at opening/closing time.
setInterval(updateOperatingStatus, 30 * 1000);

// ---------- Footer copyright year ----------
const footerYear = document.getElementById('footer-year');
if (footerYear) footerYear.textContent = String(new Date().getFullYear());

// ---------- Newsletter subscribe feedback (front-end only) ----------
const subscribeForm = document.getElementById('subscribe-form');
const subscribeEmail = document.getElementById('subscribe-email');
const subscribeBtn = document.getElementById('subscribe-btn');
const subscribeToast = document.getElementById('subscribe-toast');
const SUBSCRIBE_BTN_DEFAULT = ['bg-gradient-to-r', 'from-gold-light', 'to-gold', 'text-night-deep'];
const SUBSCRIBE_BTN_SUCCESS = ['bg-emerald-500', 'text-white'];
const TOAST_HIDDEN = ['opacity-0', 'translate-y-4'];
let subscribeTimers = [];

function setSubscribeError(hasError) {
  subscribeForm.classList.toggle('ring-rose-500', hasError);
  subscribeForm.classList.toggle('ring-transparent', !hasError);
  subscribeEmail.setAttribute('aria-invalid', hasError ? 'true' : 'false');
}

if (subscribeForm && subscribeEmail && subscribeBtn && subscribeToast) {
  subscribeEmail.addEventListener('input', () => setSubscribeError(false));

  subscribeForm.addEventListener('submit', (e) => {
    e.preventDefault();
    const value = subscribeEmail.value.trim();
    const isValid = value !== '' && /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value);

    if (!isValid) {
      setSubscribeError(true);
      subscribeEmail.focus();
      return;
    }

    const subscribeConsent = document.getElementById('subscribe-consent');
    if (subscribeConsent && !subscribeConsent.checked) {
      subscribeConsent.focus();
      subscribeConsent.closest('label').classList.add('text-rose-400');
      setTimeout(() => subscribeConsent.closest('label').classList.remove('text-rose-400'), 2500);
      return;
    }

    setSubscribeError(false);
    subscribeTimers.forEach(clearTimeout);
    subscribeBtn.disabled = true;

    // Save the email (listed in Admin → Subscribers)
    const body = new FormData();
    body.set('email', value);
    body.set('consent', '1');
    fetch('api/subscribe.php', { method: 'POST', body, headers: { Accept: 'application/json' } })
      .then(r => r.json().catch(() => ({ ok: false })))
      .then(res => {
        if (!res.ok) throw new Error(res.error || 'error');
        subscribeBtn.classList.remove(...SUBSCRIBE_BTN_DEFAULT);
        subscribeBtn.classList.add(...SUBSCRIBE_BTN_SUCCESS);
        subscribeBtn.textContent = 'Subscribed! ✨';
        subscribeToast.classList.remove(...TOAST_HIDDEN);
        subscribeTimers = [
          setTimeout(() => { subscribeEmail.value = ''; }, 1500),
          setTimeout(() => {
            subscribeToast.classList.add(...TOAST_HIDDEN);
            subscribeBtn.classList.remove(...SUBSCRIBE_BTN_SUCCESS);
            subscribeBtn.classList.add(...SUBSCRIBE_BTN_DEFAULT);
            subscribeBtn.textContent = 'Join Now';
          }, 4000)
        ];
      })
      .catch(() => {
        setSubscribeError(true);
        subscribeBtn.textContent = 'Try again';
        subscribeTimers = [setTimeout(() => { subscribeBtn.textContent = 'Join Now'; }, 3000)];
      })
      .finally(() => { subscribeBtn.disabled = false; });
  });
}

// ---------- Guest Reviews: "Leave a Review" modal (saved for admin approval) ----------
const reviewForm = document.getElementById('review-form');
const reviewToast = document.getElementById('review-toast');
const reviewStarBtns = Array.from(document.querySelectorAll('.review-star-btn'));
const reviewRatingText = document.getElementById('review-rating-text');
const reviewComment = document.getElementById('review-comment');
const reviewCommentCount = document.getElementById('review-comment-count');
const reviewError = document.getElementById('review-error');
const RATING_WORDS = ['Tap to rate', 'Not great', 'Could be better', 'Good night', 'Great vibes', 'Unforgettable!'];
let reviewRating = 0;
let reviewToastTimer = null;

function paintReviewStars(value) {
  reviewStarBtns.forEach(btn => {
    const on = Number(btn.getAttribute('data-rating')) <= value;
    btn.classList.toggle('text-gold', on);
    btn.classList.toggle('text-white/25', !on);
    const svg = btn.querySelector('svg');
    if (svg) svg.classList.toggle('fill-gold', on);
  });
}

function setReviewRating(value) {
  reviewRating = value;
  reviewStarBtns.forEach(btn => {
    btn.setAttribute('aria-checked', Number(btn.getAttribute('data-rating')) === value ? 'true' : 'false');
  });
  paintReviewStars(value);
  if (reviewRatingText) reviewRatingText.textContent = RATING_WORDS[value];
}

function resetReviewForm() {
  if (!reviewForm) return;
  reviewForm.reset();
  setReviewRating(0);
  if (reviewCommentCount) reviewCommentCount.textContent = '0';
  if (reviewError) reviewError.classList.add('hidden');
}


if (reviewForm && reviewToast) {
  reviewStarBtns.forEach(btn => {
    const value = Number(btn.getAttribute('data-rating'));
    btn.addEventListener('click', () => setReviewRating(value));
    btn.addEventListener('mouseenter', () => paintReviewStars(value));
    btn.addEventListener('mouseleave', () => paintReviewStars(reviewRating));
  });

  if (reviewComment && reviewCommentCount) {
    reviewComment.addEventListener('input', () => {
      reviewCommentCount.textContent = String(reviewComment.value.length);
    });
  }

  reviewForm.addEventListener('submit', (e) => {
    e.preventDefault();
    const name = document.getElementById('review-name').value.trim();
    const category = document.getElementById('review-category').value;
    const comment = reviewComment.value.trim();

    let message = '';
    if (!name) message = 'Please enter your name.';
    else if (!reviewRating) message = 'Please choose a star rating.';
    else if (!category) message = 'Please pick a category.';
    else if (comment.length < 10) message = 'Please write at least 10 characters about your experience.';
    else if (!document.getElementById('review-consent').checked) message = 'Please tick the box to agree to the Privacy Policy.';

    if (message) {
      reviewError.textContent = message;
      reviewError.classList.remove('hidden');
      return;
    }

    // Send to the server; it is saved as "pending" and shown on the site once an admin approves it.
    const submitBtn = reviewForm.querySelector('button[type="submit"]');
    if (submitBtn) submitBtn.disabled = true;
    const body = new FormData();
    body.set('name', name);
    body.set('rating', String(reviewRating));
    body.set('category', category);
    body.set('comment', comment);
    body.set('website', (document.getElementById('review-website') || {}).value || '');
    body.set('consent', '1');
    fetch('api/review.php', { method: 'POST', body, headers: { Accept: 'application/json' } })
      .then(r => r.json().catch(() => ({ ok: false })))
      .then(res => {
        if (!res.ok) throw new Error(res.error || 'Could not send your review. Please try again.');
        markReviewPrompt('done');
        closeModal('modal-review');
        clearTimeout(reviewToastTimer);
        reviewToast.classList.remove('opacity-0', 'translate-y-4');
        reviewToastTimer = setTimeout(() => reviewToast.classList.add('opacity-0', 'translate-y-4'), 4500);
      })
      .catch(err => {
        reviewError.textContent = err.message || 'Could not send your review. Please try again.';
        reviewError.classList.remove('hidden');
      })
      .finally(() => { if (submitBtn) submitBtn.disabled = false; });
  });
}

// ---------- Timed "Rate your experience" prompt ----------
// Shows after 60s of *visible* browsing time. Never shown again after a review is submitted;
// "Maybe later" / close snoozes it for 7 days. Stored per-browser only (localStorage).
const REVIEW_PROMPT_DELAY_S = 60;
const REVIEW_PROMPT_SNOOZE_MS = 7 * 24 * 60 * 60 * 1000;
const REVIEW_PROMPT_KEY = 'sbc-review-prompt';
const reviewPrompt = document.getElementById('review-prompt');
const PROMPT_HIDDEN = ['opacity-0', 'translate-y-6', 'pointer-events-none'];

function readReviewPrompt() {
  try { return JSON.parse(localStorage.getItem(REVIEW_PROMPT_KEY) || 'null'); } catch (e) { return null; }
}
function markReviewPrompt(status) {
  try { localStorage.setItem(REVIEW_PROMPT_KEY, JSON.stringify({ status, at: Date.now() })); } catch (e) {}
}
function reviewPromptAllowed() {
  const saved = readReviewPrompt();
  if (!saved) return true;
  if (saved.status === 'done') return false;
  return Date.now() - saved.at > REVIEW_PROMPT_SNOOZE_MS;
}
function anyModalOpen() {
  return Array.from(document.querySelectorAll('.modal-overlay')).some(m => !m.classList.contains('hidden'));
}
function showReviewPrompt() {
  reviewPrompt.classList.remove(...PROMPT_HIDDEN);
  reviewPrompt.setAttribute('aria-hidden', 'false');
}
function hideReviewPrompt() {
  reviewPrompt.classList.add(...PROMPT_HIDDEN);
  reviewPrompt.setAttribute('aria-hidden', 'true');
}

if (reviewPrompt && reviewPromptAllowed()) {
  let visibleSeconds = 0;
  const promptTimer = setInterval(() => {
    if (document.visibilityState !== 'visible') return;
    visibleSeconds++;
    // Wait politely if the visitor is busy in a modal (booking, menu, video...)
    if (visibleSeconds >= REVIEW_PROMPT_DELAY_S && !anyModalOpen()) {
      clearInterval(promptTimer);
      if (reviewPromptAllowed()) showReviewPrompt(); // re-check: they may have reviewed meanwhile
    }
  }, 1000);

  const promptStars = Array.from(reviewPrompt.querySelectorAll('.review-prompt-star'));
  const paintPromptStars = (value) => promptStars.forEach(btn => {
    const on = Number(btn.getAttribute('data-prompt-rating')) <= value;
    btn.classList.toggle('text-gold', on);
    btn.classList.toggle('text-white/25', !on);
    const svg = btn.querySelector('svg');
    if (svg) svg.classList.toggle('fill-gold', on);
  });

  promptStars.forEach(btn => {
    const value = Number(btn.getAttribute('data-prompt-rating'));
    btn.addEventListener('mouseenter', () => paintPromptStars(value));
    btn.addEventListener('mouseleave', () => paintPromptStars(0));
    btn.addEventListener('click', () => {
      hideReviewPrompt();
      markReviewPrompt('snoozed'); // upgraded to 'done' once the review is actually submitted
      openModal('modal-review');
      setReviewRating(value);
      const nameInput = document.getElementById('review-name');
      if (nameInput) nameInput.focus();
    });
  });

  const snoozeReviewPrompt = () => { hideReviewPrompt(); markReviewPrompt('snoozed'); };
  document.getElementById('review-prompt-close').addEventListener('click', snoozeReviewPrompt);
  document.getElementById('review-prompt-later').addEventListener('click', snoozeReviewPrompt);
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && reviewPrompt.getAttribute('aria-hidden') === 'false') snoozeReviewPrompt();
  });
}

// ---------- DJ Card Preview Mix buttons ----------
const allPreviewAudios = Array.from(document.querySelectorAll('.dj-preview-audio'));
document.querySelectorAll('.dj-preview-btn').forEach(btn => {
  const audioEl = btn.parentElement.querySelector('.dj-preview-audio');
  const label = btn.querySelector('.dj-preview-label');
  if (!audioEl) return;

  audioEl.addEventListener('ended', () => {
    btn.classList.remove('playing');
    if (label) label.textContent = 'Preview Mix';
  });

  btn.addEventListener('click', () => {
    const isPlaying = btn.classList.contains('playing');

    // Pause any other DJ preview and the main ambient track so only one plays at a time
    allPreviewAudios.forEach(a => { if (a !== audioEl) a.pause(); });
    document.querySelectorAll('.dj-preview-btn.playing').forEach(other => {
      if (other !== btn) {
        other.classList.remove('playing');
        const otherLabel = other.querySelector('.dj-preview-label');
        if (otherLabel) otherLabel.textContent = 'Preview Mix';
      }
    });
    if (vibeAudio && !vibeAudio.paused) {
      vibeAudio.pause();
      setAudioPlayingUI(false);
    }
    if (sbcPlayerAudio && !sbcPlayerAudio.paused) {
      sbcPlayerAudio.pause();
      setSbcPlayerUI(false);
    }

    if (isPlaying) {
      audioEl.pause();
      btn.classList.remove('playing');
      if (label) label.textContent = 'Preview Mix';
    } else {
      audioEl.play().then(() => {
        btn.classList.add('playing');
        if (label) label.textContent = 'Pause Preview';
      }).catch(() => {
        if (label) {
          label.textContent = "Unavailable";
          setTimeout(() => { label.textContent = 'Preview Mix'; }, 2500);
        }
      });
    }
  });
});

// ---------- Floor Plan Visualizer (Experiences section) -> preselect zone in Booking Modal ----------
document.querySelectorAll('.floor-preview-zone').forEach(btn => {
  btn.addEventListener('click', () => {
    const value = btn.getAttribute('data-value');
    openModal('modal-booking');
    const match = document.querySelector(`#modal-booking .vip-option[data-value="${value}"]`);
    if (match) match.click();
  });
});

// ---------- "Listen to SBC Vibe" Resident DJ Mix Player ----------
const sbcPlayerAudio = document.getElementById('sbc-player-audio');
const sbcPlayerToggle = document.getElementById('sbc-player-toggle');
const sbcPlayerIcon = document.getElementById('sbc-player-icon');
const sbcPlayerEq = document.getElementById('sbc-player-eq');
const sbcPlayerIdleIcon = document.getElementById('sbc-player-idle-icon');
const sbcPlayerTrackTitle = document.getElementById('sbc-player-track-title');
const sbcTrackItems = Array.from(document.querySelectorAll('.sbc-track-item'));
let sbcPlaying = false;

function setSbcPlayerUI(playing) {
  sbcPlaying = playing;
  if (sbcPlayerToggle) sbcPlayerToggle.setAttribute('aria-pressed', playing ? 'true' : 'false');
  if (sbcPlayerIcon) sbcPlayerIcon.setAttribute('data-lucide', playing ? 'pause' : 'play');
  if (sbcPlayerEq) {
    sbcPlayerEq.classList.toggle('hidden', !playing);
    sbcPlayerEq.classList.toggle('flex', playing);
  }
  if (sbcPlayerIdleIcon) sbcPlayerIdleIcon.classList.toggle('hidden', playing);
  lucide.createIcons();
}

function selectSbcTrack(trackBtn, autoplay) {
  if (!sbcPlayerAudio || !trackBtn) return;

  sbcTrackItems.forEach(item => {
    item.classList.remove('active', 'bg-gold/10');
    const playIcon = item.querySelector('.sbc-track-play-icon');
    if (playIcon) { playIcon.classList.remove('text-gold'); playIcon.classList.add('text-slate-400'); }
  });
  trackBtn.classList.add('active', 'bg-gold/10');
  const activePlayIcon = trackBtn.querySelector('.sbc-track-play-icon');
  if (activePlayIcon) { activePlayIcon.classList.remove('text-slate-400'); activePlayIcon.classList.add('text-gold'); }

  const src = trackBtn.getAttribute('data-src');
  const title = trackBtn.getAttribute('data-title');
  if (sbcPlayerTrackTitle) sbcPlayerTrackTitle.textContent = title || '';

  if (src && sbcPlayerAudio.getAttribute('data-current-src') !== src) {
    sbcPlayerAudio.setAttribute('data-current-src', src);
    sbcPlayerAudio.src = src;
  }

  if (autoplay) {
    // Pause every other audio source on the page so only one plays at a time
    allPreviewAudios.forEach(a => a.pause());
    document.querySelectorAll('.dj-preview-btn.playing').forEach(otherBtn => {
      otherBtn.classList.remove('playing');
      const otherLabel = otherBtn.querySelector('.dj-preview-label');
      if (otherLabel) otherLabel.textContent = 'Preview Mix';
    });
    if (vibeAudio && !vibeAudio.paused) { vibeAudio.pause(); setAudioPlayingUI(false); }

    sbcPlayerAudio.play().then(() => setSbcPlayerUI(true)).catch(() => setSbcPlayerUI(false));
  }
}

if (sbcPlayerAudio && sbcTrackItems.length) {
  selectSbcTrack(sbcTrackItems[0], false);

  sbcTrackItems.forEach(item => {
    item.addEventListener('click', () => selectSbcTrack(item, true));
  });

  if (sbcPlayerToggle) {
    sbcPlayerToggle.addEventListener('click', () => {
      if (!sbcPlaying) {
        const active = sbcTrackItems.find(i => i.classList.contains('active')) || sbcTrackItems[0];
        selectSbcTrack(active, true);
      } else {
        sbcPlayerAudio.pause();
        setSbcPlayerUI(false);
      }
    });
  }

  sbcPlayerAudio.addEventListener('ended', () => setSbcPlayerUI(false));
  sbcPlayerAudio.addEventListener('pause', () => {
    if (sbcPlaying && sbcPlayerAudio.paused) setSbcPlayerUI(false);
  });
}

// ---------- VIP Table Price Estimator & Calculator ----------
const vipEstimatorSlider = document.getElementById('vip-estimator-slider');
const vipEstimatorGuests = document.getElementById('vip-estimator-guests');
const vipEstimatorZone = document.getElementById('vip-estimator-zone');
const vipEstimatorPrice = document.getElementById('vip-estimator-price');

// Package sizes and prices come from the admin (VIP Packages); these are only fallbacks.
const VIP_PACKAGES = ((SBC_CONFIG && SBC_CONFIG.packages) || [
  { name: 'Sunset Lounge', max: 4, price: 3500 },
  { name: 'Champagne Showers', max: 6, price: 6500 },
  { name: 'Island King', max: 10, price: 10000 },
]).filter(p => p.max > 0).sort((a, b) => a.max - b.max);
const VIP_GROUP = (SBC_CONFIG && SBC_CONFIG.group) || { base: 15000, perGuest: 1000 };

function updateVipEstimator(guests) {
  const pkg = VIP_PACKAGES.find(p => guests <= p.max);
  const largest = VIP_PACKAGES.length ? VIP_PACKAGES[VIP_PACKAGES.length - 1].max : 10;
  const zone = pkg ? pkg.name : 'Beachfront Group Package';
  const price = pkg ? pkg.price : VIP_GROUP.base + (guests - largest - 1) * VIP_GROUP.perGuest;

  if (vipEstimatorGuests) vipEstimatorGuests.textContent = guests;
  if (vipEstimatorZone) vipEstimatorZone.textContent = zone;
  if (vipEstimatorPrice) vipEstimatorPrice.textContent = '₱' + price.toLocaleString('en-PH');
}

if (vipEstimatorSlider) {
  updateVipEstimator(Number(vipEstimatorSlider.value));
  vipEstimatorSlider.addEventListener('input', () => updateVipEstimator(Number(vipEstimatorSlider.value)));
}

// ---------- DJ Lineup: day tabs + "on the decks now" (Philippine time) ----------
// Sets come from #dj-schedule-data (rendered by includes/djs.php). A set's night is the day it
// starts; times before 06:00 count as the same night (minutes > 1440), matching the PHP side.
(function djLineup() {
  const dataEl = document.getElementById('dj-schedule-data');
  if (!dataEl) return;
  let sets = [];
  try { sets = JSON.parse(dataEl.textContent); } catch (e) { return; }

  const DAY_NAMES = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
  const NIGHT_STARTS = 6 * 60;
  const manilaParts = new Intl.DateTimeFormat('en-US', { timeZone: 'Asia/Manila', weekday: 'short', hour: 'numeric', minute: 'numeric', hourCycle: 'h23' });

  function manilaNight() {
    const parts = Object.fromEntries(manilaParts.formatToParts(new Date()).map(p => [p.type, p.value]));
    let day = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'].indexOf(parts.weekday);
    let min = Number(parts.hour) * 60 + Number(parts.minute);
    if (min < NIGHT_STARTS) { day = (day + 6) % 7; min += 1440; }
    return { day, min };
  }

  // Day tabs (each schedule block on the page has its own tabs)
  document.querySelectorAll('.dj-schedule').forEach(block => {
    const tabs = block.querySelectorAll('.dj-day-tab');
    tabs.forEach(tab => tab.addEventListener('click', () => {
      tabs.forEach(t => {
        const on = t === tab;
        t.classList.toggle('is-active', on);
        t.setAttribute('aria-selected', on ? 'true' : 'false');
      });
      block.querySelectorAll('.dj-day-panel').forEach(p => { p.hidden = p.dataset.djPanel !== tab.dataset.djDay; });
    }));
  });

  let lastNight = null;
  function update() {
    const { day, min } = manilaNight();

    // When the night changes while the page is open, jump to the new "Tonight" tab
    if (lastNight !== null && lastNight !== day) {
      document.querySelectorAll(`.dj-day-tab[data-dj-day="${day}"]`).forEach(t => t.click());
    }
    lastNight = day;
    document.querySelectorAll('.dj-day-tab').forEach(t => {
      const label = t.querySelector('.dj-day-tonight');
      if (label) label.hidden = Number(t.dataset.djDay) !== day;
    });

    const tonight = sets.filter(s => s.day === day);
    const live = tonight.filter(s => s.start <= min && min < s.end);
    document.querySelectorAll('.dj-set[data-set-id]').forEach(li => {
      const set = sets.find(s => s.id === Number(li.dataset.setId));
      const isTonight = set && set.day === day;
      const isLive = isTonight && set.start <= min && min < set.end;
      li.classList.toggle('is-live', !!isLive);
      li.classList.toggle('is-past', !!(isTonight && set.end <= min));
      const badge = li.querySelector('.dj-set-live');
      if (badge) badge.hidden = !isLive;
    });

    // Next set: later tonight, otherwise the first set of the following nights
    let next = tonight.filter(s => s.start > min).sort((a, b) => a.start - b.start)[0];
    let nextDay = day;
    for (let i = 1; !next && i <= 7; i++) {
      nextDay = (day + i) % 7;
      next = sets.filter(s => s.day === nextDay).sort((a, b) => a.start - b.start)[0];
    }
    const when = s => (s.day === day ? 'Tonight' : DAY_NAMES[s.day]) + ' · ' + s.from + ' – ' + s.to;

    document.querySelectorAll('[data-dj-now]').forEach(card => {
      const photo = card.querySelector('[data-dj-now-photo]');
      const kicker = card.querySelector('[data-dj-now-kicker]');
      const name = card.querySelector('[data-dj-now-name]');
      const meta = card.querySelector('[data-dj-now-meta]');
      const nextEl = card.querySelector('[data-dj-now-next]');
      const show = live[0] || next;
      card.classList.toggle('is-live', live.length > 0);
      if (!show) {
        kicker.textContent = 'DJ Lineup';
        name.textContent = 'No sets scheduled yet';
        meta.textContent = '';
        nextEl.textContent = '';
        return;
      }
      photo.style.backgroundImage = `url('${show.photo}')`;
      photo.style.backgroundPosition = show.focus || ''; // focus point from Admin → DJ Lineup ('' = stylesheet default)
      if (live.length) {
        kicker.innerHTML = '<span class="live-dot"></span> On the decks now';
        name.textContent = live.map(s => s.name).join(' + ');
        meta.textContent = live.map(s => `${s.stage} · until ${s.to}`).join('  ·  ') + (live[0].genre ? ' · ' + live[0].genre : '');
        nextEl.textContent = next ? `Next up: ${next.name} — ${when(next)}` : '';
      } else {
        kicker.textContent = 'Next up';
        name.textContent = next.name;
        meta.textContent = when(next) + ' · ' + next.stage + (next.genre ? ' · ' + next.genre : '');
        nextEl.textContent = '';
      }
    });
  }
  update();
  setInterval(update, 30 * 1000);
})();

// ---------- Packages page: "Reserve" buttons open the booking form with the package chosen ----------
document.querySelectorAll('[data-book-package]').forEach(btn => {
  btn.addEventListener('click', () => {
    const name = btn.getAttribute('data-book-package');
    openModal('modal-booking');
    const option = [...document.querySelectorAll('#modal-booking .vip-package-option')].find(o => o.getAttribute('data-value') === name);
    if (option) {
      if (!option.classList.contains('selected')) option.click();
    } else {
      const input = document.getElementById('vip-package-input'); // packages added in the admin have no button in the form
      if (input) input.value = name;
    }
  });
});
