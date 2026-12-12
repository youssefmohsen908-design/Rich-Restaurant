<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale()==='ar'?'rtl':'ltr' }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="description" content="@yield('description', __('messages.meta_description'))">
<meta name="robots" content="index,follow">
<meta name="theme-color" content="#2b1b12">
<meta name="color-scheme" content="light dark">
<meta property="og:site_name" content="Rich Café &amp; Restaurant">
<meta property="og:type" content="website">
<meta property="og:title" content="@yield('title', __('messages.brand'))">
<meta property="og:description" content="@yield('description', __('messages.meta_description'))">
<meta property="og:url" content="{{ url()->current() }}">
<link rel="canonical" href="{{ url()->current() }}">
<title>@yield('title', __('messages.brand'))</title>
<link rel="icon" type="image/svg+xml" href="/favicon.svg">
{{-- Sets the saved (or system) theme before the first paint, so the page never flashes the wrong colours. --}}
<script nonce="{{ $cspNonce ?? '' }}">try{var t=localStorage.getItem('rich-theme');if(t==='dark'||(!t&&window.matchMedia('(prefers-color-scheme: dark)').matches))document.documentElement.classList.add('dark')}catch(e){}</script>
@stack('head')
@vite(['resources/css/app.css','resources/js/app.js'])
</head>
<body>
@php
  $cartCount = \App\Http\Controllers\CartController::count();
  $currentCategory = request()->routeIs('menu') ? request()->route('category') : null;
  $navItems = [
    ['label' => __('messages.nav_grills'), 'url' => route('menu', 'grills'), 'active' => $currentCategory === 'grills'],
    ['label' => __('messages.nav_meals'), 'url' => route('menu', 'meals'), 'active' => $currentCategory === 'meals'],
    ['label' => __('messages.nav_sandwiches'), 'url' => route('menu', 'sandwiches'), 'active' => $currentCategory === 'sandwiches'],
    ['label' => __('messages.nav_salads'), 'url' => route('menu', 'salads'), 'active' => $currentCategory === 'salads'],
    ['label' => __('messages.nav_cold_drinks'), 'url' => route('menu', 'cold-drinks'), 'active' => $currentCategory === 'cold-drinks'],
    ['label' => __('messages.nav_hot_drinks'), 'url' => route('menu', 'hot-drinks'), 'active' => $currentCategory === 'hot-drinks'],
    ['label' => __('messages.nav_about'), 'url' => route('about'), 'active' => request()->routeIs('about')],
  ];
@endphp
<a class="skip-link" href="#content">{{ __('messages.skip_to_content') }}</a>

{{-- Rich Café & Restaurant brand header. --}}
<header class="site-header" id="site-header">
  <div class="header-side header-start">
    <a class="lang-switch" href="{{ route('language.switch', app()->getLocale()==='ar'?'en':'ar') }}" hreflang="{{ app()->getLocale()==='ar'?'en':'ar' }}">{{ __('messages.switch_language') }}</a>
    <button class="icon-button" id="theme-toggle" type="button" aria-pressed="false" aria-label="{{ __('messages.toggle_theme') }}"><i class="fa-solid fa-circle-half-stroke" aria-hidden="true"></i></button>
  </div>

  <a class="brand" href="{{ route('home') }}" aria-label="{{ __('messages.brand') }}">Rich</a>

  <div class="header-side header-end">
    <details class="account-menu" id="account-menu">
      <summary class="icon-button" aria-label="{{ __('messages.account_menu') }}"><i class="fa-regular fa-user" aria-hidden="true"></i></summary>
      <div class="account-pop">
        @auth
          <a href="{{ route('profile.orders') }}">{{ __('messages.track_orders') }}</a>
          <a href="{{ route('profile.show') }}">{{ __('messages.profile') }}</a>
          <a href="{{ route('complaints.index') }}">{{ __('messages.complaints') }}</a>
          @if(auth()->user()->isStaff())<a href="{{ route('admin.dashboard') }}">{{ __('messages.admin') }}</a>@endif
          <form method="POST" action="{{ route('logout') }}" class="logout-form">@csrf<button type="submit">{{ __('messages.logout') }}</button></form>
        @else
          <form method="POST" action="{{ route('country.switch') }}" class="country-form">@csrf<label>{{ __('messages.country') }}<select name="country">@foreach(\App\Support\Money::countries() as $code => $info)<option value="{{ $code }}" @selected(\App\Support\Money::current() === $code)>{{ app()->getLocale() === 'ar' ? $info['name_ar'] : $info['name_en'] }} ({{ $info['currency'] }})</option>@endforeach</select></label><button type="submit">{{ __('messages.save') }}</button></form>
          <a href="{{ route('login') }}">{{ __('messages.sign_in') }}</a>
          <a href="{{ route('register') }}">{{ __('messages.create_account') }}</a>
        @endauth
      </div>
    </details>
    <a class="icon-button cart-button" href="{{ route('cart') }}" aria-label="{{ __('messages.cart') }}">
      <i class="fa-solid fa-bag-shopping" aria-hidden="true"></i>
      @if($cartCount > 0)<span class="cart-count">{{ $cartCount }}</span>@endif
    </a>
    <button class="icon-button" id="assistant-open" type="button" aria-label="{{ __('messages.assistant') }}"><i class="fa-regular fa-comment-dots" aria-hidden="true"></i></button>
  </div>
</header>

{{-- Home page only: three rotating banners sit directly under the wordmark. --}}
@yield('banner')

{{-- Task bar: About us + the five store sections. --}}
<nav class="taskbar" aria-label="{{ __('messages.categories_nav') }}">
  <div class="taskbar-inner">
    @foreach($navItems as $item)
      <a href="{{ $item['url'] }}" class="{{ $item['active'] ? 'active' : '' }}" @if($item['active']) aria-current="page" @endif>{{ $item['label'] }}</a>
    @endforeach
  </div>
</nav>

<main id="content" tabindex="-1">
  @if(session('success'))
    <div class="alert alert-success" role="status"><i class="fa-solid fa-circle-check" aria-hidden="true"></i><span>{{ session('success') }}</span><button class="alert-close" type="button" data-dismiss aria-label="{{ __('messages.dismiss') }}"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button></div>
  @endif
  @if($errors->any())
    <div class="alert alert-error" role="alert" tabindex="-1" data-focus-me><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i><ul>@foreach($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul><button class="alert-close" type="button" data-dismiss aria-label="{{ __('messages.dismiss') }}"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button></div>
  @endif
  @yield('content')
</main>

<footer class="site-footer">
  <div class="footer-brand">
    <span class="footer-logo">Rich</span>
    <p>{{ __('messages.footer_tagline') }}</p>
  </div>
  <nav class="footer-col" aria-label="{{ __('messages.categories_nav') }}">
    <a href="{{ route('menu', 'grills') }}">{{ __('messages.nav_grills') }}</a>
    <a href="{{ route('menu', 'meals') }}">{{ __('messages.nav_meals') }}</a>
    <a href="{{ route('menu', 'sandwiches') }}">{{ __('messages.nav_sandwiches') }}</a>
    <a href="{{ route('menu', 'salads') }}">{{ __('messages.nav_salads') }}</a>
    <a href="{{ route('menu', 'hot-drinks') }}">{{ __('messages.nav_hot_drinks') }}</a>
    <a href="{{ route('menu', 'cold-drinks') }}">{{ __('messages.nav_cold_drinks') }}</a>
  </nav>
  <nav class="footer-col" aria-label="{{ __('messages.footer_links') }}">
    <a href="{{ route('about') }}">{{ __('messages.nav_about') }}</a>
    <a href="{{ route('contact') }}">{{ __('messages.contact') }}</a>
    <a href="{{ route('complaints.index') }}">{{ __('messages.complaints') }}</a>
    <a href="{{ route('privacy') }}">{{ __('messages.privacy') }}</a>
    <a href="{{ route('terms') }}">{{ __('messages.terms') }}</a>
  </nav>
  <div class="footer-bottom">© {{ date('Y') }} Rich</div>
</footer>

{{-- Short confirmations (for example "added to cart") appear here without reloading the page. --}}
<div class="toasts" id="toasts" role="status" aria-live="polite"></div>
@php
  $i18n = [
    'error' => __('messages.toast_error'), 'network' => __('messages.toast_network'), 'expired' => __('messages.toast_expired'),
    'fileTooLarge' => __('messages.file_too_large'), 'fileType' => __('messages.file_type_invalid'), 'dismiss' => __('messages.dismiss'),
    'pause' => __('messages.pause_slider'), 'play' => __('messages.play_slider'), 'submitting' => __('messages.submitting_order'),
    'assistantDown' => __('messages.assistant_unavailable'), 'openSection' => __('messages.assistant_open_section'),
  ];
@endphp
<script type="application/json" id="rich-i18n">{!! json_encode($i18n, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>

<section class="assistant-panel" id="assistant-panel" hidden role="dialog" aria-label="{{ __('messages.assistant') }}">
  <div class="assistant-head">
    <strong><span class="assistant-logo">Rich</span> · {{ __('messages.assistant') }}</strong>
    <button id="assistant-close" type="button" aria-label="{{ __('messages.close') }}"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
  </div>
  <div id="assistant-messages" class="assistant-messages" aria-live="polite">
    <p class="assistant-bot">{{ __('messages.assistant_intro') }}</p>
  </div>
  <form id="assistant-form" autocomplete="off">
    <input id="assistant-input" required maxlength="1500" placeholder="{{ __('messages.assistant_placeholder') }}" aria-label="{{ __('messages.assistant_placeholder') }}">
    <button type="submit">{{ __('messages.assistant_send') }}</button>
  </form>
</section>
</body>
</html>
