@extends('layouts.app')
@section('title', __('messages.verify_email'))
@section('content')
<section class="section-wrap">
  <div class="form-card auth-card">
    <h1>{{ __('messages.verify_email') }}</h1>
    <p>{{ __('messages.verification_hint') }}</p>
    <form method="POST" action="{{ $action }}">
      @csrf
      <label>{{ __('messages.verification_code') }}<input type="text" name="code" maxlength="100" required autocomplete="one-time-code" dir="ltr"></label>
      @error('code')<p role="alert">{{ $message }}</p>@enderror
      <button class="button button-dark" type="submit">{{ __('messages.verify_continue') }}</button>
    </form>
  </div>
</section>
@endsection
