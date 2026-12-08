(function () {
  'use strict';

  const CFG = window.SETTINGS || {};
  const $ = (sel, root) => (root || document).querySelector(sel);
  const $$ = (sel, root) => [...(root || document).querySelectorAll(sel)];
  const csrf = $('meta[name="csrf-token"]')?.content || '';

  // ───────────────────────── Sections (tabs) ─────────────────────────
  const tabs = $$('.settings-tab');
  const panels = $$('.settings-panel');
  const SECTION_IDS = tabs.map(t => t.dataset.tab);
  const LEGACY_HASH = { 'receipt-settings': 'receipt', 'menu-settings': 'menu' };

  function activate(id, focusTab) {
    if (!SECTION_IDS.includes(id)) id = 'store';
    tabs.forEach(t => {
      const on = t.dataset.tab === id;
      t.setAttribute('aria-selected', on ? 'true' : 'false');
      t.tabIndex = on ? 0 : -1;
      if (on && focusTab) t.focus();
    });
    panels.forEach(p => { p.hidden = p.id !== 'section-' + id; });
    try { history.replaceState(null, '', '#' + id); } catch (e) {}
  }
  tabs.forEach((t, i) => {
    t.addEventListener('click', () => activate(t.dataset.tab));
    t.addEventListener('keydown', e => {
      let n = null;
      if (e.key === 'ArrowDown' || e.key === 'ArrowRight') n = (i + 1) % tabs.length;
      else if (e.key === 'ArrowUp' || e.key === 'ArrowLeft') n = (i - 1 + tabs.length) % tabs.length;
      else if (e.key === 'Home') n = 0;
      else if (e.key === 'End') n = tabs.length - 1;
      if (n === null) return;
      e.preventDefault();
      activate(tabs[n].dataset.tab, true);
    });
  });
  const hash = location.hash.replace('#', '');
  activate(CFG.initialSection || LEGACY_HASH[hash] || hash || 'store');

  // ───────────────────────── Toasts ─────────────────────────
  const toastRegion = $('#toast-region');
  function toast(message, opts) {
    opts = opts || {};
    const el = document.createElement('div');
    el.className = 'toast' + (opts.error ? ' toast--error' : '');
    const text = document.createElement('span');
    text.textContent = message;
    el.appendChild(text);
    if (opts.undo) {
      const b = document.createElement('button');
      b.type = 'button';
      b.textContent = 'Undo';
      b.addEventListener('click', () => { el.remove(); opts.undo(); });
      el.appendChild(b);
    }
    toastRegion.appendChild(el);
    setTimeout(() => el.remove(), opts.timeout || 6000);
  }

  // ───────────────────────── Confirmation dialog ─────────────────────────
  const confirmModal = $('#confirm-modal');
  const confirmDialog = $('#confirm-dialog');
  const confirmTitle = $('#confirm-title');
  const confirmMessage = $('#confirm-message');
  const confirmSummary = $('#confirm-summary');
  const confirmIcon = $('#confirm-icon');
  const confirmCancel = $('#confirm-cancel');
  const confirmProceed = $('#confirm-proceed');
  let pendingAction = null;
  let confirmReturnFocus = null;

  function askConfirm(options, action) {
    confirmReturnFocus = document.activeElement;
    pendingAction = action;
    confirmTitle.textContent = options.title || 'Confirm changes';
    confirmMessage.textContent = options.message || 'Please confirm before continuing.';
    confirmSummary.textContent = options.summary || '';
    confirmProceed.textContent = options.confirmText || 'Confirm';
    confirmIcon.textContent = options.danger ? '!' : '✓';
    confirmDialog.classList.toggle('is-danger', !!options.danger);
    confirmModal.classList.add('open');
    confirmModal.setAttribute('aria-hidden', 'false');
    document.body.classList.add('confirm-open');
    requestAnimationFrame(() => confirmCancel.focus());
  }
  function closeConfirm() {
    pendingAction = null;
    confirmModal.classList.remove('open');
    confirmModal.setAttribute('aria-hidden', 'true');
    document.body.classList.remove('confirm-open');
    if (confirmReturnFocus && confirmReturnFocus.focus) confirmReturnFocus.focus();
  }
  confirmCancel.addEventListener('click', closeConfirm);
  confirmProceed.addEventListener('click', () => {
    const action = pendingAction;
    pendingAction = null;
    confirmModal.classList.remove('open');
    confirmModal.setAttribute('aria-hidden', 'true');
    document.body.classList.remove('confirm-open');
    if (action) action();
  });
  confirmModal.addEventListener('click', e => { if (e.target === confirmModal) closeConfirm(); });

  function trapFocus(e, root) {
    if (e.key !== 'Tab') return;
    const f = $$('a[href],button:not([disabled]),input:not([disabled]):not([type="hidden"]),select,textarea,summary', root)
      .filter(el => el.offsetParent !== null || el === document.activeElement);
    if (!f.length) return;
    const first = f[0], last = f[f.length - 1];
    if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
    else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
  }

  // ───────────────────────── Unsaved changes ─────────────────────────
  const dirtyForms = $$('.dirty-form');
  let submitting = false;

  function snapshot(form) {
    const rows = [];
    new FormData(form).forEach((v, k) => { if (k !== '_token' && k !== '_section') rows.push([k, typeof v === 'string' ? v : '']); });
    return JSON.stringify(rows);
  }
  function isDirty(form) { return form.dataset.initial !== snapshot(form); }
  function changedLabels(form) {
    const names = [];
    $$('input[name]', form).forEach(inp => {
      if (inp.name.charAt(0) === '_') return;
      const initial = inp.dataset.initialValue;
      const now = inp.type === 'checkbox' ? (inp.checked ? '1' : '0') : inp.value;
      if (initial !== undefined && initial !== now) {
        const label = inp.closest('label');
        const text = (label && label.querySelector('.switch-text strong, :scope > span')?.textContent || inp.name).replace(/required|Not printed yet/g, '').trim();
        names.push(text);
      }
    });
    return names;
  }
  function refreshDirty(form) {
    const dirty = isDirty(form);
    const bar = $('[data-savebar]', form);
    if (bar) bar.hidden = !dirty;
    const dot = $('#tab-' + form.dataset.section + ' .settings-tab__dot');
    if (dot) dot.hidden = !dirty;
  }
  dirtyForms.forEach(form => {
    $$('input[name]', form).forEach(inp => {
      inp.dataset.initialValue = inp.type === 'checkbox' ? (inp.checked ? '1' : '0') : inp.value;
    });
    // After a failed save the page shows the unsaved values again, so keep it marked as changed.
    form.dataset.initial = form.hasAttribute('data-forced-dirty') ? '__unsaved__' : snapshot(form);
    refreshDirty(form);
    form.addEventListener('input', () => { refreshDirty(form); renderReceipt(); });
    form.addEventListener('change', () => { refreshDirty(form); renderReceipt(); });
    $('[data-discard]', form)?.addEventListener('click', () => {
      if (form.hasAttribute('data-forced-dirty')) { submitting = true; location.reload(); return; }
      form.reset();
      $$('.is-invalid', form).forEach(el => el.classList.remove('is-invalid'));
      refreshDirty(form);
      updateCounters();
      renderReceipt();
    });
    form.addEventListener('submit', e => {
      e.preventDefault();
      if (!form.reportValidity()) return;
      const changed = changedLabels(form);
      const texts = {
        store:   ['Save store profile?', 'The updated store details will be used for this branch from now on.', 'Store profile'],
        receipt: ['Save receipt settings?', 'The updated receipt options will be used for future receipts at this branch.', 'Receipt settings'],
        hours:   ['Save store hours?', 'Past days keep the hours and day start they were recorded under. A changed opening time only applies from the date you picked.', 'Store hours'],
        printer: ['Save printer settings?', 'Cashiers in this branch will print with the new paper width, copies and auto-print setting.', 'Printer settings']
      };
      const t = texts[form.dataset.section] || texts.receipt;
      askConfirm({
        title: t[0],
        message: t[1],
        summary: changed.length ? 'Changed: ' + changed.join(', ') : t[2],
        confirmText: 'Save changes'
      }, () => { submitting = true; form.submit(); });
    });
  });
  window.addEventListener('beforeunload', e => {
    if (submitting) return;
    if (dirtyForms.some(isDirty)) { e.preventDefault(); e.returnValue = ''; }
  });

  // Character counters
  function updateCounters() {
    $$('[data-counter-for]').forEach(c => {
      const input = document.getElementById(c.dataset.counterFor);
      if (!input) return;
      const max = Number(c.dataset.max) || 255;
      c.textContent = input.value.length + ' / ' + max;
      c.classList.toggle('is-near', input.value.length >= max * 0.9);
    });
  }
  $$('[data-counter-for]').forEach(c => document.getElementById(c.dataset.counterFor)?.addEventListener('input', updateCounters));
  updateCounters();

  // ───────────────────────── Logo ─────────────────────────
  const logoInput = $('#logo-input');
  const logoImg = $('#logo-current');
  const logoOriginal = logoImg ? logoImg.getAttribute('src') : '';
  let logoObjectUrl = null;
  logoInput?.addEventListener('change', () => {
    const f = logoInput.files && logoInput.files[0];
    $('#logo-file-name').textContent = f ? f.name : 'No file chosen';
    if (logoObjectUrl) { URL.revokeObjectURL(logoObjectUrl); logoObjectUrl = null; }
    if (f) { logoObjectUrl = URL.createObjectURL(f); logoImg.src = logoObjectUrl; }
    else logoImg.src = logoOriginal;
    renderReceipt();
  });
  $('#logo-form')?.addEventListener('submit', function (e) {
    e.preventDefault();
    if (!this.reportValidity()) return;
    const file = logoInput.files && logoInput.files[0];
    if (file && file.size > 2 * 1024 * 1024) { toast('That image is larger than 2 MB. Please choose a smaller one.', { error: true }); return; }
    const storeDirty = dirtyForms.some(f => f.id === 'store-form' && isDirty(f));
    askConfirm({
      title: 'Change store logo?',
      message: 'The selected image replaces the current logo.' + (storeDirty ? ' Unsaved edits to the store details on this page will be lost, so save them first.' : ''),
      summary: file ? file.name : 'New store logo',
      confirmText: 'Upload logo'
    }, () => { submitting = true; this.submit(); });
  });
  $('#logo-reset-form')?.addEventListener('submit', function (e) {
    e.preventDefault();
    const storeDirty = dirtyForms.some(f => f.id === 'store-form' && isDirty(f));
    askConfirm({
      title: 'Use the default logo?',
      message: 'The uploaded logo is removed and the default Twist & Roll logo is used.' + (storeDirty ? ' Unsaved edits to the store details on this page will be lost, so save them first.' : ''),
      summary: 'Default logo',
      confirmText: 'Use default'
    }, () => { submitting = true; this.submit(); });
  });

  // ───────────────────────── Receipt preview ─────────────────────────
  // Printer paper width in characters: 58 mm = 32, 80 mm = 48 (escpos_bluetooth.js PAPER_WIDTH).
  // Follows the Paper width choice on the Printer tab, including unsaved changes.
  let W = CFG.paperWidth === 80 ? 48 : 32;
  const preview = $('#receipt-preview');
  const previewPaper = $('#preview-paper');

  function wrap(text, width) {
    const out = [];
    String(text || '').split('\n').forEach(par => {
      let line = '';
      par.split(/\s+/).filter(Boolean).forEach(word => {
        while (word.length > width) { if (line) { out.push(line); line = ''; } out.push(word.slice(0, width)); word = word.slice(width); }
        if (!line) line = word;
        else if ((line + ' ' + word).length <= width) line += ' ' + word;
        else { out.push(line); line = word; }
      });
      if (line) out.push(line);
    });
    return out;
  }
  const padLine = (l, r) => { const pad = W - l.length - r.length; return pad <= 0 ? (l + ' ' + r).slice(0, W) : l + ' '.repeat(pad) + r; };
  const padCols = (cols, widths) => cols.map((c, i) => {
    let t = String(c).slice(0, widths[i]);
    if (i === 0) return t.padEnd(widths[i]);
    if (i === cols.length - 1) return t.padStart(widths[i]);
    const pad = widths[i] - t.length, left = Math.floor(pad / 2);
    return ' '.repeat(left) + t + ' '.repeat(pad - left);
  }).join('');
  const val = name => (document.querySelector('[name="' + name + '"]') || {}).value || '';
  const on = name => !!(document.querySelector('[name="' + name + '"]') || {}).checked;
  const peso = n => Number(n).toLocaleString('en-US');

  function renderReceipt() {
    if (!preview) return;
    const paperInput = document.querySelector('input[name="paper_width"]:checked');
    if (paperInput) {
      W = Number(paperInput.value) === 80 ? 48 : 32;
      if (previewPaper) previewPaper.textContent = (W === 48 ? '80 mm · 48' : '58 mm · 32') + ' characters wide';
    }
    const NAME_W = W - 16;
    const lines = [];
    const add = (t, cls) => lines.push({ t, cls: cls || '' });
    const center = (text, bold) => wrap(text, W).forEach(l => add(l.length < W ? ' '.repeat(Math.floor((W - l.length) / 2)) + l : l, bold ? 'rp-b' : ''));

    const name = (val('store_name').trim() || 'Twist & Roll').toUpperCase();
    center(name);
    if (val('store_address').trim()) center(val('store_address').trim());
    if (val('receipt_header').trim()) center(val('receipt_header').trim(), true);
    add('='.repeat(W));

    if (on('show_cashier')) add(padLine('Cashier:', 'Sample Cashier'));
    if (on('show_order_type')) add(padLine('Order Type:', 'Dine In'));
    if (on('show_payment_type')) add(padLine('Payment Type:', 'Cash'));
    const now = new Date();
    add(padLine('Date:', now.toLocaleDateString('en-PH', { month: '2-digit', day: '2-digit', year: 'numeric' }) + '  ' + now.toLocaleTimeString('en-PH', { hour: '2-digit', minute: '2-digit', hour12: false })));
    if (on('show_beeper')) add(padLine('Beeper #:', '7'), 'rp-b');
    add('-'.repeat(W));
    add(padCols(['Item', 'Qty', 'Price'], [NAME_W, 6, 10]), 'rp-b');
    add('-'.repeat(W));

    const sample = (CFG.sampleItems && CFG.sampleItems.length ? CFG.sampleItems : [{ name: 'California Maki', price: 139 }, { name: 'Mango Craze', price: 149 }])
      .slice(0, 2).map((it, i) => ({ name: it.name, price: it.price, qty: i === 1 ? 2 : 1 }));
    let subtotal = 0;
    sample.forEach(it => {
      const total = it.price * it.qty; subtotal += total;
      if (it.name.length > NAME_W) { add(it.name.slice(0, W)); add(padCols(['', it.qty, peso(total)], [NAME_W, 6, 10])); }
      else add(padCols([it.name, it.qty, peso(total)], [NAME_W, 6, 10]));
    });
    const discount = 10;
    add('-'.repeat(W));
    add(padLine('Subtotal', peso(subtotal)));
    if (on('show_discount')) add(padLine('Discount', '-' + peso(discount)));
    const grand = subtotal - discount;
    add(padLine('TOTAL', String(grand)), 'rp-b');
    const paid = Math.ceil(grand / 100) * 100;
    add(padLine('Cash Paid:', 'Php ' + peso(paid)));
    add(padLine('Change:', 'Php ' + (paid - grand).toFixed(2)));
    add('-'.repeat(W));
    center('THANK YOU !!!', true);
    if (val('receipt_footer').trim()) center(val('receipt_footer').trim());

    preview.textContent = '';
    if (logoImg) {
      const img = document.createElement('img');
      img.className = 'rp-logo';
      img.alt = '';
      img.src = logoImg.getAttribute('src');
      preview.appendChild(img);
    }
    lines.forEach(l => {
      const d = document.createElement('div');
      d.className = 'rp-line' + (l.cls ? ' ' + l.cls : '');
      d.textContent = l.t;
      preview.appendChild(d);
    });
  }
  renderReceipt();

  // ───────────────────────── Store hours ─────────────────────────
  const hoursForm = $('#hours-form');
  function syncHoursRow(row) {
    const closed = $('[data-hours-closed]', row).checked;
    const open = $('[data-hours-open]', row);
    const close = $('[data-hours-close]', row);
    const note = $('[data-hours-note]', row);
    open.disabled = close.disabled = closed;
    row.classList.toggle('is-closed', closed);
    if (closed) { note.textContent = 'Closed all day'; return; }
    if (!open.value || !close.value) { note.textContent = ''; return; }
    note.textContent = close.value === open.value ? 'Same time: not valid'
      : (close.value < open.value ? 'Closes the next day' : '');
  }
  if (hoursForm) {
    const rows = $$('.hours-row', hoursForm);
    rows.forEach(row => {
      syncHoursRow(row);
      row.addEventListener('input', () => syncHoursRow(row));
      row.addEventListener('change', () => syncHoursRow(row));
    });
    hoursForm.addEventListener('reset', () => setTimeout(() => rows.forEach(syncHoursRow), 0));
    $('#hours-copy-mon')?.addEventListener('click', () => {
      const mon = rows.find(r => r.dataset.day === 'mon');
      if (!mon) return;
      const open = $('[data-hours-open]', mon).value, close = $('[data-hours-close]', mon).value;
      rows.forEach(r => {
        if (r === mon || $('[data-hours-closed]', r).checked) return;
        $('[data-hours-open]', r).value = open;
        $('[data-hours-close]', r).value = close;
        syncHoursRow(r);
      });
      hoursForm.dispatchEvent(new Event('change', { bubbles: true }));
    });
  }

  // ───────────────────────── Menu: filters ─────────────────────────
  const cards = $$('.menu-card');
  const search = $('#menu-search');
  const catFilter = $('#menu-category-filter');
  const availBtns = $$('.segmented__btn');
  const emptyBox = $('#menu-empty');
  const resultCount = $('#menu-result-count');
  let availFilter = 'all';

  function applyFilters() {
    if (!cards.length) return;
    const q = (search ? search.value : '').trim().toLowerCase();
    const cat = catFilter ? catFilter.value : '';
    let shown = 0;
    cards.forEach(c => {
      const ok = (!q || c.dataset.name.includes(q)) &&
                 (!cat || c.dataset.category === cat) &&
                 (availFilter === 'all' || c.dataset.active === availFilter);
      c.hidden = !ok;
      if (ok) shown++;
    });
    if (emptyBox) emptyBox.hidden = shown > 0;
    if (resultCount) resultCount.textContent = shown === cards.length ? '' : 'Showing ' + shown + ' of ' + cards.length + ' items';
  }
  search?.addEventListener('input', applyFilters);
  catFilter?.addEventListener('change', applyFilters);
  availBtns.forEach(b => b.addEventListener('click', () => {
    availFilter = b.dataset.avail;
    availBtns.forEach(x => { const a = x === b; x.classList.toggle('is-active', a); x.setAttribute('aria-pressed', a ? 'true' : 'false'); });
    applyFilters();
  }));
  $('#menu-clear-filters')?.addEventListener('click', () => {
    if (search) search.value = '';
    if (catFilter) catFilter.value = '';
    availBtns[0]?.click();
  });

  // ───────────────────────── Menu: quick availability toggle ─────────────────────────
  function recount() {
    const avail = cards.filter(c => c.dataset.active === '1').length;
    const a = $('#menu-avail-count'), h = $('#menu-hidden-count');
    if (a) a.textContent = avail;
    if (h) h.textContent = cards.length - avail;
  }
  function paintCard(card, active) {
    card.classList.toggle('is-hidden', !active);
    card.dataset.active = active ? '1' : '0';
    const badge = $('.hidden-badge', card); if (badge) badge.hidden = active;
    const label = $('.switch-inline__label', card); if (label) label.textContent = active ? 'Available' : 'Hidden';
    const edit = $('.edit-menu-btn', card);
    if (edit) { try { const d = JSON.parse(edit.dataset.item); d.is_active = active ? 1 : 0; edit.dataset.item = JSON.stringify(d); } catch (e) {} }
    recount();
    applyFilters();
  }
  async function setAvailability(input, desired, silent) {
    const card = input.closest('.menu-card');
    const name = input.dataset.name || 'Item';
    input.checked = desired;
    input.setAttribute('aria-busy', 'true');
    paintCard(card, desired);
    try {
      const res = await fetch(input.dataset.url, {
        method: 'PATCH',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' },
        body: JSON.stringify({ is_active: desired ? 1 : 0 })
      });
      const data = await res.json().catch(() => ({}));
      if (!res.ok || !data.success) throw new Error('failed');
      if (!silent) toast(name + (desired ? ' is now available in this branch.' : ' is now hidden in this branch.'), { undo: () => setAvailability(input, !desired, true) });
    } catch (err) {
      input.checked = !desired;
      paintCard(card, !desired);
      toast('Could not update ' + name + '. Check your connection and try again.', { error: true });
    } finally {
      input.removeAttribute('aria-busy');
    }
  }
  $$('.menu-toggle').forEach(inp => inp.addEventListener('change', () => setAvailability(inp, inp.checked, false)));

  // ───────────────────────── Menu: edit this branch's prices ─────────────────────────
  const modal = $('#menu-modal');
  const form = $('#menu-form');
  const methodSlot = $('#method-slot');
  const menuIdInput = $('#menu-id');
  const promoDetails = $('#menu-promo-details');
  const activeRow = $('#menu-active-row');
  let originalActive = true;
  let modalReturnFocus = null;
  let regularFallback = null; // the price used for the "not higher than" check when the price box is blank

  const fields = { price: $('#menu-price'), discounted_price: $('#menu-discount'), discounted_price_20: $('#menu-d20'), discounted_price_10: $('#menu-d10') };

  function setError(key, message) {
    const slot = $('[data-error-for="' + key + '"]', form);
    const input = fields[key] || null;
    if (slot) { slot.textContent = message || ''; slot.hidden = !message; }
    if (input) { input.classList.toggle('is-invalid', !!message); if (message) input.setAttribute('aria-invalid', 'true'); else input.removeAttribute('aria-invalid'); }
  }
  function clearErrors() { Object.keys(fields).forEach(k => setError(k, '')); }
  Object.keys(fields).forEach(k => fields[k].addEventListener('input', () => setError(k, '')));

  function openModal() {
    modalReturnFocus = document.activeElement;
    modal.classList.add('open');
    modal.setAttribute('aria-hidden', 'false');
    document.body.classList.add('modal-open');
    requestAnimationFrame(() => fields.price.focus());
  }
  function closeModal() {
    modal.classList.remove('open');
    modal.setAttribute('aria-hidden', 'true');
    document.body.classList.remove('modal-open');
    if (modalReturnFocus && modalReturnFocus.focus) modalReturnFocus.focus();
  }
  const pesoFmt = v => (v === null || v === undefined || v === '') ? '' : '\u20B1' + Number(v).toLocaleString('en-PH', { maximumFractionDigits: 2 });

  function openEdit(item) {
    form.reset(); clearErrors();
    form.action = CFG.menuUrl + '/' + item.id;
    methodSlot.innerHTML = '<input type="hidden" name="_method" value="PUT">';
    menuIdInput.value = item.id;
    $('#menu-item-label').textContent = item.name + (item.category ? ' \u00B7 ' + item.category : '');
    fields.price.value = item.price != null ? item.price : '';
    fields.discounted_price.value = item.discounted_price != null ? item.discounted_price : '';
    fields.discounted_price_20.value = item.discounted_price_20 != null ? item.discounted_price_20 : '';
    fields.discounted_price_10.value = item.discounted_price_10 != null ? item.discounted_price_10 : '';
    fields.price.placeholder = pesoFmt(item.master_price) ? 'Business price ' + pesoFmt(item.master_price) : '';
    fields.discounted_price.placeholder = item.master_discounted_price != null ? 'Business ' + pesoFmt(item.master_discounted_price) : 'None';
    fields.discounted_price_20.placeholder = item.master_d20 != null ? 'Business ' + pesoFmt(item.master_d20) : '';
    fields.discounted_price_10.placeholder = item.master_d10 != null ? 'Business ' + pesoFmt(item.master_d10) : '';
    regularFallback = item.master_price != null ? Number(item.master_price) : null;
    $('#menu-price-note').textContent = 'If you set a regular price for this branch, the discounted prices are used only when you fill them in here; the business discounted prices no longer apply.';
    promoDetails.open = item.discounted_price_20 != null || item.discounted_price_10 != null;
    originalActive = Number(item.is_active) !== 0;
    $('#menu-active').checked = originalActive;
    // The owner hid this item everywhere: the branch cannot switch it back on.
    const locked = Number(item.master_hidden) === 1;
    activeRow.hidden = locked;
    openModal();
  }
  $$('.edit-menu-btn').forEach(b => b.addEventListener('click', () => openEdit(JSON.parse(b.dataset.item))));
  $('#menu-modal-close').addEventListener('click', closeModal);
  $('#menu-cancel').addEventListener('click', closeModal);
  modal.addEventListener('click', e => { if (e.target === modal) closeModal(); });

  function validateMenu() {
    clearErrors();
    let first = null;
    const fail = (key, msg) => { setError(key, msg); if (!first) first = fields[key]; };
    const n = k => fields[k].value === '' ? null : Number(fields[k].value);
    const price = n('price');
    if (price !== null && (isNaN(price) || price < 0)) fail('price', 'Enter a regular price of 0 or more, or leave it blank.');
    const regular = price !== null ? price : regularFallback;
    [['discounted_price', 'The discounted price'], ['discounted_price_20', 'The 20% price'], ['discounted_price_10', 'The 10% price']].forEach(([k, label]) => {
      const v = n(k);
      if (v === null) return;
      if (isNaN(v) || v < 0) fail(k, label + ' must be 0 or more.');
      else if (regular !== null && v > regular) { fail(k, label + ' cannot be higher than the regular price.'); if (k !== 'discounted_price') promoDetails.open = true; }
    });
    if (first) first.focus();
    return !first;
  }
  form.addEventListener('submit', e => {
    e.preventDefault();
    if (!validateMenu()) return;
    const name = ($('#menu-item-label').textContent || '').split(' \u00B7 ')[0] || 'this menu item';
    const isActive = $('#menu-active').checked;
    let message = 'These prices apply to this branch only.';
    if (!activeRow.hidden && isActive !== originalActive) message += isActive ? ' The item will also become available on the cashier menu.' : ' The item will also be hidden from the cashier menu.';
    askConfirm({ title: 'Save for this branch?', message, summary: name, confirmText: 'Save changes' }, () => { submitting = true; form.submit(); });
  });

  // Re-open the modal after a server-side validation error so nothing typed is lost.
  if (CFG.reopenMenu) {
    const r = CFG.reopenMenu;
    const btn = r.id ? document.querySelector('.menu-card[data-id="' + r.id + '"] .edit-menu-btn') : null;
    if (btn) {
      openEdit(JSON.parse(btn.dataset.item));
      const v = r.values || {};
      Object.keys(fields).forEach(k => { if (v[k] !== undefined && v[k] !== null) fields[k].value = v[k]; });
      $('#menu-active').checked = !!v.is_active;
      if (v.discounted_price_20 || v.discounted_price_10) promoDetails.open = true;
      Object.keys(r.errors || {}).forEach(k => { if (r.errors[k]) setError(k, r.errors[k]); });
    }
  }

  // ───────────────────────── Keyboard ─────────────────────────
  document.addEventListener('keydown', e => {
    if (e.key === 'Escape') {
      if (confirmModal.classList.contains('open')) closeConfirm();
      else if (modal.classList.contains('open')) closeModal();
      return;
    }
    if (confirmModal.classList.contains('open')) trapFocus(e, confirmDialog);
    else if (modal.classList.contains('open')) trapFocus(e, modal);
  });

  // ───────────────────────── Navbar clock + profile menu ─────────────────────────
  function clock() {
    const n = new Date(),
      d = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'],
      m = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
    let h = n.getHours(); const ap = h >= 12 ? 'PM' : 'AM'; h = h % 12 || 12;
    const day = document.getElementById('current-day'), date = document.getElementById('current-date');
    if (day) day.textContent = d[n.getDay()];
    if (date) date.textContent = m[n.getMonth()] + ' ' + n.getDate() + ', ' + n.getFullYear() + ' at ' + h + ':' + String(n.getMinutes()).padStart(2, '0') + ' ' + ap;
  }
  clock(); setInterval(clock, 1000);
  const pb = document.getElementById('profile-btn'), pd = document.getElementById('profile-dropdown');
  pb?.addEventListener('click', e => { e.stopPropagation(); pd?.classList.toggle('open'); });
  document.addEventListener('click', () => pd?.classList.remove('open'));
  document.getElementById('logout-btn')?.addEventListener('click', e => { location.href = e.currentTarget.dataset.logoutUrl; });

  applyFilters();
})();
