<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\View\View;

class PiutangController extends Controller
{
    public function index(): View
    {
        $piutang = DB::table('member')
            ->where('utang', '>', 0)
            ->orderBy('nama')
            ->get();

        return view('piutang.index', compact('piutang'));
    }

    public function bayar(Request $request): RedirectResponse
    {
        $v = $request->validate([
            'mbid' => ['required', 'integer'],
            'jmlbyr' => ['required', 'numeric', 'min:1000'],
            'via' => ['required', 'string'],
            'ket' => ['nullable', 'string', 'max:255'],
        ]);

        $member = DB::table('member')->where('mbid', $v['mbid'])->first();
        if (! $member || (float) $member->utang < (float) $v['jmlbyr']) {
            return back()->withErrors(['jmlbyr' => 'Pembayaran melebihi utang atau member tidak ditemukan.']);
        }

        $jmlbyr = (float) $v['jmlbyr'];
        $opr = Session::get('USERNAME');

        $gagal = DB::transaction(function () use ($v, $jmlbyr, $opr) {
            // Kunci baris member agar dua pembayaran bersamaan tidak melewati utang.
            $utang = (float) DB::table('member')->where('mbid', $v['mbid'])->lockForUpdate()->value('utang');
            if ($utang < $jmlbyr) {
                return 'Pembayaran melebihi utang member.';
            }

            DB::table('member')->where('mbid', $v['mbid'])->update(['utang' => $utang - $jmlbyr]);

            DB::table('mutasipiutang')->insert([
                'tanggal' => now(),
                'mbid' => $v['mbid'],
                'ket' => "BAYAR {$jmlbyr} via: {$v['via']} {$v['ket']}",
                'utang' => 0,
                'bayar' => $jmlbyr,
                'sisa' => $utang - $jmlbyr,
                'opr' => $opr,
            ]);

            return null;
        });

        if ($gagal !== null) {
            return back()->withErrors(['jmlbyr' => $gagal]);
        }

        return redirect()->route('piutang.index')->with('success', 'Pembayaran piutang berhasil.');
    }
}
