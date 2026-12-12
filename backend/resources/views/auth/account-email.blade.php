@extends($admin ? 'layouts.admin' : 'layouts.app')
@section('title', __('messages.add_verification_email'))
@section('heading', __('messages.add_verification_email'))
@section('content')
<section class="section-wrap">
  <div class="form-card auth-card">
    @unless($admin)<h1>{{ __('messages.add_verification_email') }}</h1>@endunless
    @if (session('success'))<p role="status">{{ session('success') }}</p>@endif
    @if ($errors->any())<ul role="alert">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>@endif
    @if (session('new_email'))
      <p>{{ __('messages.verification_hint') }}</p>
      <form method="POST" action="{{ route($prefix.'.confirm') }}">
        @csrf
        <label>{{ __('messages.verification_code') }}<input type="text" name="code" required maxlength="100" autocomplete="one-time-code" dir="ltr"></label>
        <button class="button button-dark">{{ __('messages.verify_continue') }}</button>
      </form>
    @else
      <form method="POST" action="{{ route($prefix.'.issue') }}">
        @csrf
        <label>{{ __('messages.email') }}<input name="email" type="email" required maxlength="254" autocomplete="email" value="{{ old('email', auth()->user()->email) }}"></label>
        <label>{{ __('messages.password') }}<input name="current_password" type="password" required autocomplete="current-password"></label>
        @if ($admin)<label>{{ __('messages.authenticator_code') }}<input type="text" name="totp" required maxlength="6" inputmode="numeric" autocomplete="one-time-code"></label>@endif
        <button class="button button-dark">{{ __('messages.send_verification_code') }}</button>
      </form>
    @endif
  </div>
</section>
@endsection
