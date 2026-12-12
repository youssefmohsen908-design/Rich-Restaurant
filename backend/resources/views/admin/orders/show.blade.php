@extends('layouts.admin')
@section('title', $order->order_number)
@section('heading', __('طلب ').$order->order_number)
@section('top-actions')<a class="btn btn-ghost btn-sm" href="{{ route('admin.orders.index') }}">← {{ __('كل الطلبات') }}</a>@endsection
@section('content')
@php($u = auth()->user())
<div class="grid-2">
  <div style="display:grid;gap:22px;align-content:start">
    <section class="card">
      <div class="card-head"><h2>{{ __('بيانات الطلب') }}</h2>
        <span><span class="badge b-{{ $order->status }}">{{ __('messages.status.'.$order->status) }}</span> <span class="badge b-{{ $order->payment_status }}">{{ __('messages.payment_status.'.$order->payment_status) }}</span></span>
      </div>
      <dl class="kv">
        <dt>{{ __('العميل') }}</dt><dd>{{ $order->customer_name }}</dd>
        <dt>{{ __('الهاتف') }}</dt><dd class="ltr"><a href="tel:{{ preg_replace('/[^0-9+]/', '', $order->phone) }}">{{ $order->phone }}</a></dd>
        <dt>{{ __('العنوان') }}</dt><dd>{{ $order->address }}</dd>
        <dt>{{ __('طريقة الدفع') }}</dt><dd>{{ __('messages.pm_'.$order->payment_method) }}</dd>
        <dt>{{ __('تاريخ الطلب') }}</dt><dd>{{ $order->created_at->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</dd>
        @if($order->paid_at)<dt>{{ __('تاريخ الدفع') }}</dt><dd>{{ $order->paid_at->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</dd>@endif
        @if($order->paymob_transaction_id)<dt>{{ __('رقم معاملة') }} Paymob</dt><dd class="ltr">{{ $order->paymob_transaction_id }}</dd>@endif
        @if($order->receipt_path && $u->hasPermission('receipts.view'))
          <dt>{{ __('إيصال التحويل') }}</dt><dd><a class="btn btn-ghost btn-sm" href="{{ route('admin.orders.receipt', $order) }}" target="_blank" rel="noopener"><i class="fa-solid fa-file-invoice"></i> {{ __('عرض الإيصال') }}</a></dd>
        @endif
      </dl>
    </section>

    <section class="card">
      <div class="card-head"><h2>{{ __('الأصناف') }}</h2></div>
      <div class="table-wrap"><table class="t" style="min-width:0">
        <thead><tr><th>{{ __('الصنف') }}</th><th>{{ __('السعر') }}</th><th>{{ __('الكمية') }}</th><th>{{ __('المجموع') }}</th></tr></thead>
        <tbody>
        @foreach($order->items as $item)
          <tr><td>{{ $item->product_name }}</td><td>{{ \App\Support\Money::adminFormat((float) $item->unit_price) }}</td><td>{{ $item->quantity }}</td><td>{{ \App\Support\Money::adminFormat((float) ($item->unit_price * $item->quantity)) }}</td></tr>
        @endforeach
          <tr><td colspan="3"><b>{{ __('الإجمالي') }}</b></td><td><b>{{ \App\Support\Money::adminFormat((float) $order->total) }}</b></td></tr>
        </tbody>
      </table></div>
    </section>
  </div>

  <div style="display:grid;gap:22px;align-content:start">
    @if($u->hasPermission('orders.update'))
    <section class="card">
      <div class="card-head"><h2>{{ __('تحديث الطلب') }}</h2></div>
      <form class="form" method="POST" action="{{ route('admin.orders.status', $order) }}">
        @csrf @method('PATCH')
        <div class="field">
          <label for="status">{{ __('حالة الطلب') }}</label>
          <select id="status" name="status">
            @foreach(array_merge([$order->status], $order->allowedTransitions()) as $s)
              <option value="{{ $s }}" @selected($order->status === $s)>{{ __('messages.status.'.$s) }}</option>
            @endforeach
          </select>
          @if(! $order->allowedTransitions())<small>{{ __('هذا الطلب في حالة نهائية ولا يمكن تغييرها') }}.</small>@endif
        </div>
        <div class="field">
          <label for="payment_status">{{ __('حالة الدفع') }}</label>
          <select id="payment_status" name="payment_status" @disabled(!$u->hasPermission('payments.verify') || $order->payment_status === 'paid' || $order->payment_method === 'card')>
            @foreach(array_unique(array_merge([$order->payment_status], ['awaiting_review','paid','rejected'])) as $s)
              <option value="{{ $s }}" @selected($order->payment_status === $s)>{{ __('messages.payment_status.'.$s) }}</option>
            @endforeach
          </select>
          @if(!$u->hasPermission('payments.verify'))<small>{{ __('اعتماد الدفع متاح للمدير فقط') }}.</small>@elseif($order->payment_method === 'card')<small>{{ __('الدفع بالبطاقة يُحدَّث تلقائياً من') }} Paymob {{ __('ولا يُغيَّر يدوياً') }}.</small>@elseif($order->payment_status === 'paid')<small>{{ __('تم اعتماد الدفع ولا يمكن تغييره') }}.</small>@endif
        </div>
        <div class="field"><label for="note">{{ __('ملاحظة (اختياري)') }}</label><input id="note" name="note" maxlength="500" placeholder="{{ __('تظهر في سجل الطلب') }}"></div>
        <button class="btn" type="submit"><i class="fa-solid fa-floppy-disk"></i> {{ __('حفظ') }}</button>
      </form>
    </section>
    @endif

    <section class="card">
      <div class="card-head"><h2>{{ __('سجل الطلب') }}</h2></div>
      <ul class="tl">
        @foreach($order->histories as $h)
          <li>
            <b>{{ $h->type === 'status' ? __('الحالة') : __('الدفع') }}:</b>
            @if($h->from_value){{ $h->type === 'status' ? __('messages.status.'.$h->from_value) : __('messages.payment_status.'.$h->from_value) }} ←@endif
            {{ $h->type === 'status' ? __('messages.status.'.$h->to_value) : __('messages.payment_status.'.$h->to_value) }}
            <small>{{ $h->created_at->timezone(config('app.timezone'))->format('d/m H:i') }} · {{ $h->user?->name ?? __('النظام') }}</small>
            @if($h->note)<small>«{{ $h->note }}»</small>@endif
          </li>
        @endforeach
      </ul>
    </section>
  </div>
</div>
@endsection
