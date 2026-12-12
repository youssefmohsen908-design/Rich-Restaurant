@extends('layouts.admin')
@section('title', __('الأقسام'))
@section('heading', __('الأقسام'))
@section('content')
<section class="card">
  <div class="card-head"><h2>{{ __('إضافة قسم جديد') }}</h2></div>
  <form class="form" method="POST" action="{{ route('admin.categories.store') }}">
    @csrf
    <div class="row2">
      <div class="field"><label for="n-name">{{ __('اسم القسم') }}</label><input id="n-name" name="name" required maxlength="100" value="{{ old('name') }}" placeholder="{{ __('مثال: الوجبات') }}"></div>
      <div class="field"><label for="n-sort">{{ __('الترتيب') }}</label><input id="n-sort" class="ltr" type="number" name="sort_order" min="0" max="9999" value="{{ old('sort_order', 0) }}"><small>{{ __('الأصغر يظهر أولاً') }}.</small></div>
    </div>
    <div class="field"><label for="n-desc">{{ __('وصف (اختياري)') }}</label><input id="n-desc" name="description" maxlength="500" value="{{ old('description') }}"></div>
<div class="field"><label for="n-name-en">{{ __('اسم القسم بالإنجليزية (اختياري)') }}</label><input id="n-name-en" name="name_en" dir="ltr" maxlength="100" value="{{ old('name_en') }}"></div>
    <input type="hidden" name="is_active" value="0">
    <label class="check"><input type="checkbox" name="is_active" value="1" checked> {{ __('ظاهر في الموقع') }}</label>
    <div class="form-actions"><button class="btn" type="submit"><i class="fa-solid fa-plus"></i> {{ __('إضافة القسم') }}</button></div>
  </form>
</section>

<section class="card">
  <div class="card-head"><h2>{{ __('الأقسام الحالية (') }}{{ $categories->count() }})</h2></div>
  <div class="table-wrap">
    <table class="t" style="min-width:760px">
      <thead><tr><th>{{ __('الاسم') }}</th><th>{{ __('الوصف') }}</th><th>{{ __('الترتيب') }}</th><th>{{ __('ظاهر') }}</th><th>{{ __('الأصناف') }}</th><th></th></tr></thead>
      <tbody>
      @forelse($categories as $c)
        <tr>
          <td colspan="4" style="padding:0">
            <form id="cat-{{ $c->id }}" method="POST" action="{{ route('admin.categories.update', $c) }}" style="display:grid;grid-template-columns:1.2fr 1.6fr 90px 70px;gap:10px;align-items:center;padding:13px 12px">
              @csrf @method('PUT')
              <input class="mini-input" name="name" required maxlength="100" value="{{ $c->name }}" aria-label="{{ __('الاسم') }}">
              <input class="mini-input" name="description" maxlength="500" value="{{ $c->description }}" aria-label="{{ __('الوصف') }}">
        <input class="mini-input" name="name_en" dir="ltr" maxlength="100" value="{{ $c->name_en }}" aria-label="{{ __('الاسم بالإنجليزية') }}" placeholder="English name">
              <input class="mini-input ltr" type="number" name="sort_order" min="0" max="9999" value="{{ $c->sort_order }}" aria-label="{{ __('الترتيب') }}">
              <input type="hidden" name="is_active" value="0">
              <label class="switch"><input type="checkbox" name="is_active" value="1" @checked($c->is_active) aria-label="{{ __('ظاهر') }}"><span></span></label>
            </form>
          </td>
          <td><span class="badge">{{ $c->products_count }}</span></td>
          <td>
            <div class="actions">
              <button class="btn btn-ghost btn-sm" type="submit" form="cat-{{ $c->id }}"><i class="fa-solid fa-floppy-disk"></i> {{ __('حفظ') }}</button>
              <form method="POST" action="{{ route('admin.categories.destroy', $c) }}" data-confirm="{{ __('حذف قسم «') }}{{ $c->name }}»{{ __('؟') }}">@csrf @method('DELETE')
                <button class="btn btn-danger btn-sm" type="submit" aria-label="{{ __('حذف') }}" @disabled($c->products_count > 0) title="{{ $c->products_count > 0 ? __('القسم يحتوي على أصناف') : __('حذف') }}"><i class="fa-solid fa-trash"></i></button>
              </form>
            </div>
          </td>
        </tr>
      @empty
        <tr><td colspan="6" class="empty">{{ __('لا توجد أقسام بعد') }}.</td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
  <p class="muted small" style="margin-top:12px">{{ __('القسم الذي يحتوي على أصناف لا يمكن حذفه؛ يمكنك إخفاءه بدلاً من ذلك') }}.</p>
</section>
@endsection
