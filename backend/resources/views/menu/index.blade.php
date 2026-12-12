@extends('layouts.app')
@section('title', ($selected ? $selected->display_name : __('messages.shop')).' · Rich')
@section('description', __('messages.shop_description'))
@section('content')
@php($formAction = $selected ? route('menu', $selected->slug) : route('menu'))
<section class="page-heading">
  <span class="eyebrow">Rich · {{ __('messages.shop') }}</span>
  <h1>{{ $selected ? $selected->display_name : __('messages.shop') }}</h1>
</section>

<nav class="category-pills" aria-label="{{ __('messages.categories') }}">
  <a href="{{ route('menu') }}" class="{{ $selected ? '' : 'active' }}" @unless($selected) aria-current="page" @endunless>{{ __('messages.all') }}</a>
  @foreach($categories as $category)
    <a href="{{ route('menu', $category->slug) }}" class="{{ $selected && $selected->id === $category->id ? 'active' : '' }}" @if($selected && $selected->id === $category->id) aria-current="page" @endif>{{ $category->display_name }}</a>
  @endforeach
</nav>

<section class="section-wrap">
  <form class="filter-bar" method="GET" action="{{ $formAction }}" role="search">
    <label class="filter-search">
      <span class="visually-hidden">{{ __('messages.search') }}</span>
      <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
      <input type="search" name="q" value="{{ request('q') }}" maxlength="100" placeholder="{{ __('messages.search_placeholder') }}">
    </label>
    <label>
      <span class="visually-hidden">{{ __('messages.sort') }}</span>
      <select name="sort">
        <option value="newest" @selected(request('sort','newest')==='newest')>{{ __('messages.sort_newest') }}</option>
        <option value="price_asc" @selected(request('sort')==='price_asc')>{{ __('messages.sort_price_asc') }}</option>
        <option value="price_desc" @selected(request('sort')==='price_desc')>{{ __('messages.sort_price_desc') }}</option>
        <option value="name" @selected(request('sort')==='name')>{{ __('messages.sort_name') }}</option>
      </select>
    </label>
    <label>
      <span class="visually-hidden">{{ __('messages.price_min') }}</span>
      <input type="number" name="min" min="0" step="0.01" value="{{ request('min') }}" placeholder="{{ __('messages.price_min') }}">
    </label>
    <label>
      <span class="visually-hidden">{{ __('messages.price_max') }}</span>
      <input type="number" name="max" min="0" step="0.01" value="{{ request('max') }}" placeholder="{{ __('messages.price_max') }}">
    </label>
    <button class="button button-dark" type="submit">{{ __('messages.apply') }}</button>
    <a class="reset-link" href="{{ $formAction }}">{{ __('messages.reset_filters') }}</a>
  </form>

  <p class="muted results-count" role="status">{{ trans_choice('messages.results_count', $products->total(), ['count' => $products->total()]) }}</p>

  <div class="product-grid">
    @forelse($products as $product)
      @include('partials.product-card', ['product' => $product, 'eager' => $loop->index < 4 && $products->currentPage() === 1])
    @empty
      <div class="empty-state">
        <p>{{ __('messages.no_results') }}</p>
        <a class="button button-dark" href="{{ $formAction }}">{{ __('messages.reset_filters') }}</a>
      </div>
    @endforelse
  </div>
  <div class="pagination-wrap">{{ $products->links('pagination.rich') }}</div>
</section>
@endsection
