/**
 * RepairDesk front-end behaviour (vanilla JavaScript, no framework).
 *
 * Everything here is progressive enhancement: the forms still work (and are
 * still validated on the server) if JavaScript is disabled.
 *
 *  1. Sidebar (mobile) and dropdown menus
 *  2. Toast notifications auto-hide
 *  3. Confirmation dialogs  (<form data-confirm="Are you sure?">)
 *  4. Modals                (data-modal-open="id")
 *  5. Prevent double submission of forms
 *  6. Responsive tables (labels for stacked mobile view)
 *  7. Line-item editors (quotations, purchases) with live totals
 *  8. Dependent selects: customer -> devices; device category -> IMEI field
 *  9. Payment method -> reference field
 * 10. Client-side validation helpers
 */
(function () {
  'use strict';

  const $ = (sel, ctx = document) => ctx.querySelector(sel);
  const $$ = (sel, ctx = document) => Array.from(ctx.querySelectorAll(sel));

  // 1. Sidebar & dropdowns ---------------------------------------------------
  const sidebar = $('#sidebar');
  const backdrop = $('#sidebarBackdrop');
  const toggleSidebar = (open) => {
    if (!sidebar) return;
    sidebar.classList.toggle('open', open);
    backdrop && backdrop.classList.toggle('open', open);
  };
  $$('[data-toggle-sidebar]').forEach((b) => b.addEventListener('click', () => toggleSidebar(!sidebar.classList.contains('open'))));
  backdrop && backdrop.addEventListener('click', () => toggleSidebar(false));

  $$('[data-dropdown]').forEach((btn) => {
    const menu = document.getElementById(btn.dataset.dropdown);
    btn.addEventListener('click', (e) => {
      e.stopPropagation();
      $$('.dropdown.open').forEach((d) => d !== menu && d.classList.remove('open'));
      menu.classList.toggle('open');
    });
  });
  document.addEventListener('click', () => $$('.dropdown.open').forEach((d) => d.classList.remove('open')));

  // 2. Toasts ----------------------------------------------------------------
  $$('.toast').forEach((t) => {
    const close = () => { t.style.opacity = '0'; setTimeout(() => t.remove(), 250); };
    $('button', t) && $('button', t).addEventListener('click', close);
    if (t.classList.contains('toast-success')) setTimeout(close, 5000);
  });

  // 3. Confirmation dialogs ----------------------------------------------------
  const confirmModal = $('#confirmModal');
  let pendingForm = null;
  document.addEventListener('submit', (e) => {
    const form = e.target;
    if (!form.matches('[data-confirm]') || form.dataset.confirmed === '1') return;
    e.preventDefault();
    if (!confirmModal) { if (window.confirm(form.dataset.confirm)) { form.dataset.confirmed = '1'; form.requestSubmit(); } return; }
    pendingForm = form;
    $('#confirmMessage').textContent = form.dataset.confirm;
    const ok = $('#confirmOk');
    ok.className = 'btn ' + (form.dataset.confirmStyle || 'btn-danger');
    ok.textContent = form.dataset.confirmButton || 'Yes, continue';
    confirmModal.classList.add('open');
    ok.focus();
  }, true);
  if (confirmModal) {
    $('#confirmOk').addEventListener('click', () => {
      confirmModal.classList.remove('open');
      if (pendingForm) { pendingForm.dataset.confirmed = '1'; pendingForm.requestSubmit(); }
    });
    $$('[data-confirm-cancel]').forEach((b) => b.addEventListener('click', () => { confirmModal.classList.remove('open'); pendingForm = null; }));
  }

  // 4. Modals ----------------------------------------------------------------
  $$('[data-modal-open]').forEach((btn) => btn.addEventListener('click', () => {
    const m = document.getElementById(btn.dataset.modalOpen);
    if (!m) return;
    m.classList.add('open');
    const first = $('input:not([type=hidden]), select, textarea', m);
    first && first.focus();
  }));
  $$('[data-modal-close]').forEach((btn) => btn.addEventListener('click', () => btn.closest('.modal').classList.remove('open')));
  $$('.modal').forEach((m) => m.addEventListener('click', (e) => { if (e.target === m) m.classList.remove('open'); }));
  document.addEventListener('keydown', (e) => { if (e.key === 'Escape') $$('.modal.open').forEach((m) => m.classList.remove('open')); });

  // 5. Prevent double submit (e.g. recording the same payment twice) ----------
  document.addEventListener('submit', (e) => {
    const form = e.target;
    if (e.defaultPrevented || form.method.toLowerCase() !== 'post') return;
    const noDisable = form.querySelector('[data-no-disable]');
    if (noDisable) return; // file downloads: the page does not change, so keep the button usable
    // Deferred so the clicked button's name/value is still included in the submitted data.
    setTimeout(() => $$('button[type=submit], button:not([type])', form).forEach((b) => {
      b.disabled = true;
      b.dataset.originalText = b.innerHTML;
      b.innerHTML = 'Please wait…';
    }), 0);
  });
  window.addEventListener('pageshow', () => $$('button[data-original-text]').forEach((b) => { b.disabled = false; b.innerHTML = b.dataset.originalText; }));

  // 6. Responsive tables -----------------------------------------------------------
  $$('table.table-responsive').forEach((table) => {
    const heads = $$('thead th', table).map((th) => th.textContent.trim());
    $$('tbody tr', table).forEach((tr) => $$('td', tr).forEach((td, i) => { if (!td.dataset.label && heads[i]) td.dataset.label = heads[i]; }));
  });

  // Auto-submit filter selects
  $$('[data-autosubmit]').forEach((el) => el.addEventListener('change', () => el.form.submit()));
  $$('[data-print]').forEach((b) => b.addEventListener('click', () => window.print()));

  // 7. Line-item editor --------------------------------------------------------------
  const money = (n) => (Math.round(n * 100) / 100).toLocaleString('en-KE', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  $$('[data-lines]').forEach((editor) => {
    const body = $('tbody', editor);
    const template = $('template', editor);
    let index = $$('tr', body).length;

    const recalc = () => {
      let total = 0;
      $$('tr', body).forEach((tr) => {
        const qty = parseFloat($('[data-qty]', tr)?.value) || 0;
        const price = parseFloat($('[data-price]', tr)?.value) || 0;
        const line = qty * price;
        total += line;
        const cell = $('[data-line-total]', tr);
        if (cell) cell.textContent = money(line);
      });
      const out = $('[data-grand-total]', editor);
      if (out) out.textContent = money(total);
    };
    const wire = (tr) => {
      const type = $('[data-type]', tr);
      const part = $('[data-part]', tr);
      const syncType = () => {
        if (!type || !part) return;
        const isPart = type.value === 'part';
        part.closest('.part-cell').classList.toggle('hidden', !isPart);
        part.required = isPart;
      };
      type && type.addEventListener('change', syncType);
      part && part.addEventListener('change', () => {
        const opt = part.selectedOptions[0];
        if (!opt || !opt.value) return;
        const desc = $('[data-desc]', tr);
        const price = $('[data-price]', tr);
        if (desc && !desc.value) desc.value = opt.dataset.name || '';
        if (price && opt.dataset.price) price.value = opt.dataset.price;
        recalc();
      });
      $('[data-remove]', tr)?.addEventListener('click', () => {
        if ($$('tr', body).length > 1) { tr.remove(); recalc(); }
      });
      syncType();
    };
    $$('tr', body).forEach(wire);
    $('[data-add-line]', editor)?.addEventListener('click', () => {
      const html = template.innerHTML.replace(/__i__/g, String(index++));
      body.insertAdjacentHTML('beforeend', html);
      wire(body.lastElementChild);
    });
    editor.addEventListener('input', recalc);
    recalc();
  });

  // 8. Customer -> devices (Create repair job page) ----------------------------------
  const customerSelect = $('[data-customer-select]');
  const deviceSelect = $('[data-device-select]');
  if (customerSelect && deviceSelect) {
    const load = async () => {
      const id = customerSelect.value;
      const keep = deviceSelect.dataset.selected;
      deviceSelect.innerHTML = '<option value="">' + (id ? 'Loading…' : 'Select a customer first') + '</option>';
      const link = $('[data-add-device-link]');
      if (link) link.href = link.dataset.base + (id ? '?customer_id=' + encodeURIComponent(id) : '');
      if (!id) return;
      try {
        const res = await fetch(customerSelect.dataset.devicesUrl.replace('__id__', encodeURIComponent(id)), { headers: { Accept: 'application/json' } });
        const devices = await res.json();
        deviceSelect.innerHTML = '<option value="">' + (devices.length ? 'Select device' : 'No devices — register one first') + '</option>';
        devices.forEach((d) => {
          const o = document.createElement('option');
          o.value = d.id;
          o.textContent = d.label;
          if (String(d.id) === keep) o.selected = true;
          deviceSelect.appendChild(o);
        });
      } catch (err) {
        deviceSelect.innerHTML = '<option value="">Could not load devices</option>';
      }
    };
    customerSelect.addEventListener('change', () => { deviceSelect.dataset.selected = ''; load(); });
    if (customerSelect.value) load();
  }

  const categorySelect = $('[data-category-select]');
  if (categorySelect) {
    const sync = () => {
      const uses = categorySelect.selectedOptions[0]?.dataset.imei === '1';
      $$('[data-imei-field]').forEach((el) => el.classList.toggle('hidden', !uses));
    };
    categorySelect.addEventListener('change', sync);
    sync();
  }

  // 9. Payment method -> reference field ----------------------------------------------
  const method = $('[data-payment-method]');
  if (method) {
    const ref = $('[data-payment-ref]');
    const label = $('[data-payment-ref-label]');
    const help = $('[data-payment-ref-help]');
    const sync = () => {
      const m = method.value;
      ref.required = m !== 'cash';
      ref.closest('.form-group').classList.toggle('hidden', m === 'cash');
      if (m === 'mpesa') {
        label.textContent = 'M-Pesa transaction code';
        ref.placeholder = 'e.g. SAB3XY12CD';
        ref.pattern = '[A-Za-z0-9]{10}';
        help.textContent = 'The 10-character code in the M-Pesa confirmation SMS.';
      } else {
        label.textContent = 'Bank reference';
        ref.placeholder = 'Transfer reference';
        ref.removeAttribute('pattern');
        help.textContent = 'Reference shown on the bank slip or statement.';
      }
    };
    method.addEventListener('change', sync);
    sync();
  }
  $$('[data-fill-amount]').forEach((b) => b.addEventListener('click', () => {
    const input = document.getElementById(b.dataset.fillAmount);
    input.value = b.dataset.value;
    input.focus();
  }));

  // 10. Validation feedback: highlight invalid fields when the browser blocks submit --
  document.addEventListener('invalid', (e) => {
    const el = e.target;
    el.classList.add('is-invalid');
    el.addEventListener('input', () => el.classList.remove('is-invalid'), { once: true });
  }, true);

  // Phone numbers: allow digits, spaces and a leading +
  $$('input[data-phone]').forEach((el) => el.addEventListener('input', () => {
    el.value = el.value.replace(/[^\d+ ]/g, '').replace(/(?!^)\+/g, '');
  }));
  // M-Pesa codes are upper case
  $$('input[data-uppercase]').forEach((el) => el.addEventListener('input', () => { el.value = el.value.toUpperCase(); }));
})();
