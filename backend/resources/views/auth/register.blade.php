@extends('layouts.app')
@section('title', __('messages.create_account').' · Rich')
@section('content')
<section class="section-wrap">
  <div class="form-card auth-card">
    <span class="eyebrow">Rich</span>
    <h1>{{ __('messages.create_account') }}</h1>
    <form method="POST" action="{{ route('register') }}">
      @csrf
      @include('partials.human-check')
      <label>{{ __('messages.name') }}<input name="name" required maxlength="120" autocomplete="name" value="{{ old('name') }}"></label>
      <label>{{ __('messages.email') }}<input name="email" type="email" required maxlength="254" autocomplete="email" dir="ltr" value="{{ old('email') }}"></label>
      <label>{{ __('messages.phone') }}<input type="tel" name="phone" required maxlength="30" inputmode="tel" autocomplete="tel" dir="ltr" class="ltr-input" value="{{ old('phone') }}"></label>
      <label>{{ __('messages.address') }}<textarea name="address" required maxlength="500" autocomplete="street-address">{{ old('address') }}</textarea></label>
      <label>{{ __('messages.password') }}<input type="password" name="password" required autocomplete="new-password"><small class="muted">{{ __('messages.password_hint') }}</small></label>
      <label>{{ __('messages.confirm_password') }}<input type="password" name="password_confirmation" required autocomplete="new-password"></label>
      <button class="button button-dark" type="submit">{{ __('messages.create_account') }}</button>
    </form>
    <p class="muted">{{ __('messages.have_account') }} <a href="{{ route('login') }}">{{ __('messages.sign_in') }}</a></p>
  </div>
</section>
@endsection
