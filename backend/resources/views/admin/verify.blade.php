<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="icon" type="image/svg+xml" href="/favicon.svg">
  <title>{{ __('messages.verify_email') }} | Rich</title>
  @vite('resources/css/admin.css')
</head>
<body class="verification-page">
<main class="verification-box">
  <h1>{{ __('messages.verify_email') }}</h1>
  <p id="verification-hint">{{ __('messages.verification_hint') }}</p>
  <form method="POST" action="{{ route('admin.verify.store') }}">
    @csrf
    <label for="code">{{ __('messages.verification_code') }}</label>
    <input type="text" id="code" name="code" maxlength="100" required autocomplete="one-time-code" dir="ltr" aria-describedby="verification-hint">
    @error('code')<p role="alert">{{ $message }}</p>@enderror
    <button type="submit">{{ __('messages.verify_continue') }}</button>
  </form>
  <a href="{{ route('admin.login') }}">{{ __('messages.sign_in') }}</a>
</main>
</body>
</html>
