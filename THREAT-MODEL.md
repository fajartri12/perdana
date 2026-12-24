# Threat model: Perdana POS (perdanalaravel)
<!-- threat-model-format: 1 -->

## System

Aplikasi point-of-sale (POS) untuk satu usaha toko "Perdana": penjualan tunai/kredit, pembelian dari supplier, mutasi stok, piutang member, dan laporan/ekspor. Ditulis Laravel 13 di atas database MySQL lama (sebagian tabel MyISAM tanpa rollback). Dijalankan di XAMPP (Windows) dan diakses staf lewat browser (assumed: jaringan internal toko, satu tenant, bukan publik internet). Autentikasi memakai session kustom (bukan guard auth Laravel) dengan `USERNAME`/`TYPE` di session. Hanya `app/`, `routes/`, `resources/views/`, `config/`, `database/` yang dianggap berjalan; `tests/`, `vendor/`, `node_modules/` tidak dianggap bagian dari permukaan.

## Principals

- P1 Visitor tidak terautentikasi: memilih input pada form login (`/login` GET dan POST). Tidak tepercaya; hanya boleh mencapai `/login`.
- P2 Kasir/operator terautentikasi (TYPE bukan `admin`): memilih input pada penjualan, pembelian, produk (lihat), laporan, mutasi, piutang. Tepercaya untuk transaksi operasional, tidak untuk administrasi.
- P3 Pengguna berhak ubah harga (`privileged_users`: `leny`, `amir`, `ayni` di `config/perdana.php`): P2 dengan izin tambahan mengubah `hpp`/`harga`/`harga2` produk.
- P4 Admin (TYPE `admin`): P2 ditambah manajemen pengguna dan seluruh operasi produk. Tepercaya tertinggi di aplikasi.
- P5 Operator sistem (pemilik deploy, XAMPP, `.env`, `config/`): trusted penuh; bukan target.

## Assets

- A1 Integritas transaksi keuangan: baris `jualtrx`/`jualdtl`, `belitrx`/`belidtl`, `mutasistok`, `mutasipiutang`.
- A2 Harga & HPP produk (`produk.harga`, `harga2`, `hpp`): dasar margin; nilainya menentukan nilai transaksi.
- A3 Saldo piutang member (`member.utang`): uang yang masih harus dibayar pelanggan.
- A4 Kredensial pengguna (`users.password_hash`, `users.password` legacy md5): akses ke akun.
- A5 Identitas sesi (`USERNAME`, `TYPE`): menentukan otorisasi seluruh permukaan.

## Wanted

- W1 (assumed) Eskalasi dari P2 ke operasi admin-only: mengakses `/users/**`, atau menghapus/menyembunyikan produk. Where: S5, S4.
- W2 (assumed) Manipulasi keranjang/nota lintas pengguna: P2 memengaruhi atau menyimpan keranjang milik sesi/pengguna lain. Where: S2, S3.
- W3 (assumed) Bypass autentikasi atau sesi: lompat `/login`, session fixation, atau menembus pembatasan laju login. Where: S1.
- W4 (assumed) Manipulasi integritas keuangan oleh P2 non-privileged: mengubah harga/HPP, menjual melebihi stok, atau melewati batas pembayaran piutang. Where: S2, S4, S6, S7.
- W5 (assumed) Injeksi SQL atau XSS (reflected/stored) lewat parameter kueri yang dirender di halaman atau berkas ekspor. Where: S2-S8.
- W6 (assumed) Pemaparan kredensial atau penyimpanan kata sandi lemah yang bisa dipakai ulang. Where: S5, S1.

## Not wanted

- (kosong pada versi pertama. Pemilik belum menyatakan kelas yang diterima sebagai risiko. Tambahkan entri di sini hanya atas keputusan pemilik, dengan `Reason:` dan `Source:`.)

## Validation

- V1 Sebuah temuan menyebut principal yang lebih rendah tepercaya, permintaan/aksi yang dikendalikannya, jalur handler (berkas + simbol) sampai operasi, kontrol yang seharusnya menjaga, dan hasil konkret (mis. `jualdtl` bertambah / `users` terhapus untuk principal non-admin).
- V2 Perbedaan otorisasi dibuktikan dengan membandingkan middleware/handler pada rute sejenis; kontrol yang tidak ada harus ditunjukkan absen di `routes/web.php` dan controller terkait, bukan diasumsikan.
- V3 Integritas keuangan hanya temuan bila nilainya berubah tanpa kontrol yang dimaksudkan (mis. `bolehUbahHarga` absen, atau cek stok/piutang dilewati), bukan sekadar input tak lazim.
- V4 Bila fakta deployment (exposure jaringan, tenant, proxy) menentukan reachability, tandai `needs_validation` dan sebutkan fakta yang hilang.

## Surfaces

### S1 Login & autentikasi
- paths: `routes/web.php`, `app/Http/Controllers/AuthController.php`
- reached by: P1
- input: `username`, `password` (POST `/login`); header/CSRF token.
- invariants:
  - I1 `/login` POST dibatasi laju dan ber-CSRF. Enforced: `routes/web.php` `throttle:10,1`; middleware `web` (VerifyCsrfToken).
  - I2 Session diregenerasi saat login dan logout. Enforced: `AuthController` `authenticate`/`logout` (`session()->regenerate()`).
  - I3 Kata sandi diverifikasi dengan perbandingan hash konstan-waktu; md5 lama hanya fallback lalu di-upgrade. Enforced: `AuthController` `passwordCocok`.
- sinks: penulisan `users.password_hash` (upgrade), penetapan `SESSION USERNAME/NAME/TYPE`.

### S2 Penjualan & keranjang (tunai/kredit)
- paths: `app/Http/Controllers/PenjualanController.php`, `app/Services/KeranjangService.php`
- reached by: P2, P3, P4
- input: `kode`, `qty`, `member_mode`, `mbid`, `tpbyr`, parameter nota.
- invariants:
  - I4 Operasi keranjang hanya untuk nota milik sesi/pengguna ini. Enforced: `KeranjangService` `milikSesi`/`aktif`.
  - I5 Penyimpanan transaksi mengunci baris dan memeriksa stok sebelum menulis. Enforced: `PenjualanController` `store` (`lockForUpdate`, cek `stok`).
  - I6 Harga diambil dari `produk`, bukan dari input klien. Enforced: `PenjualanController` `addItem`.
- sinks: `jualtrx`/`jualdtl`, `mutasistok`, `mutasipiutang`, `produk.stok`.

### S3 Pembelian
- paths: `app/Http/Controllers/PembelianController.php`, `app/Services/KeranjangService.php`
- reached by: P2, P3, P4
- input: `kode`, `qty`, `harga`, `hpp`, `supplier_mode`, `supp_id`.
- invariants:
  - I7 Operasi keranjang hanya untuk nota milik sesi ini. Enforced: `KeranjangService` `milikSesi`.
  - I8 Penyimpanan mengunci dan memvalidasi item sebelum menulis. Enforced: `PembelianController` `store`.
- sinks: `belitrx`/`belidtl`, `mutasistok`, `produk.stok`, `suplier`.

### S4 Produk (baca, tulis, ekspor)
- paths: `app/Http/Controllers/ProdukController.php`, `app/Models/Produk.php`, `resources/views/produk/**`
- reached by: P2, P3, P4
- input: `keyword`, `jml`, `kode`, `nama`, `harga`, `harga2`, `hpp`, `kategori`, `stok`.
- invariants:
  - I9 Ubah/hapus/sembunyikan produk hanya admin (rute `admin.only` + cek handler). Enforced: `routes/web.php`, `ProdukController` `update`/`destroy`/`hide`.
  - I10 Perubahan `hpp`/`harga`/`harga2` hanya admin atau `privileged_users`. Enforced: `ProdukController` `bolehUbahHarga`.
  - I11 `stok` tidak boleh diubah langsung lewat form update. Enforced: `ProdukController` `update` (cek `stok`).
- sinks: `produk` (insert/update/delete), `mutasistok`, berkas ekspor `produk.excel`.

### S5 Manajemen pengguna
- paths: `app/Http/Controllers/UserController.php`, `app/Http/Middleware/AdminOnly.php`
- reached by: P4
- input: `keyword`, `username`, `name`, `password`, `type`.
- invariants:
  - I12 Seluruh `/users/**` hanya admin, di middleware dan handler. Enforced: `AdminOnly`; `UserController` `abort_unless(Session TYPE==='admin')`.
  - I13 Akun `admin` dan akun yang sedang dipakai tidak dapat dihapus. Enforced: `UserController` `destroy`.
- sinks: `users` (insert/delete), penyimpanan `password` (md5) dan `password_hash`.

### S6 Piutang
- paths: `app/Http/Controllers/PiutangController.php`
- reached by: P2, P3, P4
- input: `mbid`, `jmlbyr`, `via`, `ket`.
- invariants:
  - I14 Pembayaran tidak melebihi `utang`, dikunci per baris. Enforced: `PiutangController` `bayar` (`lockForUpdate`).
- sinks: `member.utang`, `mutasipiutang`.

### S7 Riwayat, laporan, ekspor, ubah detail nota
- paths: `app/Http/Controllers/HistoryController.php`, `resources/views/transaksi/**`
- reached by: P2, P3, P4
- input: `awal`, `akhir`, `keyword`, `jml`, `id`, `mode`, `items[*]`, `aksi`.
- invariants:
  - I15 Ubah/hapus detail hanya untuk nota kredit (`tpbyr===1`). Enforced: `HistoryController` `updateDetail`/`destroyDetail` (`abort_unless`).
  - I16 Penyesuaian stok/piutang mengikuti perubahan qty/harga. Enforced: `HistoryController` `updateDetail`.
- sinks: `jualdtl`, `mutasistok`, `mutasipiutang`, `member.utang`, berkas ekspor laporan.

### S8 Mutasi stok & piutang (baca)
- paths: `app/Http/Controllers/MutasiController.php`, `resources/views/mutasi/**`
- reached by: P2, P3, P4
- input: `awal`, `akhir`, `keyword`.
- invariants:
  - I17 Hanya baca; tidak menulis state. Enforced: `MutasiController` (`index`-like metode).
- sinks: tidak ada penulisan.

## Global invariants

- G1 Semua rute selain `/login` GET/POST berada di balik `legacy.auth` (wajib `Session USERNAME`). Enforced: `routes/web.php` (grup `legacy.auth`), `app/Http/Middleware/LegacyAuth.php`.
- G2 Rute tulis produk dan seluruh `/users/**` memakai `admin.only`. Enforced: `routes/web.php`, `app/Http/Middleware/AdminOnly.php`.
- G3 Kueri memakai query builder berparameter untuk nilai dari pengguna (tidak ada interpolasi SQL mentah). Enforced: seluruh controller (`DB::table(...)` dengan binding `where`/`insert`).
- G4 Output dinamis di Blade di-escape dengan `{{ }}` (tidak ada `{!! !!}` untuk data pengguna). Enforced: `resources/views/**`.
- G5 Aksi mutasi memakai POST/DELETE ber-CSRF (middleware `web`). Enforced: `routes/web.php`, form `@csrf`.
