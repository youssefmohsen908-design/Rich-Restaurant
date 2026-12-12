@extends('layouts.app')
@section('title', __('messages.profile').' · Rich')
@section('content')
<section class="page-heading">
  <span class="eyebrow">{{ __('messages.account') }}</span>
  <h1>{{ __('messages.profile') }}</h1>
  <p dir="ltr">{{ $user->phone }}</p>
</section>
<section class="section-wrap account-grid">
  <form class="form-card" method="POST" action="{{ route('profile.update') }}">
    @csrf @method('PATCH')
    <h2>{{ __('messages.edit_profile') }}</h2>
    <label>{{ __('messages.name') }}<input name="name" value="{{ old('name', $user->name) }}" required maxlength="120"></label>
    <label>{{ __('messages.phone') }}<input name="phone" type="tel" inputmode="tel" dir="ltr" class="ltr-input" value="{{ old('phone', $user->phone) }}" maxlength="30"></label>
    <label>{{ __('messages.country') }}
      <select name="country" required>
        @foreach(\App\Support\Money::countries() as $code => $info)
          <option value="{{ $code }}" @selected(old('country', $user->country ?: \App\Support\Money::current()) === $code)>{{ app()->getLocale() === 'ar' ? $info['name_ar'] : $info['name_en'] }} ({{ $info['currency'] }})</option>
        @endforeach
      </select>
      <small class="muted">{{ __('messages.country_hint') }}</small>
    </label>
    <label>{{ __('messages.address') }}<textarea name="address" maxlength="500">{{ old('address', $user->address) }}</textarea></label>
    <button class="button button-dark" type="submit">{{ __('messages.save_profile') }}</button>
  </form>

  <div class="form-card">
    <h2>{{ __('messages.shortcuts') }}</h2>
    @unless($user->isStaff())<a class="reset-link" href="{{ route('profile.email.edit') }}">{{ __('messages.add_verification_email') }}</a>@endunless
    <a class="reset-link" href="{{ route('profile.orders') }}"><i class="fa-solid fa-receipt" aria-hidden="true"></i> {{ __('messages.track_orders') }}</a>
    <a class="reset-link" href="{{ route('complaints.index') }}"><i class="fa-solid fa-comment-dots" aria-hidden="true"></i> {{ __('messages.complaints') }}</a>
  </div>

  <form class="form-card danger-zone" method="POST" action="{{ route('profile.destroy') }}">
    @csrf @method('DELETE')
    <h2>{{ __('messages.delete_account') }}</h2>
    <p class="muted">{{ __('messages.delete_account_warning') }}</p>
    <label>{{ __('messages.confirm_password') }}<input type="password" name="password" required autocomplete="current-password"></label>
    <button class="button button-danger" type="submit">{{ __('messages.delete_account') }}</button>
  </form>
</section>
@endsection
