<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk · Perdana</title>
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-full bg-gradient-to-br from-orange-50 via-orange-100 to-orange-200 font-sans text-slate-700 antialiased">

    {{-- Latar: satu kartu di tengah (bukan split screen). Ornamen lembut kecil. --}}
    <div class="relative flex min-h-screen items-center justify-center overflow-hidden p-4">
        <div aria-hidden="true" class="pointer-events-none absolute -left-32 -top-32 h-80 w-80 rounded-full bg-brand-200/40 blur-3xl"></div>
        <div aria-hidden="true" class="pointer-events-none absolute -bottom-32 -right-28 h-80 w-80 rounded-full bg-brand-300/30 blur-3xl"></div>

        <main class="relative w-full max-w-md rounded-2xl border border-white/70 bg-white/85 p-6 shadow-2xl shadow-slate-900/10 backdrop-blur-xl sm:p-8">

            {{-- Brand: logo + nama aplikasi --}}
            <div class="flex items-center gap-3">
                <span aria-hidden="true" class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-brand-500 via-brand-600 to-brand-700 text-base font-bold text-white shadow-md shadow-brand-600/30">P</span>
                <div class="leading-tight">
                    <p class="text-[17px] font-semibold tracking-tight text-slate-900">Perdana</p>
                    <p class="text-[10.5px] uppercase tracking-[0.16em] text-slate-600">Sistem Penjualan</p>
                </div>
            </div>

            {{-- Judul + arahan --}}
            <h1 class="mt-6 text-[22px] font-semibold tracking-tight text-slate-900">Selamat datang kembali</h1>
            <p class="mt-1 text-sm text-slate-500">Masuk dengan username dan password Anda.</p>

            @if($errors->has('login'))
                <div class="mt-5 flex items-start gap-2.5 rounded-xl border border-red-200 bg-red-50 px-3.5 py-3 text-sm text-red-700" role="alert">
                    <x-icon name="alert" class="mt-0.5 h-4 w-4 shrink-0" />
                    <span>{{ $errors->first('login') }}</span>
                </div>
            @endif

            <form method="POST" action="{{ route('login.post') }}" class="mt-6 space-y-4">
                @csrf

                <div>
                    <label for="username" class="mb-1.5 block text-[14px] font-medium text-slate-700">Username</label>
                    <div class="relative">
                        <span aria-hidden="true" class="pointer-events-none absolute inset-y-0 left-0 flex w-12 items-center justify-center text-slate-500">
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
                        <span aria-hidden="true" class="pointer-events-none absolute inset-y-0 left-0 flex w-12 items-center justify-center text-slate-500">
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
                            class="absolute inset-y-0 right-0 flex w-12 cursor-pointer items-center justify-center rounded-r-lg text-slate-500 transition-colors duration-150 hover:text-slate-800 focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-brand-500">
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

                @php($turnstile = config('services.turnstile.enabled') ? config('services.turnstile.site_key') : '')

                @if($turnstile)
                <div>
                    <div class="cf-turnstile" data-sitekey="{{ $turnstile }}" data-theme="light"></div>
                    @error('cf-turnstile-response')
                        <p class="mt-1.5 text-[13px] text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                @endif

                <button type="submit" class="btn btn-primary h-12 w-full text-sm">
                    <x-icon name="arrow-right" class="h-4 w-4" />
                    Masuk
                </button>
            </form>

            <p class="mt-6 text-center text-[13px] text-slate-500">
                Akses khusus pengguna terdaftar. Lupa password? Hubungi admin.
            </p>
        </main>
    </div>

    @if(config('services.turnstile.enabled') && config('services.turnstile.site_key'))
        <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
    @endif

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