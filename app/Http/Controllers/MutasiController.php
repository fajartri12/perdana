<?php

namespace App\Http\Controllers;

use App\Support\PerdanaHelper;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class MutasiController extends Controller
{
    public function stok(Request $request): View
    {
        [$awal, $akhir] = $this->periode($request, defaultHariIni: true);
        $keyword = trim((string) $request->query('keyword', ''));

        $mutasi = DB::table('mutasistok as m')
            ->leftJoin('produk as p', 'm.kode', '=', 'p.kode')
            ->whereBetween('m.tanggal', [$awal, $akhir])
            ->when($keyword !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('m.kode', 'like', "%$keyword%")
                ->orWhere('m.ket', 'like', "%$keyword%")
                ->orWhere('p.nama', 'like', "%$keyword%")))
            ->select('m.*', 'p.nama')
            ->orderByDesc('m.id')
            ->paginate(50)
            ->withQueryString();

        return view('mutasi.stok', compact('mutasi', 'awal', 'akhir', 'keyword'));
    }

    public function piutang(Request $request): View
    {
        [$awal, $akhir] = $this->periode($request);
        $keyword = trim((string) $request->query('keyword', ''));

        $mutasi = DB::table('mutasipiutang as m')
            ->leftJoin('member as b', 'm.mbid', '=', 'b.mbid')
            ->whereBetween('m.tanggal', [$awal, $akhir])
            ->when($keyword !== '', fn ($q) => $q->where('b.nama', 'like', "%$keyword%"))
            ->select('m.*', 'b.nama')
            ->orderByDesc('m.id')
            ->paginate(50)
            ->withQueryString();

        return view('mutasi.piutang', compact('mutasi', 'awal', 'akhir', 'keyword'));
    }

    private function periode(Request $request, bool $defaultHariIni = false): array
    {
        if ($defaultHariIni) {
            $awal = $this->tanggal($request->query('awal'), now());
            $akhir = $this->tanggal($request->query('akhir'), now());
        } else {
            $defaults = PerdanaHelper::defaultDateRange();
            $awal = $this->tanggal($request->query('awal'), Carbon::createFromFormat('d-m-Y', $defaults[0]));
            $akhir = $this->tanggal($request->query('akhir'), Carbon::createFromFormat('d-m-Y', $defaults[1]));
        }

        return [$awal->startOfDay(), $akhir->endOfDay()];
    }

    private function tanggal(?string $value, Carbon $fallback): Carbon
    {
        try {
            return $value ? Carbon::createFromFormat('Y-m-d', $value) : $fallback->copy();
        } catch (\Throwable) {
            return $fallback->copy();
        }
    }
}
