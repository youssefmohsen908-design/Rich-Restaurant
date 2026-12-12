@extends('layouts.app')
@section('title', __('messages.review_login'))
@section('content')
<section class="section-wrap">
  <div class="form-card auth-card">
    <h1>{{ __('messages.review_login') }}</h1>
    @if ($locked)
      <p>{{ __('messages.change_now') }}</p>
      <form method="POST" action="{{ route('security.review.reset', $token) }}">
        @csrf
        <label>{{ __('messages.password') }}<input name="password" type="password" required autocomplete="new-password"></label>
        <label>{{ __('messages.confirm_password') }}<input name="password_confirmation" type="password" required autocomplete="new-password"></label>
        @error('password')<p role="alert">{{ $message }}</p>@enderror
        <button class="button button-dark">{{ __('messages.save') }}</button>
      </form>
    @else
      <p>{{ __('messages.was_this_you') }}</p>
      <form method="POST" action="{{ route('security.review.decide', $token) }}">
        @csrf
        <button class="button button-dark" name="decision" value="yes">{{ __('messages.was_me') }}</button>
        <button class="button" name="decision" value="no">{{ __('messages.was_not_me') }}</button>
      </form>
    @endif
  </div>
</section>
@endsection
