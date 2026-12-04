<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Perdana')</title>
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-full bg-gradient-to-br from-orange-50 via-orange-100 to-orange-200 font-sans text-[12px] text-slate-700 antialiased">
    {{-- Latar gelap di belakang drawer (khusus mobile) --}}
    <div id="sidebar-backdrop" aria-hidden="true"
        class="fixed inset-0 z-30 hidden bg-slate-900/50 lg:hidden"
        onclick="tutupSidebar()"></div>

    <div class="mx-auto flex w-full max-w-[1600px] flex-col items-start gap-3 p-3 lg:flex-row lg:gap-5 lg:p-5">
        {{-- Mobile: tombol Menu untuk membuka drawer --}}
        <div class="w-full lg:hidden">
            <button type="button" id="menu-toggle" aria-expanded="false" aria-controls="app-sidebar"
                onclick="bukaSidebar()"
                class="flex min-h-11 w-full cursor-pointer items-center gap-2.5 rounded-xl border border-slate-800 bg-slate-900 px-4 py-2.5 text-[14px] font-semibold text-white shadow-sm transition-colors duration-150 hover:bg-slate-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-400">
                <x-icon name="menu" class="h-5 w-5 text-brand-300" />
                Menu
            </button>
        </div>

        {{-- Drawer sidebar: off-canvas di mobile, sticky di desktop --}}
        <aside id="app-sidebar" aria-label="Menu samping"
            class="fixed top-0 bottom-0 left-0 z-40 w-72 max-w-[85vw] -translate-x-full overflow-y-auto bg-slate-950 p-2 shadow-xl transition-transform duration-200 ease-out lg:sticky lg:top-[72px] lg:bottom-auto lg:left-auto lg:z-auto lg:w-60 lg:max-w-none lg:max-h-[calc(100vh-88px)] lg:translate-x-0 lg:overflow-y-auto lg:bg-transparent lg:p-0 lg:shadow-none">
            <div class="mb-1 flex items-center justify-between px-1 lg:hidden">
                <span class="text-[11px] font-semibold uppercase tracking-[0.1em] text-slate-400">Menu</span>
                <button type="button" onclick="tutupSidebar()" aria-label="Tutup menu"
                    class="flex h-10 w-10 cursor-pointer items-center justify-center rounded-lg text-slate-400 transition-colors duration-150 hover:bg-slate-800 hover:text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-400">
                    <x-icon name="x" class="h-5 w-5" />
                </button>
            </div>
            <x-sidebar />
        </aside>

        <main id="main-content" class="min-w-0 w-full flex-1">
            @if(session('success'))
                <div class="alert alert-success" role="status">{{ session('success') }}</div>
            @endif

            @if($errors->any())
                <div class="alert alert-danger" role="alert">
                    @foreach($errors->all() as $err)
                        <div>{{ $err }}</div>
                    @endforeach
                </div>
            @endif

            @yield('content')
        </main>
    </div>

    <footer class="mx-auto flex w-full max-w-[1600px] items-center justify-between px-3 pb-4 text-[11px] text-slate-400 lg:px-5">
        <span>Perdana — Sistem Penjualan</span>
        <span>Laravel + Tailwind</span>
    </footer>

    @yield('scripts')

    <script>
        // Drawer sidebar untuk layar kecil: buka/tutup dengan backdrop dan kunci scroll.
        function bukaSidebar() {
            const aside = document.getElementById('app-sidebar');
            const backdrop = document.getElementById('sidebar-backdrop');
            const btn = document.getElementById('menu-toggle');
            if (!aside) return;

            aside.classList.remove('-translate-x-full');
            backdrop?.classList.remove('hidden');
            btn?.setAttribute('aria-expanded', 'true');
            document.body.style.overflow = 'hidden';
            aside.querySelector('a, button')?.focus();
        }

        function tutupSidebar() {
            const aside = document.getElementById('app-sidebar');
            const backdrop = document.getElementById('sidebar-backdrop');
            const btn = document.getElementById('menu-toggle');
            if (!aside) return;

            aside.classList.add('-translate-x-full');
            backdrop?.classList.add('hidden');
            btn?.setAttribute('aria-expanded', 'false');
            document.body.style.overflow = '';
            btn?.focus();
        }

        // Tutup dengan tombol Escape.
        document.addEventListener('keydown', function (e) {
            const backdrop = document.getElementById('sidebar-backdrop');
            if (e.key === 'Escape' && backdrop && !backdrop.classList.contains('hidden')) {
                tutupSidebar();
            }
        });

        // Reset saat layar melebar ke desktop (>= lg).
        window.addEventListener('resize', function () {
            if (window.innerWidth >= 1024) {
                document.body.style.overflow = '';
                document.getElementById('sidebar-backdrop')?.classList.add('hidden');
                document.getElementById('app-sidebar')?.classList.add('-translate-x-full');
            }
        });
    </script>
</body>
</html>
