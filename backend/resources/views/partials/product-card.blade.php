{{-- $eager = true for the first row of cards (above the fold): those pictures load immediately, the rest load as you scroll. --}}
<article class="product-card">
  <a class="product-image" href="{{ route('menu.item', $product) }}" tabindex="-1" aria-hidden="true">
    @if($product->image_url)
      <img src="{{ $product->image_url }}" @if($srcset = \App\Support\Media::catalogSrcset($product->image_path)) srcset="{{ $srcset }}" sizes="(max-width: 640px) 50vw, 280px" @endif alt="" width="600" height="800" @if($eager ?? false) fetchpriority="high" @else loading="lazy" @endif decoding="async">
    @endif
    <span class="placeholder-mark">RICH</span>
    @if($product->is_featured)<span class="badge-featured">{{ __('messages.featured') }}</span>@endif
  </a>
  <div class="product-info">
    <span class="eyebrow">{{ $product->category?->display_name }}</span>
    <h3><a href="{{ route('menu.item', $product) }}">{{ $product->display_name }}</a></h3>
    <p class="product-card-description">{{ $product->display_description ?: __('messages.description_none') }}</p>
    <strong class="price">{{ \App\Support\Money::format((float) $product->price) }}</strong>
    <form method="POST" action="{{ route('cart.add') }}" class="card-add" data-cart-add>
      @csrf
      <input type="hidden" name="product_id" value="{{ $product->id }}">
      <button class="add-button" type="submit" aria-label="{{ __('messages.add_to_cart') }}: {{ $product->display_name }}"><i class="fa-solid fa-cart-plus" aria-hidden="true"></i> <span>{{ __('messages.add_to_cart') }}</span></button>
    </form>
  </div>
</article>
