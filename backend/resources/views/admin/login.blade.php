<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="robots" content="noindex,nofollow">
<title>{{ __('تسجيل دخول الإدارة ·') }} Rich</title>
<link rel="icon" type="image/svg+xml" href="/favicon.svg">
@vite(['resources/css/admin.css', 'resources/js/admin.js'])
</head>
<body>
<a class="lang-switch-admin" href="{{ route('language.switch', app()->getLocale()==='ar'?'en':'ar') }}">{{ __('messages.switch_language') }}</a>
<div class="login-page">
  <section class="login-art" aria-hidden="true">
    <div class="logo">Rich</div>
    <div>
      <h2>{{ __('أهلاً بك في لوحة التحكم') }}</h2>
      <p>{{ __('أدر قائمة الطعام والأسعار والطلبات والبانرات من مكان واحد') }}.</p>
      <ul>
        <li><i class="fa-solid fa-check"></i> {{ __('إدارة الأطعمة والمشروبات والأقسام والأسعار') }}</li>
        <li><i class="fa-solid fa-check"></i> {{ __('تغيير البانرات بصورة من الجهاز أو رابط') }}</li>
        <li><i class="fa-solid fa-check"></i> {{ __('متابعة الطلبات والشكاوي والرد عليها') }}</li>
      </ul>
    </div>
    <small>© {{ date('Y') }} Rich</small>
  </section>

  <section class="login-form-wrap">
    <div class="login-box">
      <div>
        <h1>{{ __('تسجيل الدخول') }}</h1>
        <p class="muted">{{ __('للموظفين والإدارة فقط') }}</p>
      </div>

      @if(session('success'))<div class="alert alert-ok" role="status"><i class="fa-solid fa-circle-check"></i><span>{{ session('success') }}</span></div>@endif
      @if($errors->any())
        <div class="alert alert-bad" role="alert"><i class="fa-solid fa-triangle-exclamation"></i><ul>@foreach($errors->all() as $m)<li>{{ $m }}</li>@endforeach</ul></div>
      @endif

      <form class="form" method="POST" action="{{ route('admin.login.store') }}">
        @csrf
        <div class="field">
          <label for="name">{{ __('الاسم') }}</label>
          <input id="name" type="text" name="name" required maxlength="120" autofocus autocomplete="name" value="{{ old('name') }}">
        </div>
        <div class="field">
          <label for="phone">{{ __('رقم الهاتف') }}</label>
          <input id="phone" class="ltr" type="tel" name="phone" required maxlength="30" inputmode="tel" autocomplete="tel" value="{{ old('phone') }}" placeholder="01000000000">
        </div>
        <div class="field">
          <label for="password">{{ __('كلمة المرور') }}</label>
          <div class="pw">
            <input id="password" class="ltr" type="password" name="password" required autocomplete="current-password">
            <button type="button" data-toggle-pw="password" aria-label="{{ __('إظهار أو إخفاء كلمة المرور') }}"><i class="fa-solid fa-eye"></i></button>
          </div>
        </div>
        <button class="btn btn-block" type="submit"><i class="fa-solid fa-right-to-bracket"></i> {{ __('دخول') }}</button>
      </form>
      <p class="muted small"><a href="{{ route('home') }}">← {{ __('العودة إلى الموقع') }}</a></p>
    </div>
  </section>
</div>
</body>
</html>
