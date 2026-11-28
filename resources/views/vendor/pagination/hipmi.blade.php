@if ($paginator->hasPages())
  @php($pageName = $paginator->getPageName())
  <nav class="adm-pg" role="navigation" aria-label="Navigasi halaman">
    <span class="adm-pg-info mono">Menampilkan {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} dari {{ $paginator->total() }}</span>

    <div class="adm-pg-acts">
      @if ($paginator->onFirstPage())
        <span class="adm-pg-btn" aria-disabled="true" aria-label="Previous">‹</span>
      @else
        <button type="button" class="adm-pg-btn" wire:click="previousPage('{{ $pageName }}')" wire:loading.attr="disabled"
                aria-label="Previous" title="Sebelumnya">‹</button>
      @endif

      @foreach ($elements as $element)
        @if (is_string($element))
          <span class="adm-pg-gap" aria-hidden="true">…</span>
        @elseif (is_array($element))
          @foreach ($element as $page => $url)
            @if ($page === $paginator->currentPage())
              <span class="adm-pg-btn on" aria-current="page">{{ $page }}</span>
            @else
              <button type="button" class="adm-pg-btn" wire:click="gotoPage({{ $page }}, '{{ $pageName }}')"
                      aria-label="Ke halaman {{ $page }}">{{ $page }}</button>
            @endif
          @endforeach
        @endif
      @endforeach

      @if ($paginator->hasMorePages())
        <button type="button" class="adm-pg-btn" wire:click="nextPage('{{ $pageName }}')" wire:loading.attr="disabled"
                aria-label="Next" title="Berikutnya">›</button>
      @else
        <span class="adm-pg-btn" aria-disabled="true" aria-label="Next">›</span>
      @endif
    </div>
  </nav>
@endif
