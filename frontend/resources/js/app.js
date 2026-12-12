import './bootstrap';

const root = document.documentElement;
const isArabic = root.lang === 'ar';
const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content || '';
let t = {};
try { t = JSON.parse(document.getElementById('rich-i18n')?.textContent || '{}'); } catch { t = {}; }
const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
const store = {
  get: (k) => { try { return localStorage.getItem(k); } catch { return null; } },
  set: (k, v) => { try { localStorage.setItem(k, v); } catch { /* private mode: the choice just is not remembered */ } },
};

// ---------- Theme (light / dark). The saved or system choice is applied by a tiny inline script in <head> before first paint. ----------
const themeButton = document.getElementById('theme-toggle');
const themeMeta = document.querySelector('meta[name="theme-color"]');
const syncTheme = () => {
  const dark = root.classList.contains('dark');
  themeButton?.setAttribute('aria-pressed', String(dark));
  themeMeta?.setAttribute('content', dark ? '#0a0a0a' : '#2b1b12');
};
themeButton?.addEventListener('click', () => {
  root.classList.toggle('dark');
  store.set('rich-theme', root.classList.contains('dark') ? 'dark' : 'light');
  syncTheme();
});
// Follow the system setting until the visitor makes their own choice.
window.matchMedia('(prefers-color-scheme: dark)').addEventListener?.('change', (e) => {
  if (store.get('rich-theme')) return;
  root.classList.toggle('dark', e.matches);
  syncTheme();
});
syncTheme();

// ---------- Account dropdown: closes on outside click and on Escape ----------
const accountMenu = document.getElementById('account-menu');
if (accountMenu) {
  document.addEventListener('click', (event) => { if (!accountMenu.contains(event.target)) accountMenu.removeAttribute('open'); });
  document.addEventListener('keydown', (event) => { if (event.key === 'Escape') accountMenu.removeAttribute('open'); });
}

// ---------- Pictures that fail to load (broken or blocked link) are hidden so the RICH placeholder shows instead ----------
document.addEventListener('error', (event) => {
  if (event.target instanceof HTMLImageElement) event.target.classList.add('img-failed');
}, true);
document.querySelectorAll('img').forEach((img) => { if (img.complete && img.naturalWidth === 0 && img.getAttribute('src')) img.classList.add('img-failed'); });

// ---------- Toasts ----------
const toasts = document.getElementById('toasts');
const toast = (message, type = 'success', link = null) => {
  if (!toasts || !message) return;
  while (toasts.children.length >= 3) toasts.firstElementChild.remove();
  const el = document.createElement('div');
  el.className = `toast toast-${type}`;
  el.setAttribute('role', type === 'error' ? 'alert' : 'status');
  const icon = document.createElement('i');
  icon.className = type === 'error' ? 'fa-solid fa-triangle-exclamation' : 'fa-solid fa-circle-check';
  icon.setAttribute('aria-hidden', 'true');
  const text = document.createElement('span');
  text.textContent = message;
  el.append(icon, text);
  if (link) {
    const a = document.createElement('a');
    a.href = link.href;
    a.textContent = link.text;
    el.append(a);
  }
  toasts.append(el);
  window.setTimeout(() => { el.classList.add('is-leaving'); window.setTimeout(() => el.remove(), 300); }, type === 'error' ? 6000 : 3500);
};

// ---------- Flash messages: dismiss button; errors take focus so screen readers announce them ----------
document.addEventListener('click', (event) => {
  const close = event.target.closest?.('[data-dismiss]');
  if (close) close.closest('.alert')?.remove();
});
document.querySelector('[data-focus-me]')?.focus({ preventScroll: false });

// ---------- Add to cart without leaving the page ----------
const updateCartCount = (count) => {
  const button = document.querySelector('.cart-button');
  if (!button) return;
  let badge = button.querySelector('.cart-count');
  if (!badge && count > 0) { badge = document.createElement('span'); badge.className = 'cart-count'; button.append(badge); }
  if (!badge) return;
  if (count <= 0) { badge.remove(); return; }
  badge.textContent = String(count);
  badge.classList.remove('bump');
  void badge.offsetWidth;
  badge.classList.add('bump');
};

const setBusy = (button, busy) => {
  if (!button) return;
  button.classList.toggle('is-loading', busy);
  button.toggleAttribute('aria-busy', busy);
  if (busy) { window.setTimeout(() => { if (button.classList.contains('is-loading')) button.disabled = true; }, 0); } else { button.disabled = false; }
};

document.addEventListener('submit', async (event) => {
  const form = event.target;
  if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-cart-add')) return;
  event.preventDefault();
  const button = form.querySelector('button[type="submit"]');
  setBusy(button, true);
  try {
    const response = await fetch(form.action, {
      method: 'POST',
      headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': csrf() },
      body: new FormData(form),
      credentials: 'same-origin',
    });
    if (response.status === 419) { toast(t.expired, 'error'); return; }
    const data = await response.json().catch(() => ({}));
    if (!response.ok) {
      const first = data.errors ? Object.values(data.errors)[0]?.[0] : null;
      toast(first || data.message || t.error, 'error');
      return;
    }
    updateCartCount(Number(data.count) || 0);
    toast(data.message, 'success', { href: document.querySelector('.cart-button')?.href || '/cart', text: document.querySelector('.cart-button')?.getAttribute('aria-label') || '' });
    button?.classList.add('is-done');
    window.setTimeout(() => button?.classList.remove('is-done'), 1200);
  } catch {
    // No connection or the server could not answer: fall back to the normal form post so nothing is lost.
    toast(t.network, 'error');
    form.removeAttribute('data-cart-add');
    window.setTimeout(() => form.submit(), 600);
  } finally {
    setBusy(button, false);
  }
});

// ---------- Every other form: the submit button shows it is working and cannot be pressed twice ----------
document.addEventListener('submit', (event) => {
  const form = event.target;
  if (!(form instanceof HTMLFormElement) || event.defaultPrevented || form.hasAttribute('data-cart-add') || form.id === 'assistant-form') return;
  const button = event.submitter instanceof HTMLButtonElement ? event.submitter : form.querySelector('button[type="submit"], button:not([type])');
  if (!button) return;
  if (form.hasAttribute('data-checkout') && form.dataset.loadingText) {
    const label = document.createElement('span');
    label.textContent = form.dataset.loadingText;
    button.replaceChildren(label);
  }
  setBusy(button, true);
});
// Coming back with the browser's Back button must not leave buttons stuck in the busy state.
window.addEventListener('pageshow', (event) => {
  if (!event.persisted) return;
  document.querySelectorAll('.is-loading').forEach((b) => { b.classList.remove('is-loading'); b.disabled = false; b.removeAttribute('aria-busy'); });
});

// ---------- Cart: quantity stepper (+ / −), saved automatically a moment after the last tap ----------
document.querySelectorAll('[data-qty-form]').forEach((form) => {
  const input = form.querySelector('input[name="quantity"]');
  let timer;
  const clamp = () => {
    const min = Number(input.min) || 1, max = Number(input.max) || 50;
    input.value = String(Math.min(max, Math.max(min, Math.round(Number(input.value) || min))));
  };
  const queue = () => { window.clearTimeout(timer); timer = window.setTimeout(() => form.requestSubmit(), 700); };
  form.querySelectorAll('[data-step]').forEach((b) => b.addEventListener('click', () => {
    input.value = String((Number(input.value) || 1) + Number(b.dataset.step));
    clamp();
    queue();
  }));
  input.addEventListener('change', () => { clamp(); queue(); });
});

// ---------- Checkout: show the chosen payment method's details, and the receipt field only when it is needed ----------
const checkout = document.querySelector('[data-checkout]');
if (checkout) {
  const receiptMethods = (checkout.dataset.receiptMethods || '').split(',').filter(Boolean);
  const receiptField = document.getElementById('receipt-field');
  const receiptInput = receiptField?.querySelector('input[type="file"]');
  const sync = () => {
    const method = checkout.querySelector('input[name="payment_method"]:checked')?.value;
    checkout.querySelectorAll('.payment-details').forEach((el) => { el.hidden = el.dataset.method !== method; });
    const needsReceipt = receiptMethods.includes(method);
    if (receiptField) receiptField.hidden = !needsReceipt;
    if (receiptInput) receiptInput.required = needsReceipt;
  };
  checkout.querySelectorAll('input[name="payment_method"]').forEach((r) => r.addEventListener('change', sync));
  sync();
}

// ---------- File inputs: check size and type in the browser first, so a mistake is explained before uploading ----------
document.addEventListener('change', (event) => {
  const input = event.target;
  if (!(input instanceof HTMLInputElement) || input.type !== 'file' || !input.dataset.maxMb) return;
  const file = input.files?.[0];
  const holder = input.closest('label') || input.parentElement;
  const box = holder?.querySelector('[data-file-error]');
  let problem = '';
  if (file) {
    const allowed = (input.dataset.accept || '').split(',').filter(Boolean);
    const ext = file.name.split('.').pop().toLowerCase();
    if (allowed.length && !allowed.includes(ext)) problem = t.fileType;
    else if (file.size > Number(input.dataset.maxMb) * 1024 * 1024) problem = (t.fileTooLarge || '').replace('{max}', input.dataset.maxMb);
  }
  if (problem) input.value = '';
  input.classList.toggle('is-invalid', Boolean(problem));
  if (box) { box.textContent = problem; box.hidden = !problem; }
});

// ---------- Pages that wait for a payment confirmation reload themselves ----------
const auto = document.querySelector('[data-autorefresh]');
if (auto) window.setTimeout(() => window.location.reload(), Math.max(3000, Number(auto.dataset.autorefresh) || 8000));

// ---------- Keep the current section visible in the scrolling task bar / category pills on phones ----------
document.querySelectorAll('.taskbar-inner a.active, .category-pills a.active').forEach((el) => {
  el.scrollIntoView({ block: 'nearest', inline: 'center' });
});

// ---------- Rich assistant panel (replies come from the local rules in AiRestaurantAssistant.php) ----------
const panel = document.getElementById('assistant-panel');
const openButton = document.getElementById('assistant-open');
const closeButton = document.getElementById('assistant-close');
const form = document.getElementById('assistant-form');
const input = document.getElementById('assistant-input');
const box = document.getElementById('assistant-messages');

if (panel && openButton) {
  openButton.addEventListener('click', () => { panel.hidden = false; input?.focus(); });
  closeButton?.addEventListener('click', () => { panel.hidden = true; openButton.focus(); });
  panel.addEventListener('keydown', (event) => { if (event.key === 'Escape') { panel.hidden = true; openButton.focus(); } });
}

const addMessage = (text, cls = '') => {
  const p = document.createElement('p');
  if (cls) p.className = cls;
  p.textContent = text;
  box.appendChild(p);
  box.scrollTop = box.scrollHeight;
  return p;
};

form?.addEventListener('submit', async (event) => {
  event.preventDefault();
  const message = input.value.trim();
  if (!message) return;
  addMessage(message, 'user');
  input.value = '';
  const pending = addMessage('…', 'assistant-bot');
  try {
    const response = await fetch('/assistant/message', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf() },
      body: JSON.stringify({ message }),
    });
    if (!response.ok) throw new Error('bad status');
    const data = await response.json();
    pending.textContent = data.reply || t.assistantDown;
    pending.className = '';
    if (typeof data.link === 'string' && data.link.startsWith('/') && !data.link.startsWith('//')) {
      const a = document.createElement('a');
      a.href = data.link;
      a.className = 'assistant-section-link';
      a.textContent = t.openSection || '';
      box.appendChild(a);
    }
  } catch {
    pending.textContent = t.assistantDown;
    pending.className = '';
  }
  box.scrollTop = box.scrollHeight;
});

// ---------- Home banners: the three slides change automatically every 2 seconds (data-interval, from RICH_BANNER_INTERVAL_MS) ----------
const richSlider = document.querySelector('[data-rich-slider]');
if (richSlider) {
  const slides = [...richSlider.querySelectorAll('.rich-slide')];
  const dots = [...richSlider.querySelectorAll('[data-slider-dot]')];
  const previous = richSlider.querySelector('[data-slider-prev]');
  const next = richSlider.querySelector('[data-slider-next]');
  const toggle = richSlider.querySelector('[data-slider-toggle]');
  const bar = richSlider.querySelector('[data-slider-progress]');
  const interval = Math.max(1000, Number(richSlider.dataset.interval) || 2000);
  let active = Math.max(0, slides.findIndex((slide) => slide.classList.contains('is-active')));
  let timer;
  let userPaused = false;   // the visitor pressed the pause button
  let hovering = false;     // pointer over the slider or focus inside it

  const restartBar = () => {
    if (!bar) return;
    bar.getAnimations?.().forEach((a) => a.cancel());
    if (timer && !reducedMotion.matches) bar.animate([{ width: '0%' }, { width: '100%' }], { duration: interval, easing: 'linear' });
  };
  const showSlide = (index) => {
    active = (index + slides.length) % slides.length;
    slides.forEach((slide, i) => {
      const current = i === active;
      slide.classList.toggle('is-active', current);
      slide.setAttribute('aria-hidden', String(!current));
      slide.tabIndex = current ? 0 : -1;
    });
    dots.forEach((dot, i) => {
      const current = i === active;
      dot.classList.toggle('is-active', current);
      dot.setAttribute('aria-current', String(current));
    });
  };
  const stop = () => { window.clearInterval(timer); timer = undefined; bar?.getAnimations?.().forEach((a) => a.pause()); };
  const start = () => {
    window.clearInterval(timer);
    timer = undefined;
    if (slides.length < 2 || userPaused || hovering || document.hidden || reducedMotion.matches) { richSlider.classList.toggle('is-paused', userPaused); return; }
    richSlider.classList.remove('is-paused');
    timer = window.setInterval(() => { showSlide(active + 1); restartBar(); }, interval);
    restartBar();
  };
  const go = (index) => { showSlide(index); start(); };

  previous?.addEventListener('click', () => go(active - 1));
  next?.addEventListener('click', () => go(active + 1));
  dots.forEach((dot) => dot.addEventListener('click', () => go(Number(dot.dataset.sliderDot))));
  toggle?.addEventListener('click', () => {
    userPaused = !userPaused;
    toggle.setAttribute('aria-pressed', String(userPaused));
    toggle.setAttribute('aria-label', userPaused ? t.play : t.pause);
    toggle.querySelector('i')?.classList.toggle('fa-pause', !userPaused);
    toggle.querySelector('i')?.classList.toggle('fa-play', userPaused);
    userPaused ? stop() : start();
  });
  richSlider.addEventListener('mouseenter', () => { hovering = true; stop(); });
  richSlider.addEventListener('mouseleave', () => { hovering = false; start(); });
  richSlider.addEventListener('focusin', () => { hovering = true; stop(); });
  richSlider.addEventListener('focusout', () => { hovering = false; start(); });
  document.addEventListener('visibilitychange', () => (document.hidden ? stop() : start()));
  reducedMotion.addEventListener?.('change', start);

  // Swipe on touch screens. "Next" is a swipe towards the start of the line (left in English, right in Arabic).
  let startX = 0, startY = 0;
  richSlider.addEventListener('touchstart', (e) => { startX = e.touches[0].clientX; startY = e.touches[0].clientY; hovering = true; stop(); }, { passive: true });
  richSlider.addEventListener('touchend', (e) => {
    hovering = false;
    const dx = e.changedTouches[0].clientX - startX, dy = e.changedTouches[0].clientY - startY;
    if (Math.abs(dx) > 45 && Math.abs(dx) > Math.abs(dy) * 1.4) go(active + ((dx < 0) !== isArabic ? 1 : -1));
    else start();
  }, { passive: true });

  start();
}
