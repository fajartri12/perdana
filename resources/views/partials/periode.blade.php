{{-- Filter periode + keyword, dipakai modul mutasi, history, dan laporan. --}}
<form method="GET" action="{{ $action }}"
    class="flex flex-wrap items-end justify-start gap-2 lg:justify-end">
    <div class="flex items-center gap-1.5">
        <label for="keyword" class="font-semibold text-slate-600">Cari</label>
        <input type="text" id="keyword" name="keyword" value="{{ $keyword }}" size="18"
            placeholder="{{ $placeholder ?? 'Kata kunci' }}" class="input">
    </div>

    <div class="flex items-center gap-1.5">
        <label for="awal" class="font-semibold text-slate-600">Periode</label>
        <input type="date" id="awal" name="awal" value="{{ $awal->format('Y-m-d') }}" class="input">
        <span class="text-slate-500">s/d</span>
        <input type="date" id="akhir" name="akhir" value="{{ $akhir->format('Y-m-d') }}" class="input">
    </div>

    @isset($perPage)
        <div class="flex items-center gap-1.5">
            <label for="jml" class="font-semibold text-slate-600">Jml</label>
            <input type="number" id="jml" name="jml" value="{{ $perPage }}" min="1" max="100"
                class="input w-16 text-right">
        </div>
    @endisset

    @if(! empty($periodeCepat))
        @php
            $hariIni = now()->toDateString();
            $pintasan = [
                'Hari Ini' => [$hariIni, $hariIni],
                '7 Hari' => [now()->subDays(6)->toDateString(), $hariIni],
                'Bulan Ini' => [now()->startOfMonth()->toDateString(), $hariIni],
            ];
        @endphp
        <div class="flex items-center gap-1">
            @foreach($pintasan as $label => [$dari, $sampai])
                <a href="{{ $action.'?'.http_build_query(['keyword' => $keyword, 'awal' => $dari, 'akhir' => $sampai]) }}"
                    class="btn px-2.5 py-1 {{ $awal->toDateString() === $dari && $akhir->toDateString() === $sampai ? 'btn-primary' : '' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>
    @endif

    <button type="submit" class="btn btn-primary">GO</button>
</form>
