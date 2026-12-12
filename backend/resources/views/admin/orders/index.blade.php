@extends('layouts.admin')
@section('title', __('الطلبات'))
@section('heading', __('الطلبات'))
@section('content')
<div class="pills">
  <a class="pill {{ request('status') ? '' : 'active' }}" href="{{ route('admin.orders.index') }}">{{ __('الكل') }}</a>
  @foreach(['pending','accepted','preparing','ready','completed','rejected','cancelled'] as $s)
    <a class="pill {{ request('status') === $s ? 'active' : '' }}" href="{{ route('admin.orders.index', ['status' => $s]) }}">{{ __('messages.status.'.$s) }} ({{ $statusCounts[$s] ?? 0 }})</a>
  @endforeach
</div>

<section class="card">
  <form class="filters" method="GET" action="{{ route('admin.orders.index') }}" style="margin-bottom:16px">
    @if(request('status'))<input type="hidden" name="status" value="{{ request('status') }}">@endif
    <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('بحث برقم الطلب أو اسم العميل أو الهاتف') }}" maxlength="100" style="flex:1;min-width:220px">
    <select name="payment_status" aria-label="{{ __('حالة الدفع') }}">
      <option value="">{{ __('كل حالات الدفع') }}</option>
      @foreach(['awaiting_review','pending_payment','paid','failed','refunded','rejected'] as $s)<option value="{{ $s }}" @selected(request('payment_status')===$s)>{{ __('messages.payment_status.'.$s) }}</option>@endforeach
    </select>
    <button class="btn" type="submit"><i class="fa-solid fa-magnifying-glass"></i> {{ __('بحث') }}</button>
  </form>

  <div class="table-wrap">
    <table class="t">
      <thead><tr><th>{{ __('رقم الطلب') }}</th><th>{{ __('العميل') }}</th><th>{{ __('الإجمالي') }}</th><th>{{ __('طريقة الدفع') }}</th><th>{{ __('حالة الطلب') }}</th><th>{{ __('حالة الدفع') }}</th><th></th></tr></thead>
      <tbody>
      @forelse($orders as $o)
        <tr>
          <td><b class="ltr">{{ $o->order_number }}</b><br><small class="muted">{{ $o->created_at->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</small></td>
          <td>{{ $o->customer_name }}<br><small class="muted ltr">{{ $o->phone }}</small></td>
          <td><b>{{ \App\Support\Money::adminFormat((float) $o->total) }}</b></td>
          <td>{{ __('messages.pm_'.$o->payment_method) }}@if($o->receipt_path) <i class="fa-solid fa-paperclip muted" title="{{ __('يوجد إيصال') }}"></i>@endif</td>
          <td><span class="badge b-{{ $o->status }}">{{ __('messages.status.'.$o->status) }}</span></td>
          <td><span class="badge b-{{ $o->payment_status }}">{{ __('messages.payment_status.'.$o->payment_status) }}</span></td>
          <td><a class="btn btn-ghost btn-sm" href="{{ route('admin.orders.show', $o) }}">{{ __('تفاصيل') }}</a></td>
        </tr>
      @empty
        <tr><td colspan="7" class="empty">{{ __('لا توجد طلبات مطابقة') }}.</td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
  {{ $orders->links('admin.partials.pager') }}
</section>
@endsection
