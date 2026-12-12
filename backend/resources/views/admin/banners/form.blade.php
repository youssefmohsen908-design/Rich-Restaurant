@extends('layouts.admin')
@php($editing = $banner->exists)
@section('title', $editing ? __('تعديل بانر') : __('بانر جديد'))
@section('heading', $editing ? __('تعديل البانر') : __('بانر جديد'))
@section('top-actions')<a class="btn btn-ghost btn-sm" href="{{ route('admin.banners.index') }}">← {{ __('البانرات') }}</a>@endsection
@section('content')
<p class="muted">{{ __('السلايدر يعرض أول 3 بانرات مفعّلة حسب الترتيب. يمكنك رفع صورة حقيقية أو لصق رابط HTTPS للصورة') }}.</p>
<form class="card form" method="POST" enctype="multipart/form-data" action="{{ $editing ? route('admin.banners.update', $banner) : route('admin.banners.store') }}">
  @csrf
  @if($editing) @method('PUT') @endif

  @include('admin.partials.image-picker', ['current' => $banner->image_url, 'label' => $editing ? __('صورة البانر (اتركها كما هي للإبقاء على الحالية)') : __('صورة البانر'), 'hint' => __('الأفضل صورة عريضة بعرض 1800 بكسل.')])

  <div class="row2">
    <div class="field"><label for="title">{{ __('العنوان') }}</label><input id="title" name="title" required maxlength="150" value="{{ old('title', $banner->title) }}"></div>
<div class="field"><label for="title_en">{{ __('العنوان بالإنجليزية (اختياري)') }}</label><input id="title_en" name="title_en" dir="ltr" maxlength="150" value="{{ old('title_en', $banner->title_en) }}"></div>
    <div class="field"><label for="subtitle">{{ __('نص فرعي (اختياري)') }}</label><input id="subtitle" name="subtitle" maxlength="255" value="{{ old('subtitle', $banner->subtitle) }}"></div>
<div class="field"><label for="subtitle_en">{{ __('النص الفرعي بالإنجليزية (اختياري)') }}</label><input id="subtitle_en" name="subtitle_en" dir="ltr" maxlength="255" value="{{ old('subtitle_en', $banner->subtitle_en) }}"></div>
  </div>
  <div class="row2">
    <div class="field"><label for="link_url">{{ __('الرابط عند الضغط (اختياري)') }}</label><input id="link_url" class="ltr" name="link_url" maxlength="500" value="{{ old('link_url', $banner->link_url) }}" placeholder="{{ __('/menu أو https://…') }}"><small>{{ __('اتركه فارغاً ليفتح المتجر') }}.</small></div>
    <div class="field"><label for="sort_order">{{ __('الترتيب') }}</label><input id="sort_order" class="ltr" type="number" name="sort_order" min="0" max="9999" value="{{ old('sort_order', $banner->sort_order ?? 0) }}"><small>{{ __('الأصغر يظهر أولاً') }}.</small></div>
  </div>
  <input type="hidden" name="is_active" value="0">
  <label class="check"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $banner->is_active))> {{ __('مفعّل (يظهر في الموقع)') }}</label>

  <div class="form-actions">
    <button class="btn" type="submit"><i class="fa-solid fa-floppy-disk"></i> {{ $editing ? __('حفظ') : __('إضافة البانر') }}</button>
    <a class="btn btn-ghost" href="{{ route('admin.banners.index') }}">{{ __('إلغاء') }}</a>
  </div>
</form>
@endsection
