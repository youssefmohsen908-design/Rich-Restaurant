@if ($paginator->hasPages())
<nav class="pagination-nav" role="navigation" aria-label="{{ __('messages.pagination_nav') }}">
  <ul class="pagination">
    @if ($paginator->onFirstPage())
      <li class="page-item disabled" aria-disabled="true"><span class="page-link">{{ __('messages.pagination_prev') }}</span></li>
    @else
      <li class="page-item"><a class="page-link" href="{{ $paginator->previousPageUrl() }}" rel="prev">{{ __('messages.pagination_prev') }}</a></li>
    @endif

    @foreach ($elements as $element)
      @if (is_string($element))
        <li class="page-item disabled" aria-disabled="true"><span class="page-link">{{ $element }}</span></li>
      @endif
      @if (is_array($element))
        @foreach ($element as $page => $url)
          @if ($page == $paginator->currentPage())
            <li class="page-item active" aria-current="page"><span class="page-link">{{ $page }}</span></li>
          @else
            <li class="page-item"><a class="page-link" href="{{ $url }}" aria-label="{{ __('messages.page_n', ['n' => $page]) }}">{{ $page }}</a></li>
          @endif
        @endforeach
      @endif
    @endforeach

    @if ($paginator->hasMorePages())
      <li class="page-item"><a class="page-link" href="{{ $paginator->nextPageUrl() }}" rel="next">{{ __('messages.pagination_next') }}</a></li>
    @else
      <li class="page-item disabled" aria-disabled="true"><span class="page-link">{{ __('messages.pagination_next') }}</span></li>
    @endif
  </ul>
</nav>
@endif
