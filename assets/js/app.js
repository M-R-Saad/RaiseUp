/* RaiseUp: small progressive enhancements. Every page works without JS. */
(() => {
  'use strict';

  const $ = (sel, root = document) => root.querySelector(sel);
  const $$ = (sel, root = document) => [...root.querySelectorAll(sel)];
  document.documentElement.classList.add('js');

  /* ---------------------------------------------------------- header */
  const header = $('[data-header]');
  if (header) {
    const onScroll = () => header.classList.toggle('is-scrolled', window.scrollY > 8);
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });
  }

  const navToggle = $('[data-nav-toggle]');
  const mobileMenu = $('[data-mobile-menu]');
  if (navToggle && mobileMenu) {
    navToggle.addEventListener('click', () => {
      const open = mobileMenu.classList.toggle('is-open');
      navToggle.setAttribute('aria-expanded', String(open));
      document.body.classList.toggle('menu-open', open);
    });
  }

  // Close <details> dropdowns when clicking elsewhere.
  document.addEventListener('click', (e) => {
    $$('details.user-menu[open]').forEach((d) => { if (!d.contains(e.target)) d.removeAttribute('open'); });
  });

  /* ---------------------------------------------------- admin sidebar */
  const sidebar = $('[data-admin-sidebar]');
  $$('[data-admin-toggle]').forEach((btn) => btn.addEventListener('click', (e) => {
    e.stopPropagation();
    sidebar?.classList.toggle('is-open');
  }));
  document.addEventListener('click', (e) => {
    if (sidebar?.classList.contains('is-open') && !sidebar.contains(e.target)) sidebar.classList.remove('is-open');
  });

  /* ---------------------------------------------------------- flashes */
  const dismiss = (el) => { el.classList.add('is-leaving'); setTimeout(() => el.remove(), 300); };
  $$('.flash-stack .alert').forEach((el, i) => {
    $('.alert-close', el)?.addEventListener('click', () => dismiss(el));
    setTimeout(() => dismiss(el), 6000 + i * 600);
  });

  /* ---------------------------------------------------------- confirm */
  $$('form[data-confirm]').forEach((form) => form.addEventListener('submit', (e) => {
    if (!window.confirm(form.dataset.confirm)) e.preventDefault();
  }));
  $$('select[data-autosubmit]').forEach((s) => s.addEventListener('change', () => {
    const form = s.form;
    if (form.dataset.confirm && !window.confirm(form.dataset.confirm)) { s.value = s.dataset.current || s.value; return; }
    form.submit();
  }));

  /* ----------------------------------------------------------- reveal */
  const reveals = $$('.reveal');
  if ('IntersectionObserver' in window && reveals.length) {
    const io = new IntersectionObserver((entries) => entries.forEach((entry) => {
      if (entry.isIntersecting) { entry.target.classList.add('is-visible'); io.unobserve(entry.target); }
    }), { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
    reveals.forEach((el) => io.observe(el));
  } else {
    reveals.forEach((el) => el.classList.add('is-visible'));
  }

  /* -------------------------------------------------- count-up stats */
  const counters = $$('[data-count]');
  if (counters.length && 'IntersectionObserver' in window && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
    const run = (el) => {
      const target = parseFloat(el.dataset.count);
      const prefix = el.dataset.prefix || '';
      const suffix = el.dataset.suffix || '';
      const start = performance.now();
      const duration = 1400;
      const step = (now) => {
        const p = Math.min(1, (now - start) / duration);
        const eased = 1 - Math.pow(1 - p, 3);
        el.textContent = prefix + Math.round(target * eased).toLocaleString() + suffix;
        if (p < 1) requestAnimationFrame(step);
      };
      requestAnimationFrame(step);
    };
    const io = new IntersectionObserver((entries) => entries.forEach((entry) => {
      if (entry.isIntersecting) { run(entry.target); io.unobserve(entry.target); }
    }), { threshold: 0.5 });
    counters.forEach((el) => io.observe(el));
  }

  /* ------------------------------------------------------------- tabs */
  $$('[data-tabs]').forEach((tabs) => {
    const buttons = $$('[data-tab]', tabs);
    buttons.forEach((btn) => btn.addEventListener('click', () => {
      buttons.forEach((b) => {
        const active = b === btn;
        b.classList.toggle('is-active', active);
        b.setAttribute('aria-selected', String(active));
        const panel = document.getElementById(b.dataset.tab);
        if (panel) panel.hidden = !active;
      });
    }));
  });

  /* ------------------------------------------------------ share link */
  $$('[data-copy]').forEach((btn) => btn.addEventListener('click', async () => {
    const text = btn.dataset.copy || window.location.href;
    try {
      await navigator.clipboard.writeText(text);
      const label = $('span', btn);
      if (label) { const old = label.textContent; label.textContent = 'Link copied!'; setTimeout(() => { label.textContent = old; }, 1800); }
    } catch { window.prompt('Copy this link:', text); }
  }));

  /* --------------------------------------------------- demo accounts */
  $$('[data-demo-login]').forEach((btn) => btn.addEventListener('click', () => {
    const form = btn.closest('form') || document;
    $('[name="login"]', form).value = btn.dataset.demoLogin;
    $('[name="password"]', form).value = 'password123';
    $('[name="login"]', form).focus();
  }));

  /* --------------------------------------------------------- checkout */
  const checkout = $('[data-checkout]');
  if (checkout) {
    const amount = $('[name="amount"]', checkout);
    const symbol = checkout.dataset.currency || '$';
    const totals = $$('[data-total]');
    const fmt = (n) => symbol + (Number.isFinite(n) ? n : 0).toLocaleString(undefined, { maximumFractionDigits: 2 });
    const syncTotal = () => {
      const n = parseFloat(amount.value);
      totals.forEach((t) => { t.textContent = fmt(n > 0 ? n : 0); });
      $$('[name="preset"]', checkout).forEach((r) => { r.checked = parseFloat(r.value) === n; });
    };
    $$('[name="preset"]', checkout).forEach((r) => r.addEventListener('change', () => { amount.value = r.value; syncTotal(); }));
    amount.addEventListener('input', syncTotal);
    syncTotal();

    const panels = $$('[data-pay-panel]', checkout);
    const syncMethod = () => {
      const method = $('[name="method"]:checked', checkout)?.value;
      panels.forEach((p) => {
        const on = p.dataset.payPanel === method;
        p.hidden = !on;
        $$('input, select', p).forEach((f) => { f.disabled = !on; });
      });
    };
    $$('[name="method"]', checkout).forEach((r) => r.addEventListener('change', syncMethod));
    syncMethod();

    // Live card preview
    const num = $('[name="card_number"]', checkout);
    const holder = $('[name="card_name"]', checkout);
    const exp = $('[name="card_expiry"]', checkout);
    const pv = (k) => $(`[data-preview="${k}"]`, checkout);
    num?.addEventListener('input', () => {
      const digits = num.value.replace(/\D/g, '').slice(0, 16);
      num.value = digits.replace(/(.{4})/g, '$1 ').trim();
      pv('number').textContent = (digits + '•'.repeat(16 - digits.length)).replace(/(.{4})/g, '$1 ').trim();
    });
    holder?.addEventListener('input', () => { pv('name').textContent = holder.value.trim() || 'Your name'; });
    exp?.addEventListener('input', () => {
      let v = exp.value.replace(/\D/g, '').slice(0, 4);
      if (v.length > 2) v = v.slice(0, 2) + '/' + v.slice(2);
      exp.value = v;
      pv('expiry').textContent = v || 'MM/YY';
    });
    $('[name="card_cvc"]', checkout)?.addEventListener('input', (e) => { e.target.value = e.target.value.replace(/\D/g, '').slice(0, 4); });
  }

  /* ---------------------------------------------------- campaign form */
  const form = $('[data-campaign-form]');
  if (form) {
    const preview = $('[data-campaign-preview]');
    const set = (key, value) => { const el = $(`[data-pv="${key}"]`, preview); if (el) el.textContent = value; };
    const title = $('[name="title"]', form);
    const goal = $('[name="goal"]', form);
    const desc = $('[name="description"]', form);
    const imageUrl = $('[name="image_url"]', form);
    const file = $('[name="image_file"]', form);
    const zone = $('[data-upload-zone]', form);
    const pvImg = $('[data-pv="image"]', preview);
    const currency = () => $('[name="currency"]:checked', form)?.value || '$';

    const sync = () => {
      set('title', title.value.trim() || 'Your campaign title');
      set('goal', currency() + (parseFloat(goal.value) || 0).toLocaleString());
      set('excerpt', desc.value.trim().slice(0, 120) || 'A short description of your campaign will appear here.');
      const cat = $('[name="category"]:checked', form);
      set('category', cat ? cat.dataset.label : 'Category');
    };
    form.addEventListener('input', sync);
    form.addEventListener('change', sync);
    sync();

    const showImage = (src) => {
      if (!src) return;
      pvImg.src = src; pvImg.hidden = false;
      let img = $('img.preview', zone);
      if (!img) { img = document.createElement('img'); img.className = 'preview'; img.alt = ''; zone.appendChild(img); }
      img.src = src;
    };
    file?.addEventListener('change', () => {
      const f = file.files[0];
      if (f) { showImage(URL.createObjectURL(f)); if (imageUrl) imageUrl.value = ''; }
    });
    imageUrl?.addEventListener('change', () => { if (/^https?:\/\//i.test(imageUrl.value.trim())) showImage(imageUrl.value.trim()); });
    ['dragenter', 'dragover'].forEach((ev) => zone?.addEventListener(ev, () => zone.classList.add('is-dragging')));
    ['dragleave', 'drop'].forEach((ev) => zone?.addEventListener(ev, () => zone.classList.remove('is-dragging')));

    $$('[data-counter]', form).forEach((field) => {
      const out = $(`[data-counter-for="${field.name}"]`, form);
      const max = parseInt(field.getAttribute('maxlength'), 10);
      const update = () => { if (out) out.textContent = `${field.value.length}/${max}`; };
      field.addEventListener('input', update);
      update();
    });
  }

  /* ---------------------------------------------- avatar url preview */
  const avatarInput = $('[data-avatar-input]');
  if (avatarInput) {
    avatarInput.addEventListener('change', () => {
      const f = avatarInput.files[0];
      const target = $('[data-avatar-preview]');
      if (!f || !target) return;
      const img = document.createElement('img');
      img.className = target.className.replace(/\bavatar\b/, 'avatar');
      img.src = URL.createObjectURL(f);
      img.alt = '';
      img.setAttribute('data-avatar-preview', '');
      target.replaceWith(img);
    });
  }
})();
