<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk · Perdana</title>
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-full bg-gradient-to-br from-orange-50 via-orange-100 to-orange-200 font-sans text-slate-700 antialiased">
    <div class="relative flex min-h-screen items-center justify-center overflow-hidden p-4">
        {{-- Aksen latar lembut --}}
        <div aria-hidden="true" class="pointer-events-none absolute -left-40 -top-40 h-[24rem] w-[24rem] rounded-full bg-brand-200/50 blur-3xl"></div>
        <div aria-hidden="true" class="pointer-events-none absolute -bottom-40 -right-32 h-[24rem] w-[24rem] rounded-full bg-brand-300/40 blur-3xl"></div>

        <main class="relative grid w-full max-w-4xl overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-xl md:grid-cols-2">

            {{-- Panel brand (kiri, hanya desktop) --}}
            <aside class="relative hidden flex-col justify-between overflow-hidden bg-gradient-to-br from-brand-800 via-brand-700 to-brand-600 p-9 text-white md:flex">
                <div aria-hidden="true" class="pointer-events-none absolute inset-0 opacity-[0.08]"
                    style="background-image:radial-gradient(circle at 1px 1px, #fff 1px, transparent 0);background-size:22px 22px;"></div>

                <div class="relative">
                    <div class="flex items-center gap-3">
                        <span aria-hidden="true" class="flex h-12 w-12 items-center justify-center rounded-2xl bg-white/15 text-lg font-bold ring-1 ring-white/25 backdrop-blur">P</span>
                        <div class="leading-tight">
                            <p class="text-lg font-semibold tracking-tight">Perdana</p>
                            <p class="text-[12px] uppercase tracking-[0.18em] text-white/70">Sistem Penjualan</p>
                        </div>
                    </div>

                    <h2 class="mt-14 text-[30px] font-semibold leading-snug tracking-tight">
                        Kelola penjualan lebih<br>cepat, rapi, dan aman.
                    </h2>
                    <p class="mt-3 max-w-xs text-sm leading-relaxed text-white/80">
                        Penjualan, pembelian, stok, piutang, dan laporan dalam satu tempat.
                    </p>
                </div>

                <ul class="relative mt-10 space-y-3 text-sm text-white/90">
                    <li class="flex items-center gap-3">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-white/15 ring-1 ring-white/20">
                            <x-icon name="check" class="h-3.5 w-3.5" />
                        </span>
                        Transaksi penjualan &amp; pembelian
                    </li>
                    <li class="flex items-center gap-3">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-white/15 ring-1 ring-white/20">
                            <x-icon name="check" class="h-3.5 w-3.5" />
                        </span>
                        Pantau stok &amp; mutasi real-time
                    </li>
                    <li class="flex items-center gap-3">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-white/15 ring-1 ring-white/20">
                            <x-icon name="check" class="h-3.5 w-3.5" />
                        </span>
                        Kelola piutang &amp; laporan
                    </li>
                </ul>

                <p class="relative mt-10 text-[12px] text-white/60">&copy; {{ date('Y') }} Perdana — Sistem Penjualan</p>
            </aside>

            {{-- Panel form (kanan) --}}
            <section class="flex flex-col justify-center p-7 sm:p-10">
                {{-- Brand ringkas untuk mobile --}}
                <div class="mb-8 flex items-center gap-2.5 md:hidden">
                    <span aria-hidden="true" class="flex h-10 w-10 items-center justify-center rounded-xl bg-brand-700 text-base font-bold text-white shadow-sm">P</span>
                    <div class="leading-tight">
                        <p class="text-[16px] font-semibold tracking-tight text-slate-900">Perdana</p>
                        <p class="text-[11px] uppercase tracking-[0.14em] text-slate-400">Sistem Penjualan</p>
                    </div>
                </div>

                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Selamat datang kembali</h1>
                <p class="mt-1.5 text-sm text-slate-500">Masuk untuk melanjutkan ke dashboard.</p>

                @if($errors->has('login'))
                    <div class="mt-6 flex items-start gap-2.5 rounded-xl border border-red-200 bg-red-50 px-3.5 py-3 text-sm text-red-700" role="alert">
                        <x-icon name="alert" class="mt-0.5 h-4 w-4 shrink-0" />
                        <span>{{ $errors->first('login') }}</span>
                    </div>
                @endif

                <form method="POST" action="{{ route('login.post') }}" class="mt-7 space-y-5">
                    @csrf

                    <div>
                        <label for="username" class="mb-1.5 block text-[14px] font-medium text-slate-700">Username</label>
                        <div class="relative">
                            <span aria-hidden="true" class="pointer-events-none absolute inset-y-0 left-0 flex w-12 items-center justify-center text-slate-400">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" class="h-[18px] w-[18px]">
                                    <circle cx="12" cy="8" r="4" />
                                    <path d="M4 20a8 8 0 0 1 16 0" />
                                </svg>
                            </span>
                            <input type="text" id="username" name="username" value="{{ old('username') }}" required autofocus autocomplete="username"
                                placeholder="Masukkan username"
                                class="input h-12 w-full pl-11 text-sm">
                        </div>
                    </div>

                    <div>
                        <label for="password" class="mb-1.5 block text-[14px] font-medium text-slate-700">Password</label>
                        <div class="relative">
                            <span aria-hidden="true" class="pointer-events-none absolute inset-y-0 left-0 flex w-12 items-center justify-center text-slate-400">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" class="h-[18px] w-[18px]">
                                    <rect x="4" y="10.5" width="16" height="10" rx="2.2" />
                                    <path d="M8 10.5V7a4 4 0 0 1 8 0v3.5" />
                                </svg>
                            </span>
                            <input type="password" id="password" name="password" required autocomplete="current-password"
                                placeholder="Masukkan password"
                                class="input h-12 w-full pl-11 pr-11 text-sm">
                            <button type="button" id="toggle-password" aria-controls="password" aria-pressed="false"
                                aria-label="Tampilkan password"
                                class="absolute inset-y-0 right-0 flex w-12 cursor-pointer items-center justify-center rounded-r-lg text-slate-400 transition-colors duration-150 hover:text-slate-700 focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-brand-500">
                                <svg data-eye viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" class="h-[18px] w-[18px]">
                                    <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z" />
                                    <circle cx="12" cy="12" r="3" />
                                </svg>
                                <svg data-eye-off viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" class="hidden h-[18px] w-[18px]">
                                    <path d="M3 3l18 18" />
                                    <path d="M10.6 5.1A10.9 10.9 0 0 1 12 5c6.5 0 10 7 10 7a17.6 17.6 0 0 1-3.3 4.2M6.6 6.6A17.6 17.6 0 0 0 2 12s3.5 7 10 7a10.4 10.4 0 0 0 4.4-1" />
                                    <path d="M9.9 9.9a3 3 0 0 0 4.2 4.2" />
                                </svg>
                            </button>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary h-12 w-full text-sm">
                        <x-icon name="logout" class="h-4 w-4 -scale-x-100" />
                        Masuk
                    </button>
                </form>

                <p class="mt-8 text-center text-[13px] text-slate-400">
                    Akses khusus pengguna terdaftar. Lupa password? Hubungi admin.
                </p>
            </section>
        </main>
    </div>

    <script>
        // Toggle tampil/sembunyi password.
        (function () {
            const input = document.getElementById('password');
            const button = document.getElementById('toggle-password');
            if (!input || !button) return;

            const eye = button.querySelector('[data-eye]');
            const eyeOff = button.querySelector('[data-eye-off]');

            button.addEventListener('click', function () {
                const show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                button.setAttribute('aria-pressed', String(show));
                button.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
                eye.classList.toggle('hidden', show);
                eyeOff.classList.toggle('hidden', !show);
                input.focus();
            });
        })();
    </script>
</body>
</html>
