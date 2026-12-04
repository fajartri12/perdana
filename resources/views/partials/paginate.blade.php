{{-- Navigasi halaman ringkas untuk paginator Laravel. --}}
@if($paginator->hasPages())
    <div class="card">
        <div class="card-body flex flex-wrap items-center justify-center gap-2">
            @if($paginator->onFirstPage())
                <span class="btn cursor-default opacity-50" aria-disabled="true">Sebelumnya</span>
            @else
                <a class="btn" href="{{ $paginator->previousPageUrl() }}">Sebelumnya</a>
            @endif

            <span class="text-slate-600">Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }} ({{ $paginator->total() }} data)</span>

            @if($paginator->hasMorePages())
                <a class="btn" href="{{ $paginator->nextPageUrl() }}">Berikutnya</a>
            @else
                <span class="btn cursor-default opacity-50" aria-disabled="true">Berikutnya</span>
            @endif
        </div>
    </div>
@endif
