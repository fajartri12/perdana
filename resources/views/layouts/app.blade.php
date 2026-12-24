<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Perdana')</title>
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-full bg-gradient-to-br from-orange-50 via-orange-100 to-orange-200 font-sans text-[12px] text-slate-700 antialiased">
    {{-- Latar gelap di belakang drawer (khusus layar kecil) --}}
    <div id="sidebar-backdrop" aria-hidden="true"
        class="fixed inset-0 z-30 hidden bg-slate-900/40 md:hidden"
        onclick="tutupSidebar()"></div>

    {{-- Kerangka: sidebar penuh di kiri (layar >= md), kolom konten sisanya. --}}
    <div class="md:flex md:h-screen md:overflow-hidden">

        {{-- Sidebar: full-height di layar md+, drawer off-canvas di layar kecil. --}}
        <aside id="app-sidebar" aria-label="Menu samping"
            class="fixed top-0 bottom-0 left-0 z-40 flex w-72 max-w-[85vw] -translate-x-full flex-col overflow-y-auto bg-white shadow-2xl transition-transform duration-200 ease-out
                   md:static md:z-auto md:h-screen md:shrink-0 md:translate-x-0 md:border-r md:border-white/70 md:bg-white/70 md:shadow-none md:backdrop-blur-xl">
            <x-sidebar />
        </aside>

        {{-- Kolom konten: scroll sendiri, sidebar tetap penuh di sebelahnya. --}}
        <div class="flex min-w-0 flex-1 flex-col md:h-screen md:overflow-y-auto">

            {{-- Layar kecil: bilah atas kaca berisi brand dan tombol buka menu --}}
            <div class="w-full px-3 pt-3 md:hidden">
                <div class="flex items-center justify-between gap-3 rounded-2xl border border-white/60 bg-white/55 px-3 py-2 shadow-lg shadow-slate-900/5 backdrop-blur-xl">
                    <a href="{{ route('penjualan.index') }}"
                        class="flex items-center gap-2.5 rounded-xl focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500">
                        <span aria-hidden="true"
                            class="flex h-9 w-9 items-center justify-center rounded-xl bg-gradient-to-br from-brand-500 via-brand-600 to-brand-700 text-sm font-bold text-white shadow-md shadow-brand-600/30">P</span>
                        <span class="leading-tight">
                            <span class="block text-[15px] font-semibold tracking-tight text-slate-900">Perdana</span>
                            <span class="block text-[10px] uppercase tracking-[0.16em] text-slate-600">Sistem Penjualan</span>
                        </span>
                    </a>
                    <button type="button" id="menu-toggle" aria-expanded="false" aria-controls="app-sidebar" onclick="bukaSidebar()"
                        class="flex min-h-11 cursor-pointer items-center gap-2 rounded-xl border border-slate-200 bg-white/80 px-3.5 text-[13px] font-semibold text-slate-700 transition-colors duration-150 hover:bg-white hover:text-slate-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500">
                        <x-icon name="menu" class="h-5 w-5 text-brand-600" />
                        Menu
                    </button>
                </div>
            </div>

            {{-- Konten utama --}}
            <div class="mx-auto w-full max-w-[1600px] flex-1 px-3 pb-4 pt-3 md:px-5 md:pb-3 md:pt-5">
                <main id="main-content" class="min-w-0 w-full">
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

            <footer class="mx-auto flex w-full max-w-[1600px] items-center justify-between px-3 pb-4 text-[11px] text-slate-500 md:px-5">
                <span>Perdana · Sistem Penjualan</span>
                <span>Laravel + Tailwind</span>
            </footer>
        </div>
    </div>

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

        // Ciutkan/lebarkan sidebar di desktop. Sidebar dibuka ulang selalu
        // dalam keadaan penuh: state ciut tidak disimpan, jadi tidak bisa
        // "nyangkut" sempit dari sesi sebelumnya. Tombolnya tetap berfungsi.
        const aside = document.getElementById('app-sidebar');
        const collapseBtn = document.getElementById('sidebar-collapse');

        function setCollapsed(collapsed) {
            if (!aside) return;
            aside.classList.toggle('is-collapsed', collapsed);
            collapseBtn?.setAttribute('aria-expanded', String(!collapsed));
            collapseBtn?.setAttribute('aria-label', collapsed ? 'Lebarkan menu' : 'Ciutkan menu');
        }

        collapseBtn?.addEventListener('click', () => {
            setCollapsed(!aside.classList.contains('is-collapsed'));
        });

        // Tutup dengan tombol Escape.
        document.addEventListener('keydown', function (e) {
            const backdrop = document.getElementById('sidebar-backdrop');
            if (e.key === 'Escape' && backdrop && !backdrop.classList.contains('hidden')) {
                tutupSidebar();
            }
        });

        // Reset saat layar melebar ke md (>=).
        window.addEventListener('resize', function () {
            if (window.innerWidth >= 768) {
                document.body.style.overflow = '';
                document.getElementById('sidebar-backdrop')?.classList.add('hidden');
                document.getElementById('app-sidebar')?.classList.add('-translate-x-full');
            }
        });
    </script>
</body>
</html>