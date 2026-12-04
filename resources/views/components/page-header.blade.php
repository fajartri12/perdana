{{-- Judul halaman + subjudul, dengan area aksi opsional di kanan. --}}
@props(['title', 'subtitle' => null])

<div class="flex flex-wrap items-end justify-between gap-3">
    <div class="min-w-0">
        <h1 class="text-lg font-semibold tracking-tight text-slate-900">{{ $title }}</h1>
        @if($subtitle)
            <p class="mt-0.5 text-[13px] text-slate-500">{{ $subtitle }}</p>
        @endif
    </div>

    @if(! $slot->isEmpty())
        <div class="flex flex-wrap items-center gap-2">{{ $slot }}</div>
    @endif
</div>
