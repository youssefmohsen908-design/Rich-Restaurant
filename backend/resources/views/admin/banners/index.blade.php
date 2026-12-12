@extends('layouts.admin')
@section('title', __('البانرات'))
@section('heading', __('البانرات'))
@section('top-actions')<a class="btn btn-sm" href="{{ route('admin.banners.create') }}"><i class="fa-solid fa-plus"></i> {{ __('بانر جديد') }}</a>@endsection
@section('content')
<p class="muted">{{ __('أول 3 بانرات مفعّلة (حسب الترتيب) تظهر في السلايدر الرئيسي، ويتبدل العرض تلقائياً كل 5 ثوانٍ. عدّل الصورة والعنوان والوصف والترتيب من زر تعديل') }}.</p>
@if($banners->isEmpty())
  <section class="card empty"><p>{{ __('لا توجد بانرات بعد') }}.</p><a class="btn" href="{{ route('admin.banners.create') }}"><i class="fa-solid fa-plus"></i> {{ __('أضف أول بانر') }}</a></section>
@else
<div class="banner-grid">
  @foreach($banners as $b)
    <article class="banner-card {{ $b->is_active ? '' : 'off' }}">
      <img src="{{ $b->image_url }}" alt="{{ $b->title }}" loading="lazy">
      <div class="body">
        <b>{{ $b->title }}</b>
        @if($b->subtitle)<span class="muted">{{ $b->subtitle }}</span>@endif
        <small class="muted">{{ __('الترتيب') }}: {{ $b->sort_order }} @if($b->link_url) · {{ __('يفتح') }}: <span class="ltr">{{ \Illuminate\Support\Str::limit($b->link_url, 32) }}</span>@endif</small>
      </div>
      <div class="foot">
        <form class="toggle-form" method="POST" action="{{ route('admin.banners.toggle', $b) }}">@csrf @method('PATCH')
          <label class="check"><span class="switch"><input type="checkbox" @checked($b->is_active) data-autosubmit aria-label="{{ __('تفعيل البانر') }}"><span></span></span> {{ $b->is_active ? __('مفعّل') : __('مخفي') }}</label>
        </form>
        <span style="margin-inline-start:auto" class="actions">
          <a class="btn btn-ghost btn-sm" href="{{ route('admin.banners.edit', $b) }}"><i class="fa-solid fa-pen"></i> {{ __('تعديل') }}</a>
          <form method="POST" action="{{ route('admin.banners.destroy', $b) }}" data-confirm="{{ __('حذف هذا البانر نهائياً؟') }}">@csrf @method('DELETE')
            <button class="btn btn-danger btn-sm" type="submit" aria-label="{{ __('حذف') }}"><i class="fa-solid fa-trash"></i></button>
          </form>
        </span>
      </div>
    </article>
  @endforeach
</div>
@endif
@endsection
