@extends('layouts.app')

@section('banner')
@if($banners->isNotEmpty())
<section class="banner-wrap" aria-label="{{ __('messages.slider_label') }}">
  <div class="rich-slider" data-rich-slider data-interval="{{ config('rich.banner_interval_ms', 2000) }}" aria-roledescription="carousel" aria-label="{{ __('messages.slider_label') }}">
    <div class="rich-slides">
      @foreach($banners as $banner)
        <a class="rich-slide {{ $loop->first ? 'is-active' : '' }}" href="{{ $banner->safe_link }}" aria-hidden="{{ $loop->first ? 'false' : 'true' }}" tabindex="{{ $loop->first ? '0' : '-1' }}">
          @if($banner->image_url)<img src="{{ $banner->image_url }}" @if($srcset = \App\Support\Media::catalogSrcset($banner->image_path)) srcset="{{ $srcset }}" sizes="100vw" @endif alt="" {{ $loop->first ? 'fetchpriority=high' : 'loading=lazy' }} decoding="async">@endif
          <span class="rich-slide-shade" aria-hidden="true"></span>
          <span class="rich-slide-copy">
            <span class="eyebrow">Rich Café &amp; Restaurant</span>
            <strong>{{ $banner->display_title }}</strong>
            @if($banner->display_subtitle)<span class="slide-sub">{{ $banner->display_subtitle }}</span>@endif
            <span class="slide-cta">{{ __('messages.shop_now') }}</span>
          </span>
        </a>
      @endforeach
    </div>
    @if($banners->count() > 1)
      <button class="rich-slider-arrow prev" type="button" data-slider-prev aria-label="{{ __('messages.prev_slide') }}"><i class="fa-solid fa-chevron-right" aria-hidden="true"></i></button>
      <button class="rich-slider-arrow next" type="button" data-slider-next aria-label="{{ __('messages.next_slide') }}"><i class="fa-solid fa-chevron-left" aria-hidden="true"></i></button>
      <button class="rich-slider-toggle" type="button" data-slider-toggle aria-pressed="false" aria-label="{{ __('messages.pause_slider') }}"><i class="fa-solid fa-pause" aria-hidden="true"></i></button>
      <span class="rich-slider-progress" aria-hidden="true"><i data-slider-progress></i></span>
      <div class="rich-slider-dots" role="group" aria-label="{{ __('messages.slides_choose') }}">
        @foreach($banners as $banner)<button type="button" data-slider-dot="{{ $loop->index }}" class="{{ $loop->first ? 'is-active' : '' }}" aria-label="{{ __('messages.slide_n', ['n' => $loop->iteration]) }}" aria-current="{{ $loop->first ? 'true' : 'false' }}"></button>@endforeach
      </div>
    @endif
  </div>
</section>
@else
<section class="banner-fallback">
  <h1>{{ __('messages.hero_title') }}</h1>
  <p>{{ __('messages.hero_text') }}</p>
  <a class="button button-light" href="{{ route('menu') }}">{{ __('messages.shop_now') }}</a>
</section>
@endif
@endsection

@section('content')
<section class="feature-strip" aria-label="{{ __('messages.brand') }}">
  <div><i class="fa-solid fa-fire-burner" aria-hidden="true"></i><strong>{{ __('messages.feature_1_t') }}</strong><small>{{ __('messages.feature_1_d') }}</small></div>
  <div><i class="fa-solid fa-leaf" aria-hidden="true"></i><strong>{{ __('messages.feature_2_t') }}</strong><small>{{ __('messages.feature_2_d') }}</small></div>
  <div><i class="fa-solid fa-mug-hot" aria-hidden="true"></i><strong>{{ __('messages.feature_3_t') }}</strong><small>{{ __('messages.feature_3_d') }}</small></div>
  <div><i class="fa-solid fa-truck-fast" aria-hidden="true"></i><strong>{{ __('messages.feature_4_t') }}</strong><small>{{ __('messages.feature_4_d') }}</small></div>
</section>

<section class="section-wrap">
  <div class="section-heading">
    <div><span class="eyebrow">{{ __('messages.discover') }}</span><h2>{{ __('messages.shop_by_category') }}</h2></div>
  </div>
  <div class="category-grid">
    @forelse($categories as $category)
      <a class="category-card" href="{{ route('menu', $category->slug) }}">
        <span class="category-index">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
        <span class="category-name">{{ $category->display_name }}</span>
        <small>{{ trans_choice('messages.items_count', $category->available_products_count, ['count' => $category->available_products_count]) }}</small>
        <i class="fa-solid fa-arrow-left category-arrow" aria-hidden="true"></i>
      </a>
    @empty
      <p class="empty-state">{{ __('messages.categories_empty') }}</p>
    @endforelse
  </div>
</section>

@if($featured->isNotEmpty())
<section class="section-wrap">
  <div class="section-heading">
    <div><span class="eyebrow">{{ __('messages.rich_picks') }}</span><h2>{{ __('messages.featured_items') }}</h2></div>
    <a href="{{ route('menu') }}">{{ __('messages.view_all') }} <i class="fa-solid fa-arrow-right flip-rtl" aria-hidden="true"></i></a>
  </div>
  <div class="product-grid">
    @foreach($featured as $product)@include('partials.product-card', ['product' => $product, 'eager' => false])@endforeach
  </div>
</section>
@endif

<section class="cta-band">
  <div>
    <span class="eyebrow">Rich Café &amp; Restaurant</span>
    <h2>{{ __('messages.cta_title') }}</h2>
    <p>{{ __('messages.cta_text') }}</p>
  </div>
  <a class="button button-light" href="{{ route('menu', 'cold-drinks') }}">{{ __('messages.nav_cold_drinks') }} <i class="fa-solid fa-arrow-right flip-rtl" aria-hidden="true"></i></a>
</section>

<section class="section-wrap">
  <div class="section-heading">
    <div><span class="eyebrow">{{ __('messages.new_arrivals') }}</span><h2>{{ __('messages.latest_items') }}</h2></div>
    <a href="{{ route('menu') }}">{{ __('messages.shop_all') }} <i class="fa-solid fa-arrow-right flip-rtl" aria-hidden="true"></i></a>
  </div>
  <div class="product-grid">
    @forelse($latest as $product)
      @include('partials.product-card', ['product' => $product])
    @empty
      <p class="empty-state">{{ __('messages.products_empty') }}</p>
    @endforelse
  </div>
</section>
@endsection
