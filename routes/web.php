<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\HistoryController;
use App\Http\Controllers\MutasiController;
use App\Http\Controllers\PembelianController;
use App\Http\Controllers\PenjualanController;
use App\Http\Controllers\PiutangController;
use App\Http\Controllers\ProdukController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/login', [AuthController::class, 'login'])->name('login');
Route::post('/login', [AuthController::class, 'authenticate'])
    ->middleware('throttle:10,1')
    ->name('login.post');

Route::middleware('legacy.auth')->group(function () {
    Route::get('/', fn () => redirect()->route('penjualan.index'));

    Route::get('/penjualan', [PenjualanController::class, 'index'])->defaults('mode', 1)->name('penjualan.index');
    Route::get('/partai', [PenjualanController::class, 'index'])->defaults('mode', 2)->name('partai.index');
    Route::get('/penjualan/cari-produk/{mode}', [PenjualanController::class, 'cariProduk'])->name('penjualan.product.search');
    Route::post('/penjualan/item', [PenjualanController::class, 'addItem'])->defaults('mode', 1)->name('penjualan.item');
    Route::delete('/penjualan/item/{kode}', [PenjualanController::class, 'removeItem'])->defaults('mode', 1)->name('penjualan.item.remove');
    Route::post('/penjualan/simpan', [PenjualanController::class, 'store'])->defaults('mode', 1)->name('penjualan.store');
    Route::post('/partai/item', [PenjualanController::class, 'addItem'])->defaults('mode', 2)->name('partai.item');
    Route::delete('/partai/item/{kode}', [PenjualanController::class, 'removeItem'])->defaults('mode', 2)->name('partai.item.remove');
    Route::post('/partai/simpan', [PenjualanController::class, 'store'])->defaults('mode', 2)->name('partai.store');

    Route::get('/pembelian', [PembelianController::class, 'index'])->name('pembelian.index');
    Route::get('/pembelian/cari-produk', [PembelianController::class, 'cariProduk'])->name('pembelian.product.search');
    Route::post('/pembelian/item', [PembelianController::class, 'addItem'])->name('pembelian.item');
    Route::delete('/pembelian/item/{kode}', [PembelianController::class, 'removeItem'])->name('pembelian.item.remove');
    Route::post('/pembelian/simpan', [PembelianController::class, 'store'])->name('pembelian.store');

    Route::get('/produk', [ProdukController::class, 'index'])->name('produk.index');
    Route::get('/produk/export', [ProdukController::class, 'export'])->name('produk.export');

    Route::middleware('admin.only')->group(function () {
        Route::post('/produk', [ProdukController::class, 'store'])->name('produk.store');
        Route::put('/produk/{kode}', [ProdukController::class, 'update'])->name('produk.update');
        Route::post('/produk/{kode}/hapus', [ProdukController::class, 'destroy'])->name('produk.destroy');
        Route::post('/produk/{kode}/sembunyikan', [ProdukController::class, 'hide'])->name('produk.hide');

        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::delete('/users/{username}', [UserController::class, 'destroy'])->name('users.destroy');
    });

    Route::get('/mutasi/stok', [MutasiController::class, 'stok'])->name('mutasi.stok');
    Route::get('/mutasi/piutang', [MutasiController::class, 'piutang'])->name('mutasi.piutang');

    Route::get('/piutang', [PiutangController::class, 'index'])->name('piutang.index');
    Route::post('/piutang/bayar', [PiutangController::class, 'bayar'])->name('piutang.bayar');

    foreach (['credit' => 'credit', 'cash' => 'cash', 'pembelian' => 'pembelian'] as $kode => $segment) {
        Route::get("/history/$segment", [HistoryController::class, 'index'])
            ->defaults('mode', $kode)
            ->name("history.$kode");
        Route::get("/laporan/$segment", [HistoryController::class, 'index'])
            ->defaults('mode', $kode)
            ->defaults('section', 'laporan')
            ->name("laporan.$kode");
    }

    Route::get('/history/{mode}/{id}', [HistoryController::class, 'show'])->name('history.show');
    Route::put('/history/{mode}/{id}/detail', [HistoryController::class, 'updateDetail'])->name('history.detail.update');
    Route::delete('/history/{mode}/{id}/detail', [HistoryController::class, 'destroyDetail'])->name('history.detail.destroy');
    Route::get('/laporan/{mode}/export', [HistoryController::class, 'export'])->name('laporan.export');
    Route::get('/laporan/{mode}/{id}', [HistoryController::class, 'show'])
        ->defaults('section', 'laporan')
        ->name('laporan.show');

    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});
