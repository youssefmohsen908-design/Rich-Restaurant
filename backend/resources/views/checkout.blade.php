@extends('layouts.app')
@section('title', __('messages.checkout').' · Rich')
@section('content')
@php($receiptMethods = config('rich.receipt_required_methods', []))
<section class="page-heading">
  <span class="eyebrow">{{ __('messages.checkout') }}</span>
  <h1>{{ __('messages.checkout') }}</h1>
  <p>{{ __('messages.checkout_intro') }}</p>
</section>
<section class="section-wrap checkout-grid">
  <form class="form-card" method="POST" action="{{ route('orders.store') }}" enctype="multipart/form-data" data-checkout data-receipt-methods="{{ implode(',', $receiptMethods) }}" data-loading-text="{{ __('messages.submitting_order') }}">
    @csrf
    <input type="hidden" name="idempotency_key" value="{{ old('idempotency_key', (string) \Illuminate\Support\Str::uuid()) }}">
    <label>{{ __('messages.name') }}
      <input name="name" required maxlength="120" autocomplete="name" value="{{ old('name', auth()->user()->name) }}">
    </label>
    <label>{{ __('messages.phone') }}
      <input name="phone" type="tel" required maxlength="30" inputmode="tel" autocomplete="tel" dir="ltr" class="ltr-input" value="{{ old('phone', auth()->user()->phone) }}">
    </label>
    <label>{{ __('messages.address') }}
      <textarea name="address" required maxlength="500" autocomplete="street-address">{{ old('address', auth()->user()->address) }}</textarea>
    </label>

    <fieldset class="pay-options">
      <legend>{{ __('messages.payment_method') }}</legend>
      @php($selectedMethod = old('payment_method', $paymentMethods->first()?->code))
      @foreach($paymentMethods as $pm)
        @php($hintKey = 'messages.pm_'.$pm->code.'_hint')
        <label class="pay-option">
          <input type="radio" name="payment_method" value="{{ $pm->code }}" required @checked($selectedMethod === $pm->code)>
          <span class="pay-option-body">
            <strong>{{ __('messages.pm_'.$pm->code) }}</strong>
            @if(\Illuminate\Support\Facades\Lang::has($hintKey))<small>{{ __($hintKey) }}</small>@endif
          </span>
        </label>
      @endforeach
    </fieldset>

    @foreach($paymentMethods as $pm)
      @if($pm->account_name || $pm->account_number || $pm->instructions)
        <div class="payment-details" data-method="{{ $pm->code }}" @if($selectedMethod !== $pm->code) hidden @endif>
          @if($pm->account_name)<p><strong>{{ $pm->account_name }}</strong></p>@endif
          @if($pm->account_number)<p dir="ltr" class="payment-account">{{ $pm->account_number }}</p>@endif
          @if($pm->instructions)<p class="muted">{{ $pm->instructions }}</p>@endif
        </div>
      @endif
    @endforeach
    <div class="payment-details" data-method="card" @if($selectedMethod !== 'card') hidden @endif><p class="muted">{{ __('messages.card_checkout_note') }}</p></div>

    <label id="receipt-field" @unless(in_array($selectedMethod, $receiptMethods, true)) hidden @endunless>{{ __('messages.receipt') }} <span class="req">{{ __('messages.required_badge') }}</span>
      <input type="file" name="receipt" accept="image/jpeg,image/png,image/webp,application/pdf" data-max-mb="5" data-accept="jpg,jpeg,png,webp,pdf">
      <small class="muted">{{ __('messages.receipt_hint') }}</small>
      <small class="field-error" data-file-error role="alert" hidden></small>
    </label>
    <p class="muted">{{ __('messages.payment_note') }}</p>
    <button class="button button-dark" type="submit">{{ __('messages.submit_order') }} <i class="fa-solid fa-check" aria-hidden="true"></i></button>
  </form>

  <aside class="summary-card" aria-labelledby="summary-title">
    <h2 id="summary-title">{{ __('messages.order_summary') }}</h2>
    @foreach($items as $row)
      <div class="summary-row summary-item">
        <span class="summary-thumb" aria-hidden="true">
          <span class="placeholder-mark">R</span>
          @if($row['product']->image_url)<img src="{{ $row['product']->image_url }}" alt="" width="44" height="44" loading="lazy" decoding="async">@endif
        </span>
        <span class="summary-name">{{ $row['quantity'] }} × {{ $row['product']->display_name }}</span>
        <strong>{{ \App\Support\Money::amount((float) ($row['product']->price * $row['quantity'])) }}</strong>
      </div>
    @endforeach
    <div class="summary-row"><span>{{ __('messages.subtotal') }}</span><strong>{{ \App\Support\Money::amount((float) $subtotal) }}</strong></div>
    @if($deliveryFee > 0 || config('rich.delivery.fee') > 0)
      <div class="summary-row"><span>{{ __('messages.delivery_fee') }}</span><strong>{{ $deliveryFee > 0 ? \App\Support\Money::amount((float) $deliveryFee) : __('messages.free') }}</strong></div>
    @endif
    @if(config('rich.delivery.areas'))<p class="muted small">{{ __('messages.delivery_areas') }}: {{ config('rich.delivery.areas') }}</p>@endif
    <div class="summary-row total">
      <span>{{ __('messages.total') }}</span>
      <strong>{{ \App\Support\Money::format((float) $total) }}</strong>
      @if(\App\Support\Money::isForeign())<small class="muted">{{ __('messages.charged_in_aed', ['amount' => number_format($total, 2)]) }}</small>@endif
    </div>
    <a class="reset-link" href="{{ route('cart') }}"><i class="fa-solid fa-pen" aria-hidden="true"></i> {{ __('messages.edit_cart') }}</a>
  </aside>
</section>
@endsection
