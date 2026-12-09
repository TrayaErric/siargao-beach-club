// SBC Admin: mobile sidebar, search, live crop preview and AJAX uploads with progress.
(function () {
  // ---------- Sidebar (off-canvas on mobile) ----------
  document.querySelectorAll('[data-sidebar-toggle]').forEach(el => {
    el.addEventListener('click', () => document.body.classList.toggle('sidebar-open'));
  });
  document.addEventListener('keydown', e => {
    if (e.key === 'Escape') document.body.classList.remove('sidebar-open');
  });

  // ---------- Toast notifications (saved / error messages) ----------
  document.querySelectorAll('.toast').forEach(toast => {
    const hide = () => { toast.classList.add('is-leaving'); setTimeout(() => toast.remove(), 300); };
    const close = toast.querySelector('.toast-close');
    if (close) close.addEventListener('click', hide);
    setTimeout(hide, toast.classList.contains('toast-error') ? 9000 : 5000);
  });

  // ---------- Friendly confirm popup (instead of the browser's) ----------
  const confirmDialog = document.getElementById('confirm-dialog');
  function askConfirm(message, okLabel) {
    if (!confirmDialog || typeof confirmDialog.showModal !== 'function') return Promise.resolve(window.confirm(message));
    confirmDialog.querySelector('[data-confirm-message]').textContent = message;
    const ok = confirmDialog.querySelector('[data-confirm-ok]');
    ok.textContent = okLabel || 'Yes, continue';
    confirmDialog.showModal();
    return new Promise(resolve => {
      confirmDialog.addEventListener('close', () => resolve(confirmDialog.returnValue === 'ok'), { once: true });
    });
  }
  // Buttons with data-confirm ask first; once confirmed the same button is clicked again.
  document.querySelectorAll('form:not(.upload-form) [data-confirm]').forEach(btn => {
    btn.addEventListener('click', e => {
      if (btn.dataset.confirmed === '1') { btn.dataset.confirmed = ''; return; }
      e.preventDefault();
      const danger = /delete|remove/i.test(btn.value + ' ' + btn.textContent);
      askConfirm(btn.dataset.confirm, danger ? 'Yes, delete' : 'Yes, continue').then(yes => {
        if (!yes) return;
        btn.dataset.confirmed = '1';
        btn.click();
      });
    });
  });

  // ---------- Text boxes grow with their content ----------
  const nativeAutosize = window.CSS && CSS.supports && CSS.supports('field-sizing', 'content');
  const autogrow = el => { if (nativeAutosize) return; el.style.height = 'auto'; el.style.height = (el.scrollHeight + 2) + 'px'; };
  const growAll = () => document.querySelectorAll('textarea[data-autogrow]').forEach(el => { if (el.offsetParent) autogrow(el); });
  document.querySelectorAll('textarea[data-autogrow]').forEach(el => el.addEventListener('input', () => autogrow(el)));
  growAll();
  // Re-measure once fonts/layout have settled and whenever the width changes
  window.addEventListener('load', growAll);
  if (document.fonts && document.fonts.ready) document.fonts.ready.then(growAll);
  let resizeTimer;
  window.addEventListener('resize', () => { clearTimeout(resizeTimer); resizeTimer = setTimeout(growAll, 120); });
  // Grow boxes that were hidden (e.g. inside a closed "Edit" panel) once they become visible
  document.querySelectorAll('details').forEach(d => d.addEventListener('toggle', () => {
    if (d.open) d.querySelectorAll('textarea[data-autogrow]').forEach(autogrow);
  }));

  // ---------- "Add …" forms open as a popup window ----------
  document.querySelectorAll('details.add-item').forEach(d => {
    d.addEventListener('toggle', () => {
      document.body.classList.toggle('modal-open', !!document.querySelector('details.add-item[open]'));
      if (d.open) {
        const first = d.querySelector('input:not([type=hidden]):not([type=checkbox]), select, textarea');
        if (first) setTimeout(() => first.focus(), 30);
      }
    });
  });
  document.addEventListener('keydown', e => {
    if (e.key !== 'Escape') return;
    document.querySelectorAll('details.add-item[open]').forEach(d => { d.open = false; });
  });

  // ---------- Show / hide password ----------
  document.querySelectorAll('[data-toggle-password]').forEach(btn => {
    btn.addEventListener('click', () => {
      const input = btn.parentElement.querySelector('input');
      const show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      btn.classList.toggle('is-on', show);
      btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
    });
  });

  // ---------- "Cancel" closes the add form ----------
  document.querySelectorAll('[data-close-details]').forEach(btn => {
    btn.addEventListener('click', () => {
      const d = btn.closest('details');
      if (d) { d.open = false; const f = btn.closest('form'); if (f) f.reset(); }
    });
  });

  // ---------- Opening hours: a closed day is greyed out ----------
  document.querySelectorAll('[data-hours-row]').forEach(row => {
    const closed = row.querySelector('.hours-closed input[type="checkbox"]');
    const times = row.querySelectorAll('.hours-times input');
    const sync = () => {
      row.classList.toggle('is-closed', closed.checked);
      times.forEach(t => { t.readOnly = closed.checked; t.tabIndex = closed.checked ? -1 : 0; });
    };
    closed.addEventListener('change', sync);
    sync();
  });

  // ---------- DJ photo focus point: click the face; mini previews show the website's card and circle crops ----------
  document.querySelectorAll('[data-focus-picker]').forEach(picker => {
    const frame = picker.querySelector('.dj-focus-frame');
    const img = picker.querySelector('img');
    const dot = picker.querySelector('.dj-focus-dot');
    const input = picker.querySelector('input[name="photo_focus"]');
    const reset = picker.querySelector('[data-focus-reset]');
    const previews = picker.querySelectorAll('.dj-focus-prev');
    const saved = input.value;
    const render = () => {
      const [x, y] = input.value ? input.value.split(' ') : [];
      dot.hidden = !input.value;
      if (reset) reset.hidden = !input.value;
      if (input.value) { dot.style.left = x + '%'; dot.style.top = y + '%'; }
      previews.forEach(p => {
        p.style.backgroundImage = `url('${img.src}')`;
        p.style.backgroundPosition = input.value ? `${x}% ${y}%` : '';
      });
    };
    frame.addEventListener('click', e => {
      const r = img.getBoundingClientRect();
      const x = Math.round(Math.min(100, Math.max(0, (e.clientX - r.left) / r.width * 100)));
      const y = Math.round(Math.min(100, Math.max(0, (e.clientY - r.top) / r.height * 100)));
      input.value = `${x} ${y}`;
      input.dispatchEvent(new Event('change', { bubbles: true }));
      render();
    });
    if (reset) reset.addEventListener('click', () => { input.value = ''; input.dispatchEvent(new Event('change', { bubbles: true })); render(); });
    img.addEventListener('load', render); // new photo chosen → previews follow
    const form = picker.closest('form');
    if (form) form.addEventListener('reset', () => { input.value = saved; setTimeout(render); });
    render();
  });

  // ---------- Photo pickers: show the chosen file name (and preview in DJ edit) ----------
  document.querySelectorAll('.file-drop input[type="file"]').forEach(input => {
    const label = input.parentElement.querySelector('span');
    const original = label ? label.textContent : '';
    const form = input.closest('form');
    const img = form ? form.querySelector('.dj-edit-photo') : null;
    const savedSrc = img ? img.getAttribute('src') : null;
    input.addEventListener('change', () => {
      const file = input.files[0];
      input.parentElement.classList.toggle('has-file', !!file);
      if (label) label.textContent = file ? '✓ ' + file.name : original;
      if (img) img.src = file ? URL.createObjectURL(file) : savedSrc;
    });
    if (form) form.addEventListener('reset', () => {
      input.parentElement.classList.remove('has-file');
      if (label) label.textContent = original;
      if (img) img.src = savedSrc;
    });
  });

  // ---------- Search ----------
  const search = document.getElementById('search');
  const emptyNote = document.querySelector('.empty');
  if (search) {
    search.addEventListener('input', () => {
      const q = search.value.trim().toLowerCase();
      let visible = 0;
      document.querySelectorAll('.group').forEach(section => {
        let shown = 0;
        section.querySelectorAll('.card').forEach(card => {
          const match = !q || card.dataset.search.includes(q);
          card.hidden = !match;
          if (match) shown++;
        });
        section.hidden = shown === 0;
        visible += shown;
      });
      if (emptyNote) emptyNote.hidden = visible > 0;
    });
  }

  // ---------- Upload cards ----------
  const ANCHOR_POSITION = { top: 'center top', center: 'center center', bottom: 'center bottom' };

  document.querySelectorAll('.upload-form').forEach(form => {
    const card = form.closest('.card');
    const media = card.querySelector('.thumb-media');
    const previewBadge = card.querySelector('.badge-preview');
    const stateBadge = card.querySelector('.badge-state');
    const fileInput = form.querySelector('input[type="file"]');
    const fileLabel = form.querySelector('.file span');
    const defaultLabel = fileLabel.textContent;
    const anchor = form.querySelector('select[name="anchor"]');
    const resetBtn = form.querySelector('button[value="reset"]');
    const status = form.querySelector('.status');
    let savedSrc = media.getAttribute('src');
    let previewUrl = null;

    const setStatus = (text, kind) => {
      status.textContent = text;
      status.className = 'status' + (kind ? ' status-' + kind : '');
    };
    const applyAnchor = () => {
      if (anchor) media.style.objectPosition = ANCHOR_POSITION[anchor.value] || 'center';
    };
    const clearPreview = () => {
      if (previewUrl) URL.revokeObjectURL(previewUrl);
      previewUrl = null;
      previewBadge.hidden = true;
      fileLabel.textContent = defaultLabel;
    };

    card.addEventListener('slot-updated', e => {
      savedSrc = e.detail.url;
      if (!previewUrl) media.src = e.detail.url;
      stateBadge.textContent = 'Replaced';
      stateBadge.classList.add('is-replaced');
      if (resetBtn) resetBtn.hidden = false;
      setStatus('✓ Updated together with the linked photo', 'ok');
    });

    fileInput.addEventListener('change', () => {
      const file = fileInput.files[0];
      clearPreview();
      if (!file) { media.src = savedSrc; return; }
      fileLabel.textContent = file.name;
      previewUrl = URL.createObjectURL(file);
      media.src = previewUrl;
      previewBadge.hidden = false;
      setStatus('Preview only — click Upload to save it.', '');
    });
    if (anchor) anchor.addEventListener('change', applyAnchor);
    applyAnchor();

    form.addEventListener('submit', event => {
      event.preventDefault();
      const submitter = event.submitter;
      const action = submitter && submitter.value === 'reset' ? 'reset' : 'upload';

      if (action === 'upload' && !fileInput.files[0]) {
        setStatus('Please choose a file first.', 'error');
        return;
      }
      if (action === 'reset') {
        askConfirm(submitter.dataset.confirm || 'Go back to the original photo?', 'Yes, restore').then(yes => { if (yes) send(action); });
        return;
      }
      send(action);
    });

    function send(action) {
      const data = new FormData(form);
      data.set('action', action);
      if (action === 'reset') data.delete('photo');

      const buttons = form.querySelectorAll('button');
      buttons.forEach(b => { b.disabled = true; });
      setStatus(action === 'reset' ? 'Restoring…' : 'Uploading… 0%');

      const xhr = new XMLHttpRequest();
      xhr.open('POST', './');
      xhr.setRequestHeader('Accept', 'application/json');
      xhr.upload.addEventListener('progress', e => {
        if (action === 'upload' && e.lengthComputable) {
          const pct = Math.round((e.loaded / e.total) * 100);
          setStatus(pct < 100 ? `Uploading… ${pct}%` : 'Resizing & saving…');
        }
      });
      xhr.addEventListener('load', () => {
        buttons.forEach(b => { b.disabled = false; });
        let res = null;
        try { res = JSON.parse(xhr.responseText); } catch (e) { /* not JSON */ }
        if (xhr.status === 413) {
          setStatus('That file is too big for the server.', 'error');
        } else if (res && res.ok) {
          clearPreview();
          form.reset();
          applyAnchor();
          savedSrc = res.url;
          media.src = res.url;
          stateBadge.textContent = res.replaced ? 'Replaced' : 'Original';
          stateBadge.classList.toggle('is-replaced', !!res.replaced);
          if (resetBtn) resetBtn.hidden = !res.replaced;
          setStatus('✓ ' + res.message, 'ok');
          // Linked places updated by the same upload: refresh their cards if they're on this page
          (res.updated || []).forEach(u => {
            const other = document.getElementById('slot-' + u.id);
            if (!other || other === card) return;
            other.dispatchEvent(new CustomEvent('slot-updated', { detail: u }));
          });
        } else if (xhr.status === 401) {
          setStatus('You were logged out. Reload the page and log in again.', 'error');
        } else {
          setStatus((res && res.error) || 'Something went wrong. Please try again.', 'error');
        }
      });
      xhr.addEventListener('error', () => {
        buttons.forEach(b => { b.disabled = false; });
        setStatus('Network error. Please check your connection and try again.', 'error');
      });
      xhr.send(data);
    }
  });

  // ---------- Big forms (Texts, Business Info, Events, VIP): unsaved-changes indicator ----------
  document.querySelectorAll('form[data-unsaved-warning]').forEach(form => {
    const saveStatus = form.querySelector('.save-status');
    const fields = Array.from(form.querySelectorAll('input[name^="texts["], textarea[name^="texts["], input[name^="settings["], select[name^="settings["]'));
    const valueOf = f => (f.type === 'checkbox' ? String(f.checked) : f.value);
    const original = new Map(fields.map(f => [f, valueOf(f)]));
    let submitting = false;
    const dirtyCount = () => fields.filter(f => valueOf(f) !== original.get(f)).length;
    const discard = form.querySelector('[data-discard]');
    const saveBar = form.querySelector('.save-bar');
    const update = () => {
      const n = dirtyCount();
      if (saveStatus) {
        saveStatus.textContent = n ? `${n} unsaved change${n > 1 ? 's' : ''}` : 'No unsaved changes';
        saveStatus.classList.toggle('is-dirty', n > 0);
      }
      if (discard) discard.hidden = n === 0;
      if (saveBar) saveBar.classList.toggle('is-dirty', n > 0);
      fields.forEach(f => {
        const box = f.closest('.text-field, .field, .switch');
        if (box) box.classList.toggle('is-dirty', valueOf(f) !== original.get(f));
      });
    };
    fields.forEach(f => { f.addEventListener('input', update); f.addEventListener('change', update); });
    // "Discard changes" puts every field back; refresh the indicators afterwards
    form.addEventListener('reset', () => setTimeout(() => {
      update();
      form.querySelectorAll('textarea[data-autogrow]').forEach(autogrow);
      form.querySelectorAll('.hours-closed input').forEach(c => c.dispatchEvent(new Event('change')));
    }, 0));
    form.addEventListener('submit', () => { submitting = true; });
    window.addEventListener('beforeunload', e => {
      if (!submitting && dirtyCount()) { e.preventDefault(); e.returnValue = ''; }
    });
    // Undo buttons submit a different form; don't warn for those either
    document.querySelectorAll('[form="reset-text-form"]').forEach(b => b.addEventListener('click', () => { submitting = true; }));
  });

  // ---------- Lists: move up / down buttons set the direction before submitting ----------
  document.querySelectorAll('button[data-dir]').forEach(btn => {
    btn.addEventListener('click', () => {
      const dir = btn.form && btn.form.querySelector('input[name="dir"]');
      if (dir) dir.value = btn.dataset.dir;
    });
  });

  // ---------- Lists: open the item named in the URL hash (after saving) ----------
  if (location.hash.startsWith('#item-')) {
    const item = document.querySelector(location.hash);
    if (item && item.tagName === 'DETAILS') item.open = true;
  }

  // Hover / tap to play video thumbnails
  document.querySelectorAll('video.thumb-media').forEach(v => {
    v.addEventListener('mouseenter', () => v.play().catch(() => {}));
    v.addEventListener('mouseleave', () => v.pause());
  });
})();
