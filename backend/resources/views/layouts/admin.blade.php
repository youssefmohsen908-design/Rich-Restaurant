<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="robots" content="noindex,nofollow">
<meta name="theme-color" content="#000000">
<title>@yield('title', __('لوحة الإدارة')) · Rich</title>
<meta name="color-scheme" content="light dark">
<link rel="icon" type="image/svg+xml" href="/favicon.svg">
<script nonce="{{ $cspNonce ?? '' }}">try{var t=localStorage.getItem('rich-theme');if(t==='dark'||(!t&&window.matchMedia('(prefers-color-scheme: dark)').matches))document.documentElement.classList.add('dark')}catch(e){}</script>
@vite(['resources/css/admin.css', 'resources/js/admin.js'])
</head>
<body>
@php($u = auth()->user())
<div class="shell">
  <aside class="sidebar" id="sidebar" aria-label="{{ __('القائمة الرئيسية') }}">
    <a class="side-brand" href="{{ route('admin.dashboard') }}"><span><span class="wordmark">Rich</span><small>{{ __('لوحة الإدارة') }}</small></span></a>

    <a class="side-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}"><i class="fa-solid fa-chart-line"></i> {{ __('الرئيسية') }}</a>

    @if($u->hasPermission('orders.view'))
      <a class="side-link {{ request()->routeIs('admin.orders.*') ? 'active' : '' }}" href="{{ route('admin.orders.index') }}"><i class="fa-solid fa-receipt"></i> {{ __('الطلبات') }} @if($navPending)<span class="count">{{ $navPending }}</span>@endif</a>
    @endif
    @if($u->hasPermission('complaints.manage'))
      <a class="side-link {{ request()->routeIs('admin.complaints.*') ? 'active' : '' }}" href="{{ route('admin.complaints.index') }}"><i class="fa-solid fa-comment-dots"></i> {{ __('الشكاوي') }} @if($navComplaints)<span class="count">{{ $navComplaints }}</span>@endif</a>
    @endif

    <div class="side-label">{{ __('المحتوى') }}</div>
    @if($u->hasPermission('products.manage'))
      <a class="side-link {{ request()->routeIs('admin.products.*') ? 'active' : '' }}" href="{{ route('admin.products.index') }}"><i class="fa-solid fa-tags"></i> {{ __('الأصناف') }}</a>
    @endif
    @if($u->hasPermission('categories.manage'))
      <a class="side-link {{ request()->routeIs('admin.categories.*') ? 'active' : '' }}" href="{{ route('admin.categories.index') }}"><i class="fa-solid fa-layer-group"></i> {{ __('الأقسام') }}</a>
    @endif
    @if($u->hasPermission('banners.manage'))
      <a class="side-link {{ request()->routeIs('admin.banners.*') ? 'active' : '' }}" href="{{ route('admin.banners.index') }}"><i class="fa-solid fa-images"></i> {{ __('البانرات') }}</a>
    @endif

    @if($u->hasPermission('payments.settings') || $u->hasPermission('activity.view'))
      <div class="side-label">{{ __('الإعدادات') }}</div>
    @endif
    @if($u->hasPermission('payments.settings'))
      <a class="side-link {{ request()->routeIs('admin.payments.*') ? 'active' : '' }}" href="{{ route('admin.payments.edit') }}"><i class="fa-solid fa-credit-card"></i> {{ __('بيانات الدفع') }}</a>
    @endif
    @if($u->hasPermission('activity.view'))
      <a class="side-link {{ request()->routeIs('admin.activity') ? 'active' : '' }}" href="{{ route('admin.activity') }}"><i class="fa-solid fa-clock-rotate-left"></i> {{ __('سجل النشاطات') }}</a>
    @endif

    <div class="side-foot">
      <div class="side-user"><strong>{{ $u->name }}</strong><span class="ltr">{{ $u->phone }}</span></div>
      <a class="side-link" href="{{ route('admin.email.edit') }}">{{ __('messages.add_verification_email') }}</a>
      <a class="side-link {{ request()->routeIs('admin.password.*') ? 'active' : '' }}" href="{{ route('admin.password.edit') }}"><i class="fa-solid fa-key"></i> {{ __('تغيير كلمة المرور') }}</a>
      <a class="side-link" href="{{ route('home') }}" target="_blank" rel="noopener"><i class="fa-solid fa-arrow-up-right-from-square"></i> {{ __('عرض الموقع') }}</a>
      <form method="POST" action="{{ route('admin.logout') }}">@csrf
        <button class="side-link danger" type="submit"><i class="fa-solid fa-right-from-bracket"></i> {{ __('تسجيل الخروج') }}</button>
      </form>
    </div>
  </aside>
  <div class="scrim" aria-hidden="true"></div>

  <div class="main">
    <header class="topbar">
      <button class="icon-btn menu-btn" id="admin-menu" type="button" aria-label="{{ __('فتح القائمة') }}" aria-controls="sidebar"><i class="fa-solid fa-bars"></i></button>
      <h1>@yield('heading', __('لوحة الإدارة'))</h1>
      @yield('top-actions')
      <a class="icon-btn lang-btn" href="{{ route('language.switch', app()->getLocale()==='ar'?'en':'ar') }}" hreflang="{{ app()->getLocale()==='ar'?'en':'ar' }}" aria-label="{{ __('messages.switch_language') }}">{{ __('messages.switch_language') }}</a>
      <button class="icon-btn" id="admin-theme" type="button" aria-pressed="false" aria-label="{{ __('تبديل الوضع الليلي') }}"><i class="fa-solid fa-circle-half-stroke"></i></button>
    </header>

    <main class="content">
      @if(session('success'))<div class="alert alert-ok" role="status"><i class="fa-solid fa-circle-check" aria-hidden="true"></i><span>{{ session('success') }}</span><button class="alert-close" type="button" data-dismiss aria-label="{{ __('إغلاق التنبيه') }}"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button></div>@endif
      @if($errors->any())
        <div class="alert alert-bad" role="alert" tabindex="-1" data-focus-me><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i><ul>@foreach($errors->all() as $m)<li>{{ $m }}</li>@endforeach</ul><button class="alert-close" type="button" data-dismiss aria-label="{{ __('إغلاق التنبيه') }}"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button></div>
      @endif
      @yield('content')
    </main>
  </div>
</div>
<script nonce="{{ $cspNonce ?? '' }}">
// CSP forbids inline event attributes, so behaviour is attached here by data attribute.
document.addEventListener('change', function (e) {
  var t = e.target;
  if (t && t.matches && t.matches('[data-autosubmit]') && t.form) { t.form.submit(); }
});
document.addEventListener('click', function (e) {
  var t = e.target;
  if (t && t.matches && t.matches('[data-select]') && t.select) { t.select(); }
});
</script>
</body>
</html>
