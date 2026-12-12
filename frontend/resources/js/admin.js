// Rich admin panel scripts (no dependencies).
const root = document.documentElement;
const save = (k, v) => { try { localStorage.setItem(k, v); } catch { /* private mode: the choice just is not remembered */ } };

// Theme (shared with the storefront key). The saved or system choice is applied in <head> before the first paint.
const themeButton = document.getElementById('admin-theme');
themeButton?.setAttribute('aria-pressed', String(root.classList.contains('dark')));
themeButton?.addEventListener('click', () => {
  root.classList.toggle('dark');
  save('rich-theme', root.classList.contains('dark') ? 'dark' : 'light');
  themeButton.setAttribute('aria-pressed', String(root.classList.contains('dark')));
});

// Mobile sidebar.
const shell = document.querySelector('.shell');
document.getElementById('admin-menu')?.addEventListener('click', () => shell?.classList.toggle('nav-open'));
document.querySelector('.scrim')?.addEventListener('click', () => shell?.classList.remove('nav-open'));
document.addEventListener('keydown', (e) => { if (e.key === 'Escape') shell?.classList.remove('nav-open'); });

// Confirm before destructive actions: <form data-confirm="message">.
document.addEventListener('submit', (e) => {
  const msg = e.target?.dataset?.confirm;
  if (msg && !window.confirm(msg)) e.preventDefault();
});

// Buttons show they are working after a click, and cannot be pressed twice.
document.addEventListener('submit', (e) => {
  const form = e.target;
  if (!(form instanceof HTMLFormElement) || e.defaultPrevented) return;
  const button = e.submitter instanceof HTMLButtonElement ? e.submitter : form.querySelector('button[type="submit"], button:not([type])');
  if (!button || button.classList.contains('side-link')) return;
  button.classList.add('is-loading');
  button.setAttribute('aria-busy', 'true');
  window.setTimeout(() => { button.disabled = true; }, 0);
});
window.addEventListener('pageshow', (e) => {
  if (!e.persisted) return;
  document.querySelectorAll('.is-loading').forEach((b) => { b.classList.remove('is-loading'); b.disabled = false; b.removeAttribute('aria-busy'); });
});

// Messages can be closed; success messages close themselves after a few seconds.
document.addEventListener('click', (e) => { e.target.closest?.('[data-dismiss]')?.closest('.alert')?.remove(); });
document.querySelectorAll('.alert-ok').forEach((el) => window.setTimeout(() => el.remove(), 7000));
document.querySelector('.alert-bad[data-focus-me]')?.focus();

// Show / hide password.
document.querySelectorAll('[data-toggle-pw]').forEach((btn) => {
  btn.addEventListener('click', () => {
    const input = document.getElementById(btn.dataset.togglePw);
    if (!input) return;
    const show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    btn.querySelector('i')?.classList.toggle('fa-eye', !show);
    btn.querySelector('i')?.classList.toggle('fa-eye-slash', show);
  });
});

// Image picker: upload from the device OR paste a link, with live preview.
document.querySelectorAll('[data-imgpick]').forEach((root) => {
  const tabs = root.querySelectorAll('[data-tab]');
  const panes = root.querySelectorAll('[data-pane]');
  const file = root.querySelector('input[type=file]');
  const url = root.querySelector('input[name=image_url]');
  const preview = root.querySelector('.preview');
  const show = (src) => { if (!preview) return; if (src) { preview.src = src; preview.hidden = false; } else { preview.hidden = true; } };

  const select = (name) => {
    tabs.forEach((t) => t.classList.toggle('on', t.dataset.tab === name));
    panes.forEach((p) => { p.hidden = p.dataset.pane !== name; });
    // Only one source is sent: switching tab clears the other one.
    if (name === 'upload' && url) url.value = '';
    if (name === 'link' && file) file.value = '';
  };
  tabs.forEach((t) => t.addEventListener('click', () => select(t.dataset.tab)));

  const note = root.querySelector('[data-file-error]');
  const MAX = 4 * 1024 * 1024;
  file?.addEventListener('change', () => {
    const f = file.files?.[0];
    let problem = '';
    if (f && !/^image\/(jpeg|png|webp|gif)$/.test(f.type)) problem = root.dataset.msgType || '';
    else if (f && f.size > MAX) problem = root.dataset.msgLarge || '';
    if (note) { note.textContent = problem; note.hidden = !problem; }
    if (problem) { file.value = ''; show(root.dataset.current || ''); return; }
    if (f) show(URL.createObjectURL(f));
  });
  url?.addEventListener('input', () => {
    const v = url.value.trim();
    show(v.startsWith('https://') ? v : root.dataset.current || '');
  });
  preview?.addEventListener('error', () => { preview.hidden = true; });
});
