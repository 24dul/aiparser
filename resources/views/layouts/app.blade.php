<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Daily Report RWWD AI')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'ui-sans-serif', 'system-ui', 'sans-serif'],
                        mono: ['"JetBrains Mono"', 'ui-monospace', 'SFMono-Regular', 'monospace'],
                    },
                    boxShadow: {
                        'soft': '0 2px 10px -3px rgba(15, 23, 42, 0.06), 0 4px 20px -6px rgba(15, 23, 42, 0.04)',
                        'card': '0 1px 3px rgba(15, 23, 42, 0.04), 0 8px 24px -12px rgba(15, 23, 42, 0.08)',
                        'glow-emerald': '0 8px 24px -6px rgba(16, 185, 129, 0.35)',
                    }
                }
            }
        }
    </script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.1/dist/cdn.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
    <style>
        :root {
            color-scheme: light;
            accent-color: #059669;
            --scrollbar-thumb: #64748b;
            --scrollbar-track: #e2e8f0;
        }
        [x-cloak] { display: none !important; }
        ::selection {
            background: rgba(16, 185, 129, 0.22);
            color: #064e3b;
        }
        .app-bg {
            background-color: #f1f5f9;
            background-image:
                radial-gradient(at 0% 0%, rgba(16, 185, 129, 0.06) 0px, transparent 42%),
                radial-gradient(at 100% 0%, rgba(14, 165, 233, 0.05) 0px, transparent 40%);
        }
        .sidebar-surface {
            background: linear-gradient(180deg, #0b1120 0%, #0f172a 55%, #0c1424 100%);
        }
        .scroller {
            scrollbar-color: var(--scrollbar-thumb) var(--scrollbar-track);
        }
        @supports not (scrollbar-color: auto) {
            .scroller { scrollbar-width: auto; }
            .scroller::-webkit-scrollbar { width: 10px; height: 10px; }
            .scroller::-webkit-scrollbar-track { background: var(--scrollbar-track); }
            .scroller::-webkit-scrollbar-thumb { background: var(--scrollbar-thumb); border-radius: 6px; border: 2px solid var(--scrollbar-track); }
        }
        .table-sticky thead {
            position: sticky;
            inset-block-start: 0;
            z-index: 10;
        }
        textarea {
            resize: vertical;
        }
        input:not([type="checkbox"]):not([type="radio"]):not([type="range"]):user-invalid,
        textarea:user-invalid {
            border-color: #f43f5e;
        }
    </style>
</head>
<body class="app-bg text-slate-800 antialiased font-sans min-h-full" x-data="{ sidebarOpen: false }">

<div class="min-h-screen flex">
    <!-- Mobile Backdrop -->
    <div x-show="sidebarOpen" x-cloak
         x-transition.opacity
         @click="sidebarOpen = false"
         class="fixed inset-0 bg-slate-950/60 backdrop-blur-xs z-30 lg:hidden"></div>

    <!-- Sidebar -->
    <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
           class="fixed lg:sticky lg:top-0 lg:h-screen inset-y-0 left-0 z-40 w-[268px] sidebar-surface text-slate-100 flex flex-col transition-transform duration-200 lg:translate-x-0 shrink-0 border-r border-slate-800/80 shadow-xl">

        <!-- Brand Header -->
        <div class="h-[68px] flex items-center justify-between px-5 border-b border-slate-800/80">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-3 group">
                <div class="relative w-10 h-10 rounded-xl bg-gradient-to-br from-emerald-400 via-emerald-500 to-teal-600 flex items-center justify-center text-white shadow-glow-emerald transition-transform group-hover:scale-105">
                    <i class="fa-solid fa-helmet-safety text-base"></i>
                    <span class="absolute -bottom-0.5 -right-0.5 w-3 h-3 rounded-full bg-emerald-400 ring-2 ring-slate-900"></span>
                </div>
                <div>
                    <div class="font-extrabold text-[15px] tracking-tight text-white leading-tight">RWWD CONTROL</div>
                    <div class="text-[11px] text-emerald-400/90 font-semibold tracking-wide">AI Project Control</div>
                </div>
            </a>
            <button type="button" @click="sidebarOpen = false" class="lg:hidden p-1.5 text-slate-400 hover:text-white rounded-lg hover:bg-slate-800" aria-label="Tutup menu">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <!-- Navigation -->
        <nav class="flex-1 px-3.5 py-5 space-y-1 overflow-y-auto scroller text-[13px]">
            <p class="px-3 text-[10px] font-bold uppercase tracking-[0.14em] text-slate-500 mb-2">Operasional</p>

            @php
                $navBase = 'group relative flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition-all duration-150 font-medium';
                $navActive = 'bg-gradient-to-r from-emerald-500/20 to-teal-500/10 text-white font-semibold ring-1 ring-emerald-500/30 shadow-sm';
                $navIdle = 'text-slate-400 hover:bg-slate-800/70 hover:text-slate-100';
            @endphp

            <a href="{{ route('dashboard') }}"
               class="{{ $navBase }} {{ request()->routeIs('dashboard') ? $navActive : $navIdle }}">
                @if(request()->routeIs('dashboard'))
                    <span class="absolute left-0 top-2 bottom-2 w-1 rounded-r-full bg-emerald-400"></span>
                @endif
                <span class="w-7 h-7 rounded-lg flex items-center justify-center {{ request()->routeIs('dashboard') ? 'bg-emerald-500/20 text-emerald-400' : 'bg-slate-800/70 text-slate-400 group-hover:text-emerald-400' }}">
                    <i class="fa-solid fa-chart-pie text-xs"></i>
                </span>
                <span>Dashboard</span>
            </a>

            <a href="{{ route('ai.index') }}"
               class="{{ $navBase }} {{ request()->routeIs('ai.*') ? $navActive : $navIdle }}">
                @if(request()->routeIs('ai.*'))
                    <span class="absolute left-0 top-2 bottom-2 w-1 rounded-r-full bg-emerald-400"></span>
                @endif
                <span class="w-7 h-7 rounded-lg flex items-center justify-center {{ request()->routeIs('ai.*') ? 'bg-emerald-500/20 text-emerald-400' : 'bg-slate-800/70 text-slate-400 group-hover:text-emerald-400' }}">
                    <i class="fa-solid fa-wand-magic-sparkles text-xs"></i>
                </span>
                <span class="flex-1">Smart AI Paste</span>
                <span class="text-[9px] font-bold uppercase px-1.5 py-0.5 rounded-md bg-emerald-500/15 text-emerald-300 border border-emerald-500/25">AI</span>
            </a>

            <a href="{{ route('reports.queue') }}"
               class="{{ $navBase }} {{ request()->routeIs('reports.queue') ? $navActive : $navIdle }}">
                @if(request()->routeIs('reports.queue'))
                    <span class="absolute left-0 top-2 bottom-2 w-1 rounded-r-full bg-emerald-400"></span>
                @endif
                <span class="w-7 h-7 rounded-lg flex items-center justify-center {{ request()->routeIs('reports.queue') ? 'bg-emerald-500/20 text-emerald-400' : 'bg-slate-800/70 text-slate-400 group-hover:text-emerald-400' }}">
                    <i class="fa-brands fa-whatsapp text-sm"></i>
                </span>
                <span class="flex-1">Antrean WA Bot</span>
                @if(($pendingQueueCount ?? 0) > 0)
                    <span class="px-2 py-0.5 text-[11px] font-bold rounded-full bg-amber-400 text-slate-950 shadow-sm">
                        {{ $pendingQueueCount }}
                    </span>
                @endif
            </a>

            <a href="{{ route('reports.index') }}"
               class="{{ $navBase }} {{ request()->routeIs('reports.index', 'reports.create', 'reports.edit') ? $navActive : $navIdle }}">
                @if(request()->routeIs('reports.index', 'reports.create', 'reports.edit'))
                    <span class="absolute left-0 top-2 bottom-2 w-1 rounded-r-full bg-emerald-400"></span>
                @endif
                <span class="w-7 h-7 rounded-lg flex items-center justify-center {{ request()->routeIs('reports.index', 'reports.create', 'reports.edit') ? 'bg-emerald-500/20 text-emerald-400' : 'bg-slate-800/70 text-slate-400 group-hover:text-emerald-400' }}">
                    <i class="fa-solid fa-table-list text-xs"></i>
                </span>
                <span>Data Laporan &amp; Excel</span>
            </a>

            <div class="pt-5">
                <p class="px-3 text-[10px] font-bold uppercase tracking-[0.14em] text-slate-500 mb-2">Master Data</p>
            </div>

            <a href="{{ route('master.equipments') }}"
               class="{{ $navBase }} {{ request()->routeIs('master.equipments*') ? $navActive : $navIdle }}">
                @if(request()->routeIs('master.equipments*'))
                    <span class="absolute left-0 top-2 bottom-2 w-1 rounded-r-full bg-emerald-400"></span>
                @endif
                <span class="w-7 h-7 rounded-lg flex items-center justify-center {{ request()->routeIs('master.equipments*') ? 'bg-emerald-500/20 text-emerald-400' : 'bg-slate-800/70 text-slate-400 group-hover:text-emerald-400' }}">
                    <i class="fa-solid fa-truck-monster text-xs"></i>
                </span>
                <span>Master Equipment</span>
            </a>

            <a href="{{ route('master.personnels') }}"
               class="{{ $navBase }} {{ request()->routeIs('master.personnels*') ? $navActive : $navIdle }}">
                @if(request()->routeIs('master.personnels*'))
                    <span class="absolute left-0 top-2 bottom-2 w-1 rounded-r-full bg-emerald-400"></span>
                @endif
                <span class="w-7 h-7 rounded-lg flex items-center justify-center {{ request()->routeIs('master.personnels*') ? 'bg-emerald-500/20 text-emerald-400' : 'bg-slate-800/70 text-slate-400 group-hover:text-emerald-400' }}">
                    <i class="fa-solid fa-users-gear text-xs"></i>
                </span>
                <span>Master Personel</span>
            </a>
        </nav>

        <!-- AI Engine Status Card -->
        <div class="px-3.5 pb-3">
            <div class="rounded-xl bg-slate-900/90 border border-slate-800/90 p-3">
                <div class="flex items-center justify-between text-[11px]">
                    <span class="text-slate-400 font-medium flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                        Engine AI Aktif
                    </span>
                    <span class="text-[10px] text-slate-500 font-semibold">Groq</span>
                </div>
                <div class="mt-1.5 text-[11px] font-mono font-semibold text-emerald-300 truncate" title="{{ config('gemini.model', 'qwen/qwen3.8-27b') }}">
                    {{ config('gemini.model', 'qwen/qwen3.8-27b') }}
                </div>
            </div>
        </div>

        <!-- User Profile & Logout -->
        <div class="px-3.5 pb-4 pt-3 border-t border-slate-800/80">
            <div class="flex items-center justify-between gap-2 px-2 py-1.5 rounded-xl bg-slate-800/40">
                <div class="flex items-center gap-2.5 min-w-0">
                    @php
                        $userName = auth()->user()->name ?? 'Admin RWWD';
                        $initials = collect(explode(' ', trim($userName)))->map(fn($p) => strtoupper(substr($p, 0, 1)))->take(2)->implode('');
                    @endphp
                    <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-slate-700 to-slate-800 border border-slate-600/60 flex items-center justify-center text-xs font-bold text-emerald-300 shrink-0">
                        {{ $initials ?: 'AD' }}
                    </div>
                    <div class="min-w-0">
                        <div class="text-xs font-semibold text-slate-100 truncate">{{ $userName }}</div>
                        <div class="text-[10px] text-slate-400 truncate">{{ auth()->user()->email ?? '' }}</div>
                    </div>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" title="Logout"
                            class="p-2 rounded-lg text-slate-400 hover:text-rose-300 hover:bg-rose-500/15 transition cursor-pointer">
                        <i class="fa-solid fa-right-from-bracket text-xs"></i>
                    </button>
                </form>
            </div>
        </div>
    </aside>

    <!-- Main Content -->
    <div class="flex-1 flex flex-col min-w-0">
        <!-- Glassmorphic Topbar -->
        <header class="h-[68px] bg-white/85 backdrop-blur-md border-b border-slate-200/80 flex items-center justify-between px-4 lg:px-8 sticky top-0 z-20">
            <div class="flex items-center gap-3 min-w-0">
                <button type="button" @click="sidebarOpen = !sidebarOpen"
                        class="lg:hidden p-2 rounded-xl text-slate-600 hover:bg-slate-100 border border-slate-200/80" aria-label="Buka menu">
                    <i class="fa-solid fa-bars text-base"></i>
                </button>
                <div class="min-w-0">
                    <h1 class="text-base sm:text-lg font-extrabold text-slate-900 tracking-tight truncate">@yield('header', 'Dashboard')</h1>
                    @hasSection('subheader')
                        <p class="text-[11px] text-slate-500 hidden sm:block truncate">@yield('subheader')</p>
                    @endif
                </div>
            </div>

            <div class="flex items-center gap-2.5 shrink-0">
                <div class="hidden xl:flex items-center gap-2 px-3 py-1.5 rounded-lg bg-slate-100/90 border border-slate-200/70 text-[11px] font-medium text-slate-600">
                    <i class="fa-regular fa-calendar text-emerald-600"></i>
                    <span>{{ now()->translatedFormat('D, d M Y') }}</span>
                </div>
                <a href="{{ route('ai.index') }}"
                   class="hidden sm:inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-500 hover:to-teal-500 text-white text-xs font-bold shadow-glow-emerald transition-all">
                    <i class="fa-solid fa-wand-magic-sparkles"></i>
                    <span>Input Chat AI</span>
                </a>
                <a href="{{ route('reports.export', array_filter(['month' => request('month', now()->format('Y-m')), 'report_date' => request('report_date'), 'supervisor' => request('supervisor')])) }}"
                   class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold shadow-sm transition-all">
                    <i class="fa-solid fa-file-excel text-emerald-400"></i>
                    <span class="hidden sm:inline">Export Excel</span>
                </a>
            </div>
        </header>

        <!-- Page Body -->
        <main class="flex-1 p-4 sm:p-6 lg:p-8 max-w-full">
            @if(session('success'))
                <div x-data="{ open: true }" x-show="open" x-transition
                     class="mb-6 p-4 rounded-2xl bg-emerald-50/95 border border-emerald-200/90 text-emerald-900 flex items-center justify-between gap-3 shadow-soft">
                    <div class="flex items-center gap-3">
                        <span class="w-8 h-8 rounded-xl bg-emerald-600 text-white flex items-center justify-center shrink-0">
                            <i class="fa-solid fa-check text-xs"></i>
                        </span>
                        <div class="text-sm font-semibold">{{ session('success') }}</div>
                    </div>
                    <button type="button" @click="open = false" class="p-1.5 text-emerald-600 hover:bg-emerald-100 rounded-lg" aria-label="Tutup">
                        <i class="fa-solid fa-xmark text-xs"></i>
                    </button>
                </div>
            @endif

            @if(session('compliance_alerts'))
                @foreach(session('compliance_alerts') as $alert)
                    <div x-data="{ open: true, copied: false, expanded: false }" x-show="open" x-transition
                         class="mb-6 p-4 sm:p-5 rounded-2xl bg-amber-50/95 border border-amber-300/90 text-amber-950 shadow-soft">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-start gap-3 min-w-0 flex-1">
                                <span class="w-9 h-9 rounded-xl bg-amber-500 text-white flex items-center justify-center shrink-0 mt-0.5">
                                    <i class="fa-solid fa-triangle-exclamation text-sm"></i>
                                </span>
                                <div class="min-w-0 flex-1">
                                    <div class="text-sm font-extrabold text-amber-950">
                                        Perhatian: Baru {{ $alert['reported_units'] }}/{{ $alert['total_units'] }} alat terlaporkan untuk tgl {{ $alert['formatted_date'] }}
                                        <span class="ml-1.5 inline-flex items-center px-2 py-0.5 rounded-full bg-amber-200/80 text-amber-950 text-[11px] font-bold">
                                            {{ $alert['missing_unit_count'] }} alat belum lapor
                                        </span>
                                    </div>
                                    <p class="text-xs text-amber-900 mt-1">
                                        @if($alert['missing_sup_count'] > 0)
                                            Supervisor belum lapor ({{ $alert['missing_sup_count'] }}): <strong>{{ implode(', ', array_slice($alert['missing_sups'], 0, 5)) }}{{ $alert['missing_sup_count'] > 5 ? ', +' . ($alert['missing_sup_count'] - 5) . ' lainnya' : '' }}</strong>.
                                        @else
                                            Semua supervisor sudah mengirim laporan, namun daftar unit berikut belum tercatat pada tanggal ini:
                                        @endif
                                    </p>

                                    <div class="mt-3 flex flex-wrap gap-1.5 max-h-36 overflow-y-auto scroller pr-1">
                                        @foreach($alert['missing_units'] as $idx => $u)
                                            <span x-show="expanded || {{ $idx }} < 12"
                                                  class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-white/90 border border-amber-200 text-[11px] font-medium text-slate-800"
                                                  title="{{ $u['equipment_name'] }}">
                                                <strong class="font-mono text-amber-800">{{ $u['no_equipment'] }}</strong>
                                                <span class="text-slate-500 truncate max-w-[160px]">{{ $u['equipment_name'] }}</span>
                                            </span>
                                        @endforeach
                                    </div>

                                    <div class="mt-3 flex flex-wrap items-center gap-2">
                                        @if(count($alert['missing_units']) > 12)
                                            <button type="button" @click="expanded = !expanded"
                                                    class="px-3 py-1.5 rounded-lg bg-amber-100 hover:bg-amber-200 text-amber-900 text-[11px] font-bold transition cursor-pointer">
                                                <span x-text="expanded ? 'Tampilkan Lebih Sedikit' : 'Lihat Semua ({{ count($alert['missing_units']) }} unit)'"></span>
                                            </button>
                                        @endif
                                        <button type="button"
                                                @click="navigator.clipboard.writeText({{ \Illuminate\Support\Js::from($alert['wa_text'] ?? '') }}); copied = true; setTimeout(() => copied = false, 2000)"
                                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-[11px] font-bold transition cursor-pointer">
                                            <i class="fa-brands fa-whatsapp text-emerald-400"></i>
                                            <span x-text="copied ? 'Daftar Tersalin!' : 'Salin Daftar ke WA'"></span>
                                        </button>
                                        <a href="{{ route('dashboard', ['check_date' => $alert['date'], 'month' => substr($alert['date'], 0, 7)]) }}"
                                           class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-white hover:bg-amber-100 border border-amber-300 text-amber-900 text-[11px] font-bold transition">
                                            <span>Checklist Lengkap</span>
                                            <i class="fa-solid fa-arrow-right text-[10px]"></i>
                                        </a>
                                    </div>
                                </div>
                            </div>
                            <button type="button" @click="open = false" class="p-1.5 text-amber-700 hover:bg-amber-100 rounded-lg shrink-0 cursor-pointer" aria-label="Tutup">
                                <i class="fa-solid fa-xmark text-xs"></i>
                            </button>
                        </div>
                    </div>
                @endforeach
            @endif

            @if(session('error'))
                <div x-data="{ open: true }" x-show="open" x-transition
                     class="mb-6 p-4 rounded-2xl bg-rose-50/95 border border-rose-200/90 text-rose-900 flex items-center justify-between gap-3 shadow-soft">
                    <div class="flex items-center gap-3">
                        <span class="w-8 h-8 rounded-xl bg-rose-600 text-white flex items-center justify-center shrink-0">
                            <i class="fa-solid fa-triangle-exclamation text-xs"></i>
                        </span>
                        <div class="text-sm font-semibold">{{ session('error') }}</div>
                    </div>
                    <button type="button" @click="open = false" class="p-1.5 text-rose-600 hover:bg-rose-100 rounded-lg" aria-label="Tutup">
                        <i class="fa-solid fa-xmark text-xs"></i>
                    </button>
                </div>
            @endif

            @if($errors->any())
                <div class="mb-6 p-4 rounded-2xl bg-rose-50/95 border border-rose-200/90 text-rose-900 shadow-soft">
                    <div class="flex items-center gap-2 font-bold text-sm mb-1.5">
                        <i class="fa-solid fa-circle-xmark text-rose-600"></i>
                        <span>Terjadi kesalahan input:</span>
                    </div>
                    <ul class="list-disc list-inside text-xs space-y-1 text-rose-800 pl-1">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

@stack('scripts')
</body>
</html>
