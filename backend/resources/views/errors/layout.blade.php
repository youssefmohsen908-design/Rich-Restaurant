@php($ar = app()->getLocale() === 'ar')
<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ $ar ? 'rtl' : 'ltr' }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<meta name="color-scheme" content="light dark">
<title>@yield('code') · Rich</title>
<link rel="icon" type="image/svg+xml" href="/favicon.svg">
<style>
  /* Self-contained on purpose: an error page must work even when the build files, database or session are unavailable. */
  :root{--bg:#fffaf3;--ink:#2b1b12;--muted:#806f60;--line:#e7d8c6;--gold:#9a642c;--btn:#2b1b12;--btn-ink:#fff8ed}
  @media (prefers-color-scheme: dark){:root{--bg:#0a0a0a;--ink:#f5efe6;--muted:#a3a3a3;--line:#2b2b2b;--gold:#e6bd80;--btn:#9a642c;--btn-ink:#fff}}
  *{box-sizing:border-box}
  body{margin:0;min-height:100vh;display:grid;place-items:center;background:var(--bg);color:var(--ink);font-family:{{ $ar ? "Tahoma,'Segoe UI'" : "system-ui,-apple-system,'Segoe UI'" }},Arial,sans-serif;text-align:center;padding:24px;line-height:1.6}
  .box{max-width:480px;display:grid;gap:10px;justify-items:center}
  .logo{font-family:'Didot','Bodoni MT','Playfair Display',Georgia,serif;font-weight:700;font-size:1.9rem;letter-spacing:.34em;padding-inline-start:.34em;text-transform:uppercase;color:var(--gold);margin-bottom:18px}
  .code{font-size:clamp(4rem,18vw,6.5rem);font-weight:800;margin:0;line-height:1;letter-spacing:.02em}
  h1{font-size:1.4rem;margin:10px 0 0}
  p{color:var(--muted);margin:0}
  .actions{display:flex;gap:10px;flex-wrap:wrap;justify-content:center;margin-top:22px}
  a.btn{display:inline-block;padding:12px 26px;text-decoration:none;font-weight:700;border:1px solid var(--btn);background:var(--btn);color:var(--btn-ink)}
  a.btn.ghost{background:transparent;color:var(--ink);border-color:var(--ink)}
  a.btn:focus-visible{outline:3px solid var(--gold);outline-offset:2px}
</style>
</head>
<body>
<main class="box">
  <span class="logo">Rich</span>
  <p class="code" aria-hidden="true">@yield('code')</p>
  <h1>@yield($ar ? 'title_ar' : 'title_en')</h1>
  <p>@yield($ar ? 'text_ar' : 'text_en')</p>
  <div class="actions">
    <a class="btn" href="/">{{ $ar ? 'الصفحة الرئيسية' : 'Home page' }}</a>
    <a class="btn ghost" href="/menu">{{ $ar ? 'تصفّح القائمة' : 'Browse the menu' }}</a>
  </div>
</main>
</body>
</html>
