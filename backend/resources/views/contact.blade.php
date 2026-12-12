@extends('layouts.app')
@section('title', __('messages.contact').' · Rich')
@section('content')
<section class="page-heading">
  <span class="eyebrow">{{ __('messages.contact_eyebrow') }}</span>
  <h1>{{ __('messages.contact') }}</h1>
  <p>{{ __('messages.contact_intro') }}</p>
</section>
<section class="section-wrap contact-layout">
  <div class="form-card">
    @if(session('contact_success'))
      <div class="contact-success" role="status" aria-live="polite">
        <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
        <h2>{{ __('messages.contact_success_title') }}</h2>
        <p>{{ __('messages.contact_success') }}</p>
      </div>
    @else
      <form method="POST" action="{{ route('contact.store') }}" class="contact-form">
        @csrf
        @include('partials.human-check')
        <label for="contact-name">{{ __('messages.name') }}<input id="contact-name" name="name" required maxlength="120" autocomplete="name" value="{{ old('name', auth()->user()?->name) }}"></label>
        <label for="contact-phone">{{ __('messages.phone') }}<input id="contact-phone" name="phone" type="tel" required maxlength="30" autocomplete="tel" inputmode="tel" dir="ltr" class="ltr-input" value="{{ old('phone', auth()->user()?->phone) }}"></label>
        <label for="contact-message">{{ __('messages.complaint_message') }}<textarea id="contact-message" name="message" required minlength="5" maxlength="3000" rows="6">{{ old('message') }}</textarea></label>
        <button class="button button-dark" type="submit">{{ __('messages.send_message') }} <i class="fa-solid fa-paper-plane" aria-hidden="true"></i></button>
      </form>
    @endif
  </div>
  <aside class="form-card contact-details">
    @php $c = config('rich.contact'); @endphp
    <h2>{{ __('messages.contact_details') }}</h2>
    @if(!empty($c['phone']))<p><i class="fa-solid fa-phone" aria-hidden="true"></i> <a href="tel:{{ preg_replace('/[^0-9+]/', '', $c['phone']) }}">{{ $c['phone'] }}</a></p>@endif
    @if(!empty($c['whatsapp']))<p><i class="fa-brands fa-whatsapp" aria-hidden="true"></i> {{ $c['whatsapp'] }}</p>@endif
    @if(!empty($c['email']))<p><i class="fa-solid fa-envelope" aria-hidden="true"></i> <a href="mailto:{{ $c['email'] }}">{{ $c['email'] }}</a></p>@endif
    @if(config('rich.opening_hours'))<p><i class="fa-solid fa-clock" aria-hidden="true"></i> {{ __('messages.opening_hours') }}: {{ config('rich.opening_hours') }}</p>@endif
    @if(!empty($c['address']))<p><i class="fa-solid fa-location-dot" aria-hidden="true"></i> {{ $c['address'] }}</p>@endif
  </aside>
</section>
@endsection
