@extends('layouts.admin')
@section('title', __('شكوى'))
@section('heading', __('شكوى: ').\Illuminate\Support\Str::limit($complaint->subject, 40))
@section('top-actions')<a class="btn btn-ghost btn-sm" href="{{ route('admin.complaints.index') }}">← {{ __('الشكاوي') }}</a>@endsection
@section('content')
<div class="grid-2">
  <section class="card" style="display:grid;gap:16px;align-content:start">
    <div class="card-head" style="margin:0"><h2>{{ $complaint->subject }}</h2><span class="badge b-{{ $complaint->status }}">{{ __('messages.complaint_status.'.$complaint->status) }}</span></div>
    <dl class="kv">
      <dt>{{ __('العميل') }}</dt><dd>{{ $complaint->customer_name ?? $complaint->user?->name ?? __('عميل محذوف') }}</dd>
      @php($contactPhone = $complaint->phone ?? $complaint->user?->phone)
      @if($contactPhone)<dt>{{ __('الهاتف') }}</dt><dd class="ltr"><a href="tel:{{ preg_replace('/[^0-9+]/', '', $contactPhone) }}">{{ $contactPhone }}</a></dd>@endif
      <dt>{{ __('التاريخ') }}</dt><dd>{{ $complaint->created_at->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</dd>
    </dl>
    <div><div class="lbl" style="font-weight:700;margin-bottom:6px">{{ __('الرسالة') }}</div><div class="msg">{{ $complaint->message }}</div></div>
    @if($complaint->admin_reply)
      <div><div class="lbl" style="font-weight:700;margin-bottom:6px">{{ __('آخر رد (') }}{{ $complaint->repliedBy?->name ?? __('الإدارة') }} — {{ $complaint->replied_at?->timezone(config('app.timezone'))->format('d/m H:i') }})</div><div class="msg reply">{{ $complaint->admin_reply }}</div></div>
    @endif
  </section>

  <section class="card">
    <div class="card-head"><h2>{{ __('الرد والمتابعة') }}</h2></div>
    <form class="form" method="POST" action="{{ route('admin.complaints.update', $complaint) }}">
      @csrf @method('PUT')
      <div class="field">
        <label for="status">{{ __('الحالة') }}</label>
        <select id="status" name="status">
          @foreach(\App\Models\Complaint::STATUSES as $s)<option value="{{ $s }}" @selected(old('status', $complaint->status) === $s)>{{ __('messages.complaint_status.'.$s) }}</option>@endforeach
        </select>
      </div>
      <div class="field">
        <label for="admin_reply">{{ __('الرد على العميل') }}</label>
        <textarea id="admin_reply" name="admin_reply" maxlength="3000" placeholder="{{ __('اكتب ردك هنا…') }}">{{ old('admin_reply', $complaint->admin_reply) }}</textarea>
        <small>{{ __('يظهر الرد للعميل في صفحة «الشكاوي» بحسابه') }}.</small>
      </div>
      <button class="btn" type="submit"><i class="fa-solid fa-paper-plane"></i> {{ __('حفظ وإرسال الرد') }}</button>
    </form>
  </section>
</div>
@endsection
