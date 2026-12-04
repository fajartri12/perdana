<?php

namespace Tests\Support;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Skema legacy Perdana versi minimal untuk test berbasis sqlite in-memory.
 * Kolom disesuaikan dengan MariaDB (tmp: tanpa kolom pemilik, id auto-increment).
 */
trait SkemaPerdana
{
    protected function buatSkema(): void
    {
        Schema::create('users', function (Blueprint $t) {
            $t->string('username')->primary();
            $t->string('password', 32);
            $t->string('password_hash', 255)->nullable();
            $t->string('name');
            $t->string('type')->default('admin');
        });

        Schema::create('member', function (Blueprint $t) {
            $t->increments('mbid');
            $t->string('nama');
            $t->double('utang')->default(0);
            $t->integer('status');
        });

        Schema::create('produk', function (Blueprint $t) {
            $t->string('kode')->primary();
            $t->string('nama');
            $t->double('harga');
            $t->double('harga2');
            $t->double('hpp');
            $t->double('stok');
            $t->integer('tampil')->default(1);
            $t->integer('kategori')->default(1);
            $t->text('desk')->nullable();
        });

        Schema::create('jualtrx', function (Blueprint $t) {
            $t->increments('idjual');
            $t->string('nota');
            $t->integer('mbid');
            $t->string('opr');
            $t->integer('tpbyr');
            $t->dateTime('tgjual');
        });

        Schema::create('jualdtl', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('idjual');
            $t->string('kode');
            $t->double('hpp');
            $t->double('harga');
            $t->double('qty');
        });

        Schema::create('jualdtl_temp', function (Blueprint $t) {
            $t->increments('id');
            $t->string('nota');
            $t->string('kode');
            $t->double('hpp');
            $t->double('harga');
            $t->double('qty');
        });

        Schema::create('belitrx', function (Blueprint $t) {
            $t->increments('idbeli');
            $t->string('nota');
            $t->string('supp_id');
            $t->string('opr');
            $t->dateTime('tglbeli');
        });

        Schema::create('belidtl', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('idbeli');
            $t->string('kode');
            $t->double('hpp');
            $t->double('harga');
            $t->double('qty');
        });

        Schema::create('belidtl_temp', function (Blueprint $t) {
            $t->increments('id');
            $t->string('nota');
            $t->string('kode');
            $t->double('hpp');
            $t->double('harga');
            $t->double('qty');
        });

        Schema::create('suplier', function (Blueprint $t) {
            $t->string('supp_id')->primary();
        });

        Schema::create('mutasistok', function (Blueprint $t) {
            $t->increments('id');
            $t->dateTime('tanggal');
            $t->string('kode');
            $t->integer('tipe');
            $t->string('ket')->nullable();
            $t->double('masuk')->default(0);
            $t->double('keluar')->default(0);
            $t->double('sisa')->default(0);
            $t->string('opr')->nullable();
        });

        Schema::create('mutasipiutang', function (Blueprint $t) {
            $t->increments('id');
            $t->dateTime('tanggal');
            $t->integer('mbid');
            $t->string('ket')->nullable();
            $t->double('utang')->default(0);
            $t->double('bayar')->default(0);
            $t->double('sisa')->default(0);
            $t->string('opr')->nullable();
        });

        Schema::create('log_aktivitas', function (Blueprint $t) {
            $t->increments('id');
            $t->dateTime('tanggal');
            $t->string('exec')->nullable();
            $t->string('aksi')->nullable();
            $t->string('file')->nullable();
            $t->string('host')->nullable();
        });
    }
}
