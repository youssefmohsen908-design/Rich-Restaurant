@extends('layouts.admin')
@php($editing = $product->exists)
@section('title', $editing ? __('تعديل صنف') : __('صنف جديد'))
@section('heading', $editing ? __('تعديل: ').$product->name : __('صنف جديد'))
@section('top-actions')<a class="btn btn-ghost btn-sm" href="{{ route('admin.products.index') }}">← {{ __('الأصناف') }}</a>@endsection
@section('content')
@if($categories->isEmpty())
  <div class="alert alert-bad"><i class="fa-solid fa-triangle-exclamation"></i><span>{{ __('لا توجد أقسام بعد') }}. <a href="{{ route('admin.categories.index') }}"><u>{{ __('أضف قسماً أولاً') }}</u></a> {{ __('ثم عد لإضافة الصنف') }}.</span></div>
@endif
<form class="card form" method="POST" enctype="multipart/form-data" action="{{ $editing ? route('admin.products.update', $product) : route('admin.products.store') }}">
  @csrf
  @if($editing) @method('PUT') @endif

  <div class="row2">
    <div class="field"><label for="name">{{ __('اسم الصنف') }}</label><input id="name" name="name" required maxlength="150" value="{{ old('name', $product->name) }}"></div>
<div class="field"><label for="name_en">{{ __('الاسم بالإنجليزية (يظهر في الموقع الإنجليزي)') }}</label><input id="name_en" name="name_en" dir="ltr" maxlength="150" value="{{ old('name_en', $product->name_en) }}"></div>
    <div class="field">
      <label for="category_id">{{ __('القسم') }}</label>
      <select id="category_id" name="category_id" required>
        <option value="">— {{ __('اختر القسم') }} —</option>
        @foreach($categories as $c)<option value="{{ $c->id }}" @selected((int) old('category_id', $product->category_id) === $c->id)>{{ $c->name }}</option>@endforeach
      </select>
    </div>
  </div>

  <div class="field"><label for="description">{{ __('الوصف') }}</label><textarea id="description" name="description" maxlength="2000" placeholder="{{ __('المكونات، الحجم، مسببات الحساسية، ملاحظات…') }}">{{ old('description', $product->description) }}</textarea></div>
<div class="field"><label for="description_en">{{ __('الوصف بالإنجليزية (اختياري)') }}</label><textarea id="description_en" name="description_en" dir="ltr" maxlength="2000">{{ old('description_en', $product->description_en) }}</textarea></div>

  <div class="row2">
    <div class="field"><label for="price">{{ __('السعر (دولار)') }}</label><input id="price" class="ltr" type="number" name="price" min="0" max="100000" step="0.01" required value="{{ old('price', \App\Support\Money::adminInput($product->price !== null ? (float) $product->price : null)) }}"></div>
    <div class="field"><label for="stock_quantity">{{ __('الكمية المتاحة') }}</label><input id="stock_quantity" class="ltr" type="number" name="stock_quantity" min="0" step="1" value="{{ old('stock_quantity', $product->stock_quantity) }}" placeholder="{{ __('اتركه فارغاً = غير محدود') }}"><small>{{ __('تقل تلقائياً مع كل طلب، وتعود إذا أُلغي الطلب') }}.</small></div>
  </div>

  @include('admin.partials.image-picker', ['current' => $product->image_url, 'label' => __('صورة الصنف'), 'removable' => true, 'hint' => __('الأفضل صورة رأسية بنسبة 3:4.')])

  <div style="display:flex;gap:28px;flex-wrap:wrap">
    <input type="hidden" name="is_available" value="0"><label class="check"><input type="checkbox" name="is_available" value="1" @checked(old('is_available', $product->is_available))> {{ __('ظاهر في القائمة') }}</label>
    <input type="hidden" name="is_featured" value="0"><label class="check"><input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $product->is_featured))> {{ __('صنف مميّز (يظهر في الرئيسية)') }}</label>
  </div>

  <div class="form-actions">
    <button class="btn" type="submit"><i class="fa-solid fa-floppy-disk"></i> {{ $editing ? __('حفظ التعديلات') : __('إضافة الصنف') }}</button>
    <a class="btn btn-ghost" href="{{ route('admin.products.index') }}">{{ __('إلغاء') }}</a>
  </div>
</form>
@endsection
