@extends('layouts.app')
@section('title', $order->order_number.' · Rich')
@section('content')
@php($steps = ['pending','accepted','preparing','ready','completed'])
@php($current = array_search($order->status, $steps, true))
<section class="page-heading">
  <span class="eyebrow">{{ __('messages.order_received') }}</span>
  <h1>{{ $order->order_number }}</h1>
  <p>
    <span class="badge badge-{{ $order->status }}">{{ __('messages.status.'.$order->status) }}</span>
    <span class="badge badge-pay-{{ $order->payment_status }}">{{ __('messages.payment_status.'.$order->payment_status) }}</span>
  </p>
</section>
<section class="section-wrap checkout-grid">
  <div class="form-card">
    @if(in_array($order->status, ['rejected','cancelled'], true))
      <p class="alert alert-error">{{ __('messages.status.'.$order->status) }}</p>
    @else
      <ol class="timeline" aria-label="{{ __('messages.order_progress') }}">
        @foreach($steps as $i => $step)
          <li class="{{ $current !== false && $i <= $current ? 'done' : '' }}">{{ __('messages.status.'.$step) }}</li>
        @endforeach
      </ol>
    @endif
    <p class="muted">{{ __('messages.placed_on') }} {{ $order->created_at->timezone(config('app.timezone'))->format('d M Y, H:i') }}</p>

    @if($order->payment_method === 'card')
      @if($order->payment_status === 'paid')
        <p class="alert alert-success" role="status">{{ __('messages.pay_thanks') }}</p>
      @elseif($order->status === 'pending' && in_array($order->payment_status, ['pending_payment','failed'], true))
        <div class="pay-panel">
          <h2>{{ __('messages.pay_card_title') }}</h2>
          <div><span class="muted">{{ __('messages.pay_amount_due') }}</span><div class="pay-amount">{{ number_format($order->total, 2) }} AED</div></div>
          @if($order->payment_status === 'failed')<p class="alert alert-error" role="alert">{{ __('messages.pay_failed') }}</p>@endif
          <p class="muted">{{ __('messages.pay_secure_note') }}</p>
          @error('payment')<p role="alert" class="alert alert-error">{{ $message }}</p>@enderror
          @if($order->paymob_intention_reserved_at || ($order->paymob_order_id && ! $order->paymob_intention_at?->gt(now()->subMinutes(50))))
            <p role="status">{{ __('messages.payment_in_progress') }}</p>
          @else
            <form method="POST" action="{{ route('orders.pay', $order) }}">@csrf
              <button class="button button-dark" type="submit"><i class="fa-regular fa-credit-card" aria-hidden="true"></i> {{ __('messages.pay_now') }}</button>
            </form>
          @endif
        </div>
        @if($order->payment_status === 'pending_payment' && $order->paymob_intention_at && $order->paymob_intention_at->gt(now()->subMinutes(10)))
          <p class="muted" role="status" data-autorefresh="8000"><i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i> {{ __('messages.pay_processing') }}</p>
          
        @endif
      @elseif($order->status === 'cancelled')
        <p class="alert alert-error" role="alert">{{ __('messages.pay_cancelled') }}</p>
      @endif
    @endif
  </div>
  <aside class="summary-card">
    <h2>{{ __('messages.order_summary') }}</h2>
    @foreach($order->items as $item)
      <div class="summary-row"><span>{{ $item->quantity }} × {{ $item->display_name }}</span><strong>{{ \App\Support\Money::amount((float) ($item->unit_price * $item->quantity)) }}</strong></div>
    @endforeach
    <div class="summary-row total"><span>{{ __('messages.total') }}</span><strong>{{ \App\Support\Money::format((float) $order->total) }}</strong></div>
    <p class="muted">{{ __('messages.payment_method') }}: {{ __('messages.pm_'.$order->payment_method) }}</p>
  </aside>
</section>
@endsection
