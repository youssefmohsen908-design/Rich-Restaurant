@extends('layouts.admin')
@section('title', __('الرئيسية'))
@section('heading', __('الرئيسية'))
@section('content')
@php($u = auth()->user())
<div class="stats">
  <div class="stat"><div class="ico ico-brand"><i class="fa-solid fa-receipt"></i></div><div><strong>{{ number_format($ordersCount) }}</strong><span>{{ __('إجمالي الطلبات (') }}{{ $todayOrders }} {{ __('اليوم)') }}</span></div></div>
  <div class="stat"><div class="ico ico-warn"><i class="fa-solid fa-hourglass-half"></i></div><div><strong>{{ number_format($pendingOrders) }}</strong><span>{{ __('طلبات بانتظار المراجعة') }}</span></div></div>
  <div class="stat"><div class="ico ico-ok"><i class="fa-solid fa-sack-dollar"></i></div><div><strong>{{ \App\Support\Money::adminFormat((float) $revenue) }}</strong><span>{{ __('الإيرادات المدفوعة (دولار)') }}</span></div></div>
  <div class="stat"><div class="ico ico-info"><i class="fa-solid fa-tags"></i></div><div><strong>{{ number_format($productsCount) }}</strong><span>{{ __('الأصناف') }}</span></div></div>
  <div class="stat"><div class="ico ico-info"><i class="fa-solid fa-users"></i></div><div><strong>{{ number_format($customersCount) }}</strong><span>{{ __('العملاء') }}</span></div></div>
  <div class="stat"><div class="ico ico-bad"><i class="fa-solid fa-comment-dots"></i></div><div><strong>{{ number_format($openComplaints) }}</strong><span>{{ __('شكاوي مفتوحة') }}</span></div></div>
</div>

<div class="grid-2">
  <section class="card">
    <div class="card-head"><h2>{{ __('الطلبات خلال آخر 7 أيام') }}</h2></div>
    <div class="chart" role="img" aria-label="{{ __('عدد الطلبات خلال آخر 7 أيام') }}">
      @foreach($chart as $d)
        <div class="bar-col" title="{{ $d['date'] }} — {{ $d['orders'] }} {{ __('طلب') }} — {{ __('مدفوع') }}: {{ \App\Support\Money::adminFormat((float) $d['revenue']) }}">
          <div class="bar-track"><div class="bar" style="height: {{ max(2, round($d['orders'] / $chartMax * 100)) }}%"></div></div>
          <b>{{ $d['orders'] }}</b><small>{{ $d['label'] }}</small>
        </div>
      @endforeach
    </div>
  </section>

  <section class="card">
    <div class="card-head"><h2>{{ __('حالات الطلبات') }}</h2></div>
    <div class="pills" style="flex-direction:column;align-items:stretch">
      @foreach(['pending','accepted','preparing','ready','completed','rejected','cancelled'] as $s)
        <a class="pill" style="display:flex;justify-content:space-between" href="{{ route('admin.orders.index', ['status' => $s]) }}">
          <span>{{ __('messages.status.'.$s) }}</span><b>{{ $statusCounts[$s] ?? 0 }}</b>
        </a>
      @endforeach
    </div>
  </section>
</div>

<section class="card">
  <div class="card-head"><h2>{{ __('أحدث الطلبات') }}</h2><a class="btn btn-ghost btn-sm" href="{{ route('admin.orders.index') }}">{{ __('عرض الكل') }}</a></div>
  <div class="table-wrap">
    <table class="t">
      <thead><tr><th>{{ __('رقم الطلب') }}</th><th>{{ __('العميل') }}</th><th>{{ __('الإجمالي') }}</th><th>{{ __('الحالة') }}</th><th>{{ __('الدفع') }}</th><th></th></tr></thead>
      <tbody>
      @forelse($latestOrders as $o)
        <tr>
          <td><b class="ltr">{{ $o->order_number }}</b><br><small class="muted">{{ $o->created_at->timezone(config('app.timezone'))->format('d/m H:i') }}</small></td>
          <td>{{ $o->customer_name }}<br><small class="muted ltr">{{ $o->phone }}</small></td>
          <td><b>{{ \App\Support\Money::adminFormat((float) $o->total) }}</b></td>
          <td><span class="badge b-{{ $o->status }}">{{ __('messages.status.'.$o->status) }}</span></td>
          <td><span class="badge b-{{ $o->payment_status }}">{{ __('messages.payment_status.'.$o->payment_status) }}</span></td>
          <td><a class="btn btn-ghost btn-sm" href="{{ route('admin.orders.show', $o) }}">{{ __('فتح') }}</a></td>
        </tr>
      @empty
        <tr><td colspan="6" class="empty">{{ __('لا توجد طلبات بعد') }}.</td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
</section>

<div class="grid-2e">
  @if($u->hasPermission('complaints.manage'))
  <section class="card">
    <div class="card-head"><h2>{{ __('شكاوي تحتاج متابعة') }}</h2><a class="btn btn-ghost btn-sm" href="{{ route('admin.complaints.index') }}">{{ __('عرض الكل') }}</a></div>
    @forelse($latestComplaints as $c)
      <a href="{{ route('admin.complaints.show', $c) }}" style="display:block;padding:10px 0;border-bottom:1px solid var(--line)">
        <b>{{ \Illuminate\Support\Str::limit($c->subject, 50) }}</b> <span class="badge b-{{ $c->status }}">{{ __('messages.complaint_status.'.$c->status) }}</span><br>
        <small class="muted">{{ $c->user?->name ?? __('عميل محذوف') }} · {{ $c->created_at->diffForHumans() }}</small>
      </a>
    @empty
      <p class="empty">{{ __('لا توجد شكاوي مفتوحة') }} 🎉</p>
    @endforelse
  </section>
  @endif

  @if($u->hasPermission('products.manage'))
  <section class="card">
    <div class="card-head"><h2>{{ __('مخزون منخفض') }}</h2><a class="btn btn-ghost btn-sm" href="{{ route('admin.products.index') }}">{{ __('الأصناف') }}</a></div>
    @forelse($lowStock as $p)
      <a href="{{ route('admin.products.edit', $p) }}" style="display:flex;justify-content:space-between;padding:10px 0;border-bottom:1px solid var(--line)">
        <span>{{ $p->name }}</span><span class="badge {{ $p->stock_quantity === 0 ? 'b-bad' : 'b-warn' }}">{{ $p->stock_quantity }} {{ __('متبقي') }}</span>
      </a>
    @empty
      <p class="empty">{{ __('لا توجد أصناف بمخزون منخفض') }}.</p>
    @endforelse
  </section>
  @endif
</div>
@endsection
