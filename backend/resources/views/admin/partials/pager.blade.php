@if ($paginator->hasPages())
<nav class="pager" aria-label="{{ __('التنقل بين الصفحات') }}">
  <a class="btn btn-ghost btn-sm" href="{{ $paginator->nextPageUrl() ?? '#' }}" @if(!$paginator->hasMorePages()) aria-disabled="true" @endif>{{ __('التالي') }} <i class="fa-solid fa-chevron-left"></i></a>
  <span>{{ __('صفحة') }} {{ $paginator->currentPage() }} {{ __('من') }} {{ $paginator->lastPage() }}</span>
  <a class="btn btn-ghost btn-sm" href="{{ $paginator->previousPageUrl() ?? '#' }}" @if($paginator->onFirstPage()) aria-disabled="true" @endif><i class="fa-solid fa-chevron-right"></i> {{ __('السابق') }}</a>
</nav>
@endif
