@extends('layouts.app')
@section('title', __('messages.cart').' · Rich')
@section('content')
@php($orderable = $lines->where('available', true)->isNotEmpty())
<section class="page-heading">
  <span class="eyebrow">{{ __('messages.your_order') }}</span>
  <h1>{{ __('messages.cart') }}</h1>
</section>
<section class="section-wrap cart-list">
  @if($lines->contains('available', false))
    <div class="alert alert-warning" role="alert"><i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i><span>{{ __('messages.cart_unavailable_note') }}</span></div>
  @endif

  @forelse($lines as $line)
    @php($product = $line['product'])
    <div class="cart-row {{ $line['available'] ? '' : 'is-unavailable' }}">
      <a class="cart-thumb" href="{{ route('menu.item', $product) }}" tabindex="-1" aria-hidden="true">
        <span class="placeholder-mark">RICH</span>
        @if($product->image_url)<img src="{{ $product->image_url }}" alt="" width="72" height="72" loading="lazy" decoding="async">@endif
      </a>
      <div class="cart-info">
        <h3><a href="{{ route('menu.item', $product) }}">{{ $product->display_name }}</a></h3>
        <span class="muted">{{ \App\Support\Money::format((float) $product->price) }}</span>
        @unless($line['available'])<span class="badge badge-rejected">{{ __('messages.unavailable_now') }}</span>@endunless
      </div>
      @if($line['available'])
        <form class="qty-form" method="POST" action="{{ route('cart.update', $product) }}" data-qty-form>
          @csrf @method('PATCH')
          <label class="visually-hidden" for="qty-{{ $product->id }}">{{ __('messages.qty') }}</label>
          <div class="stepper">
            <button type="button" data-step="-1" aria-label="{{ __('messages.qty_decrease') }}"><i class="fa-solid fa-minus" aria-hidden="true"></i></button>
            <input id="qty-{{ $product->id }}" type="number" name="quantity" min="1" max="50" inputmode="numeric" value="{{ $line['quantity'] }}">
            <button type="button" data-step="1" aria-label="{{ __('messages.qty_increase') }}"><i class="fa-solid fa-plus" aria-hidden="true"></i></button>
          </div>
          <button class="text-button" type="submit">{{ __('messages.update') }}</button>
        </form>
        <strong class="line-total">{{ \App\Support\Money::amount((float) ($product->price * $line['quantity'])) }}</strong>
      @endif
      <form class="remove-form" method="POST" action="{{ route('cart.remove', $product) }}">
        @csrf @method('DELETE')
        <button class="text-button danger" type="submit" aria-label="{{ __('messages.remove') }}: {{ $product->display_name }}"><i class="fa-regular fa-trash-can" aria-hidden="true"></i> <span>{{ __('messages.remove') }}</span></button>
      </form>
    </div>
  @empty
    <div class="empty-state">
      <i class="fa-solid fa-bag-shopping empty-icon" aria-hidden="true"></i>
      <p>{{ __('messages.cart_empty') }}</p>
      <a class="button button-dark" href="{{ route('menu') }}">{{ __('messages.continue_shopping') }}</a>
    </div>
  @endforelse

  @if($orderable)
    <div class="cart-summary">
      <div class="summary-row"><span>{{ __('messages.subtotal') }}</span><strong>{{ \App\Support\Money::format((float) $subtotal) }}</strong></div>
      @if($deliveryFee > 0 || config('rich.delivery.fee') > 0)
        <div class="summary-row"><span>{{ __('messages.delivery_fee') }}</span><strong>{{ $deliveryFee > 0 ? \App\Support\Money::format((float) $deliveryFee) : __('messages.free') }}</strong></div>
      @endif
      <div class="summary-row total"><span>{{ __('messages.total') }}</span><strong>{{ \App\Support\Money::format((float) ($subtotal + $deliveryFee)) }}</strong></div>
      @if(\App\Support\Money::isForeign())<small class="muted">{{ __('messages.charged_in_aed', ['amount' => number_format($subtotal + $deliveryFee, 2)]) }}</small>@endif
      @guest<small class="muted"><i class="fa-regular fa-circle-user" aria-hidden="true"></i> {{ __('messages.cart_login_hint') }}</small>@endguest
    </div>
    <div class="cart-actions">
      <a class="reset-link" href="{{ route('menu') }}"><i class="fa-solid fa-arrow-left flip-rtl" aria-hidden="true"></i> {{ __('messages.continue_shopping') }}</a>
      <a class="button button-dark" href="{{ route('checkout') }}">{{ __('messages.checkout') }} <i class="fa-solid fa-arrow-right flip-rtl" aria-hidden="true"></i></a>
    </div>
  @endif
</section>
@endsection
