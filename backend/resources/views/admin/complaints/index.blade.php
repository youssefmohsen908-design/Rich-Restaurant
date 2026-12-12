@extends('layouts.admin')
@section('title', __('الشكاوي'))
@section('heading', __('الشكاوي'))
@section('content')
<div class="pills">
  <a class="pill {{ request('status') ? '' : 'active' }}" href="{{ route('admin.complaints.index') }}">{{ __('الكل') }}</a>
  @foreach(\App\Models\Complaint::STATUSES as $s)
    <a class="pill {{ request('status') === $s ? 'active' : '' }}" href="{{ route('admin.complaints.index', ['status' => $s]) }}">{{ __('messages.complaint_status.'.$s) }} ({{ $counts[$s] ?? 0 }})</a>
  @endforeach
</div>
<section class="card">
  <div class="table-wrap">
    <table class="t">
      <thead><tr><th>{{ __('الموضوع') }}</th><th>{{ __('العميل') }}</th><th>{{ __('التاريخ') }}</th><th>{{ __('الحالة') }}</th><th>{{ __('الرد') }}</th><th></th></tr></thead>
      <tbody>
      @forelse($complaints as $c)
        <tr>
          <td><b>{{ \Illuminate\Support\Str::limit($c->subject, 60) }}</b><br><small class="muted">{{ \Illuminate\Support\Str::limit($c->message, 70) }}</small></td>
          <td>{{ $c->customer_name ?? $c->user?->name ?? __('عميل محذوف') }}</td>
          <td>{{ $c->created_at->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</td>
          <td><span class="badge b-{{ $c->status }}">{{ __('messages.complaint_status.'.$c->status) }}</span></td>
          <td>{!! $c->admin_reply ? '<i class="fa-solid fa-check" style="color:var(--ok)"></i>' : '<span class="muted">—</span>' !!}</td>
          <td><a class="btn btn-ghost btn-sm" href="{{ route('admin.complaints.show', $c) }}">{{ __('فتح') }}</a></td>
        </tr>
      @empty
        <tr><td colspan="6" class="empty">{{ __('لا توجد شكاوي') }}.</td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
  {{ $complaints->links('admin.partials.pager') }}
</section>
@endsection
