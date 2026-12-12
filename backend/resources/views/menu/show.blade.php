@extends('layouts.app')
@section('title', $product->display_name.' · Rich')
@section('description', \Illuminate\Support\Str::limit($product->display_description ?: __('messages.meta_description'), 155))
@section('content')
<section class="section-wrap product-detail">
  <a class="back-link" href="{{ route('menu', $product->category?->slug) }}"><i class="fa-solid fa-arrow-left flip-rtl" aria-hidden="true"></i> {{ __('messages.back_to_shop') }}</a>
  <div class="detail-grid">
    <div class="product-image detail-image">
      <span class="placeholder-mark">RICH</span>
      @if($product->image_url)
        <img src="{{ $product->image_url }}" @if($srcset = \App\Support\Media::catalogSrcset($product->image_path)) srcset="{{ $srcset }}" sizes="(max-width: 760px) 100vw, 580px" @endif alt="{{ $product->display_name }}" width="900" height="1125" fetchpriority="high" decoding="async">
      @endif
    </div>
    <div class="detail-copy">
      <span class="eyebrow">{{ $product->category?->display_name }}</span>
      <h1>{{ $product->display_name }}</h1>
      @if($product->is_featured)<span class="badge-featured inline">{{ __('messages.featured') }}</span>@endif
      <p class="price-lg">{{ \App\Support\Money::format((float) $product->price) }}</p>
      <p class="description">{{ $product->display_description ?: __('messages.description_none') }}</p>
      <form method="POST" action="{{ route('cart.add') }}" class="add-form" data-cart-add>
        @csrf
        <input type="hidden" name="product_id" value="{{ $product->id }}">
        <label>{{ __('messages.qty') }}
          <input type="number" name="quantity" min="1" max="{{ min(50, max(1, $product->stock_quantity ?? 50)) }}" value="1" inputmode="numeric" required>
        </label>
        <button class="button button-dark" type="submit" @disabled($product->stock_quantity === 0)><i class="fa-solid fa-cart-plus" aria-hidden="true"></i> {{ $product->stock_quantity === 0 ? __('messages.sold_out') : __('messages.add_to_cart') }}</button>
      </form>
      <p class="muted small-note">{{ __('messages.ingredients_note') }}</p>
    </div>
  </div>

  @if($related->isNotEmpty())
    <div class="section-heading"><div><span class="eyebrow">{{ $product->category?->display_name }}</span><h2>{{ __('messages.related_items') }}</h2></div></div>
    <div class="product-grid">
      @foreach($related as $item)@include('partials.product-card', ['product' => $item])@endforeach
    </div>
  @endif
</section>
@endsection
