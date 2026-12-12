@extends('layouts.admin')
@section('title', __('الأصناف'))
@section('heading', __('الأصناف'))
@section('top-actions')<a class="btn btn-sm" href="{{ route('admin.products.create') }}"><i class="fa-solid fa-plus"></i> {{ __('صنف جديد') }}</a>@endsection
@section('content')
<section class="card">
  <form class="filters" method="GET" action="{{ route('admin.products.index') }}" style="margin-bottom:16px">
    <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('ابحث باسم الصنف') }}" maxlength="100" style="flex:1;min-width:200px">
    <select name="category" aria-label="{{ __('القسم') }}">
      <option value="">{{ __('كل الأقسام') }}</option>
      @foreach($categories as $c)<option value="{{ $c->id }}" @selected((int) request('category') === $c->id)>{{ $c->name }}</option>@endforeach
    </select>
    <select name="state" aria-label="{{ __('الحالة') }}">
      <option value="">{{ __('الكل') }}</option>
      <option value="visible" @selected(request('state')==='visible')>{{ __('ظاهر في القائمة') }}</option>
      <option value="hidden" @selected(request('state')==='hidden')>{{ __('مخفي') }}</option>
    </select>
    <button class="btn" type="submit"><i class="fa-solid fa-filter"></i> {{ __('تصفية') }}</button>
  </form>

  <div class="table-wrap">
    <table class="t">
      <thead><tr><th>{{ __('الصنف') }}</th><th>{{ __('القسم') }}</th><th>{{ __('السعر') }}</th><th>{{ __('المخزون') }}</th><th>{{ __('ظاهر') }}</th><th>{{ __('مميّز') }}</th><th></th></tr></thead>
      <tbody>
      @forelse($products as $p)
        <tr>
          <td>
            <div style="display:flex;gap:12px;align-items:center">
              @if($p->image_url)<img class="thumb" src="{{ $p->image_url }}" alt="" loading="lazy">@else<span class="thumb ph"><i class="fa-solid fa-image"></i></span>@endif
              <div><b>{{ $p->name }}</b><br><small class="muted">{{ \Illuminate\Support\Str::limit((string) $p->description, 50) }}</small></div>
            </div>
          </td>
          <td>{{ $p->category?->name }}</td>
          <td><b>{{ \App\Support\Money::adminFormat((float) $p->price) }}</b></td>
          <td>@if($p->stock_quantity === null)<span class="muted">{{ __('غير محدود') }}</span>@else<span class="badge {{ $p->stock_quantity <= 5 ? 'b-warn' : 'b-ok' }}">{{ $p->stock_quantity }}</span>@endif</td>
          <td>
            <form class="toggle-form" method="POST" action="{{ route('admin.products.flags', $p) }}">@csrf @method('PATCH')
              <input type="hidden" name="is_featured" value="{{ $p->is_featured ? 1 : 0 }}">
              <input type="hidden" name="is_available" value="{{ $p->is_available ? 0 : 1 }}">
              <label class="switch" title="{{ $p->is_available ? __('إخفاء من القائمة') : __('إظهار في القائمة') }}"><input type="checkbox" @checked($p->is_available) data-autosubmit aria-label="{{ __('ظاهر في القائمة') }}"><span></span></label>
            </form>
          </td>
          <td>
            <form class="toggle-form" method="POST" action="{{ route('admin.products.flags', $p) }}">@csrf @method('PATCH')
              <input type="hidden" name="is_available" value="{{ $p->is_available ? 1 : 0 }}">
              <input type="hidden" name="is_featured" value="{{ $p->is_featured ? 0 : 1 }}">
              <label class="switch" title="{{ $p->is_featured ? __('إزالة من المميّز') : __('إضافة للمميّز') }}"><input type="checkbox" @checked($p->is_featured) data-autosubmit aria-label="{{ __('صنف مميّز') }}"><span></span></label>
            </form>
          </td>
          <td>
            <div class="actions">
              <a class="btn btn-ghost btn-sm" href="{{ route('admin.products.edit', $p) }}"><i class="fa-solid fa-pen"></i> {{ __('تعديل') }}</a>
              <form method="POST" action="{{ route('admin.products.destroy', $p) }}" data-confirm="{{ __('حذف «') }}{{ $p->name }}» {{ __('نهائياً؟ لن تتأثر الطلبات السابقة') }}.">@csrf @method('DELETE')
                <button class="btn btn-danger btn-sm" type="submit" aria-label="{{ __('حذف') }}"><i class="fa-solid fa-trash"></i></button>
              </form>
            </div>
          </td>
        </tr>
      @empty
        <tr><td colspan="7" class="empty">{{ __('لا توجد أصناف') }}. <a href="{{ route('admin.products.create') }}"><u>{{ __('أضف أول صنف') }}</u></a></td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
  {{ $products->links('admin.partials.pager') }}
</section>
@endsection
