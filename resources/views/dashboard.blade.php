@extends('layouts.app')

@section('title', 'Dashboard - Daily Report RWWD AI')
@section('header', 'Ringkasan Operasional Bulanan')
@section('subheader', 'Pantau produktivitas alat berat, jam kerja, dan antrean laporan harian supervisor.')

@section('content')
<!-- Hero Period Banner -->
<div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-slate-900 via-slate-900 to-emerald-950 text-white p-6 mb-7 shadow-card">
    <div class="pointer-events-none absolute -right-12 -top-12 w-56 h-56 rounded-full bg-emerald-500/15 blur-2xl"></div>
    <div class="relative flex flex-wrap items-center justify-between gap-4">
        <div>
            <div class="inline-flex items-center gap-2 px-2.5 py-1 rounded-full bg-emerald-500/15 border border-emerald-400/30 text-emerald-300 text-[11px] font-bold mb-2">
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                Periode Laporan Aktif
            </div>
            <h2 class="text-2xl sm:text-3xl font-extrabold tracking-tight">{{ $dateObj->translatedFormat('F Y') }}</h2>
            <p class="text-xs text-slate-300 mt-1">
                Master aktif: <strong class="text-white">{{ $totalEquipments }} unit</strong> &bull; <strong class="text-white">{{ $totalOperators }} operator</strong>
            </p>
        </div>
        <form method="GET" action="{{ route('dashboard') }}" class="flex flex-wrap items-center gap-2 bg-white/10 backdrop-blur-xs p-2 rounded-xl border border-white/15">
            <input type="month" name="month" value="{{ $selectedMonth }}"
                   class="px-3 py-2 text-xs font-semibold bg-white text-slate-800 border-0 rounded-lg focus:ring-2 focus:ring-emerald-400">
            <button type="submit" class="px-4 py-2 text-xs font-bold text-slate-950 bg-emerald-400 hover:bg-emerald-300 rounded-lg transition cursor-pointer">
                <i class="fa-solid fa-filter mr-1"></i> Terapkan
            </button>
        </form>
    </div>
</div>

<!-- KPI Cards -->
<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-5 mb-7">
    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-card hover:shadow-md transition-all relative overflow-hidden">
        <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-blue-500 to-indigo-500"></div>
        <div class="flex items-start justify-between gap-3">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Laporan Disetujui</p>
                <p class="text-3xl font-extrabold text-slate-900 mt-2 font-mono tracking-tight">{{ number_format($totalReports) }}</p>
            </div>
            <div class="w-11 h-11 rounded-2xl bg-gradient-to-br from-blue-500 to-indigo-600 text-white flex items-center justify-center text-lg shadow-sm shrink-0">
                <i class="fa-solid fa-clipboard-check"></i>
            </div>
        </div>
        <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-[11px] text-slate-500">
            <span>Status Approved</span>
            <a href="{{ route('reports.index', ['month' => $selectedMonth]) }}" class="font-bold text-blue-600 hover:text-blue-700">Detail &rarr;</a>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-card hover:shadow-md transition-all relative overflow-hidden">
        <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-emerald-500 to-teal-500"></div>
        <div class="flex items-start justify-between gap-3">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Total Working Hours</p>
                <p class="text-3xl font-extrabold text-emerald-600 mt-2 font-mono tracking-tight">
                    {{ number_format($totalWorkingHours, 1) }}
                    <span class="text-xs font-sans font-bold text-slate-400">Hrs</span>
                </p>
            </div>
            <div class="w-11 h-11 rounded-2xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white flex items-center justify-center text-lg shadow-sm shrink-0">
                <i class="fa-solid fa-clock"></i>
            </div>
        </div>
        <div class="mt-4 pt-3 border-t border-slate-100 text-[11px] text-slate-500 flex items-center gap-1.5">
            <i class="fa-solid fa-arrow-trend-up text-emerald-500"></i>
            <span>Akumulasi jam produktif bulan ini</span>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-card hover:shadow-md transition-all relative overflow-hidden">
        <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-amber-400 to-orange-500"></div>
        <div class="flex items-start justify-between gap-3">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Total Stand By</p>
                <p class="text-3xl font-extrabold text-amber-600 mt-2 font-mono tracking-tight">
                    {{ number_format($totalStandbyHours, 1) }}
                    <span class="text-xs font-sans font-bold text-slate-400">Hrs</span>
                </p>
            </div>
            <div class="w-11 h-11 rounded-2xl bg-gradient-to-br from-amber-400 to-orange-500 text-white flex items-center justify-center text-lg shadow-sm shrink-0">
                <i class="fa-solid fa-hourglass-half"></i>
            </div>
        </div>
        <div class="mt-4 pt-3 border-t border-slate-100 text-[11px] text-slate-500 flex items-center gap-1.5">
            <i class="fa-solid fa-cloud-rain text-amber-500"></i>
            <span>Unsafe condition / antri lowboy / permit</span>
        </div>
    </div>

    <a href="{{ route('reports.queue') }}" class="group bg-white rounded-2xl border border-slate-200/80 p-5 shadow-card hover:shadow-md hover:border-emerald-300 transition-all relative overflow-hidden block">
        <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r {{ $pendingWaCount > 0 ? 'from-rose-500 to-amber-500' : 'from-green-500 to-emerald-500' }}"></div>
        <div class="flex items-start justify-between gap-3">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Antrean WA Bot</p>
                <p class="text-3xl font-extrabold {{ $pendingWaCount > 0 ? 'text-rose-600' : 'text-slate-900' }} mt-2 font-mono tracking-tight">{{ $pendingWaCount }}</p>
            </div>
            <div class="w-11 h-11 rounded-2xl bg-gradient-to-br from-green-500 to-emerald-600 text-white flex items-center justify-center text-xl shadow-sm shrink-0 group-hover:scale-105 transition-transform">
                <i class="fa-brands fa-whatsapp"></i>
            </div>
        </div>
        <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-[11px]">
            <span class="font-bold text-emerald-600 group-hover:text-emerald-700">Review &amp; approve draft</span>
            <i class="fa-solid fa-arrow-right text-emerald-600 group-hover:translate-x-0.5 transition-transform"></i>
        </div>
    </a>
</div>

<!-- Charts -->
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 mb-7">
    <div class="lg:col-span-8 bg-white rounded-2xl border border-slate-200/80 p-6 shadow-card">
        <div class="flex items-center justify-between mb-5">
            <div>
                <h2 class="font-extrabold text-slate-900 text-sm">Tren Working Hours Harian</h2>
                <p class="text-[11px] text-slate-500 mt-0.5">Total jam kerja operasional seluruh unit per tanggal</p>
            </div>
            <span class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-600 text-[11px] font-bold">{{ $dateObj->format('F Y') }}</span>
        </div>
        <div class="h-72">
            <canvas id="dailyChart"></canvas>
        </div>
    </div>

    <div class="lg:col-span-4 bg-white rounded-2xl border border-slate-200/80 p-6 shadow-card">
        <div class="mb-5">
            <h2 class="font-extrabold text-slate-900 text-sm">Top Aktivitas Equipment</h2>
            <p class="text-[11px] text-slate-500 mt-0.5">Distribusi 8 jenis alat terbanyak</p>
        </div>
        <div class="h-72">
            <canvas id="equipChart"></canvas>
        </div>
    </div>
</div>

<!-- Daily Compliance Checklist: Supervisor & Unit Belum Lapor -->
<div x-data="{ tab: 'missing', search: '' }" class="bg-white rounded-2xl border border-slate-200/80 shadow-card overflow-hidden mb-7">
    <div class="px-6 py-4 bg-slate-50/70 border-b border-slate-200/80 flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <span class="w-9 h-9 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center shrink-0">
                <i class="fa-solid fa-clipboard-check text-sm"></i>
            </span>
            <div>
                <h2 class="font-extrabold text-slate-900 text-sm">Checklist Kepatuhan Harian ({{ \Carbon\Carbon::parse($checkDate)->translatedFormat('d M Y') }})</h2>
                <p class="text-[11px] text-slate-500 mt-0.5">
                    Supervisor &amp; unit master yang sudah masuk (Approved/Draft) vs <strong>belum lapor</strong> pada tanggal terpilih
                </p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <form method="GET" action="{{ route('dashboard') }}" class="flex items-center gap-2">
                <input type="hidden" name="month" value="{{ $selectedMonth }}">
                <input type="date" name="check_date" value="{{ $checkDate }}"
                       class="px-3 py-1.5 text-xs font-mono font-semibold bg-white border border-slate-200 rounded-xl focus:ring-2 focus:ring-emerald-500/30">
                <button type="submit" class="px-3 py-1.5 text-xs font-bold text-white bg-slate-900 hover:bg-slate-800 rounded-xl transition cursor-pointer">
                    Cek Tanggal
                </button>
            </form>
            <div class="inline-flex rounded-xl bg-slate-200/70 p-1 text-xs font-bold">
                <button type="button" @click="tab = 'missing'"
                        :class="tab === 'missing' ? 'bg-slate-900 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900'"
                        class="px-3 py-1 rounded-lg transition cursor-pointer">
                    Belum Lapor
                </button>
                <button type="button" @click="tab = 'all'"
                        :class="tab === 'all' ? 'bg-slate-900 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900'"
                        class="px-3 py-1 rounded-lg transition cursor-pointer">
                    Semua
                </button>
            </div>
        </div>
    </div>

    <div class="p-6 grid grid-cols-1 lg:grid-cols-12 gap-5">
        <!-- Supervisor Checklist -->
        <div class="lg:col-span-5 border border-slate-200/80 rounded-2xl p-4 bg-slate-50/40">
            <div class="flex items-center justify-between mb-3">
                <div>
                    <h3 class="text-xs font-extrabold text-slate-900 uppercase tracking-wider">Supervisor</h3>
                    <p class="text-[11px] text-slate-500 mt-0.5">
                        <strong class="text-emerald-700">{{ $compliance['supervisors']['reported_count'] }}/{{ $compliance['supervisors']['total'] }}</strong> lapor
                        &bull;
                        <strong class="{{ $compliance['supervisors']['missing_count'] > 0 ? 'text-rose-600' : 'text-emerald-600' }}">
                            {{ $compliance['supervisors']['missing_count'] }} belum lapor
                        </strong>
                    </p>
                </div>
                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold {{ $compliance['supervisors']['missing_count'] > 0 ? 'bg-rose-100 text-rose-700 border border-rose-200' : 'bg-emerald-100 text-emerald-700 border border-emerald-200' }}">
                    {{ $compliance['supervisors']['missing_count'] > 0 ? $compliance['supervisors']['missing_count'] . ' Kurang' : 'Lengkap' }}
                </span>
            </div>
            <div class="max-h-56 overflow-y-auto scroller pr-1 space-y-1.5">
                @foreach($compliance['supervisors']['items'] as $supItem)
                    <div x-show="tab === 'all' || {{ $supItem['reported'] ? 'false' : 'true' }}"
                         class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl border text-xs bg-white {{ $supItem['reported'] ? 'border-slate-200/80' : 'border-rose-200/90 bg-rose-50/40' }}">
                        <span class="font-bold text-slate-800 truncate">{{ $supItem['name'] }}</span>
                        @if($supItem['reported'])
                            <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700 text-[10px] font-bold shrink-0">
                                {{ $supItem['approved'] + $supItem['draft'] }} unit{{ $supItem['draft'] > 0 ? ' (' . $supItem['draft'] . ' draft)' : '' }}
                            </span>
                        @else
                            <span class="px-2 py-0.5 rounded-full bg-rose-100 text-rose-700 text-[10px] font-bold shrink-0">Belum Lapor</span>
                        @endif
                    </div>
                @endforeach
                @if($compliance['supervisors']['missing_count'] === 0)
                    <div x-show="tab === 'missing'" class="py-6 text-center text-xs text-emerald-700 font-semibold">
                        <i class="fa-solid fa-circle-check mr-1"></i> Semua supervisor sudah lapor pada tanggal ini.
                    </div>
                @endif
            </div>
        </div>

        <!-- Equipment Checklist -->
        <div class="lg:col-span-7 border border-slate-200/80 rounded-2xl p-4 bg-slate-50/40">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                <div>
                    <h3 class="text-xs font-extrabold text-slate-900 uppercase tracking-wider">Unit Equipment</h3>
                    <p class="text-[11px] text-slate-500 mt-0.5">
                        <strong class="text-emerald-700">{{ $compliance['equipments']['reported_count'] }}/{{ $compliance['equipments']['total'] }}</strong> unit terlapor
                        &bull;
                        <strong class="{{ $compliance['equipments']['missing_count'] > 0 ? 'text-amber-700' : 'text-emerald-600' }}">
                            {{ $compliance['equipments']['missing_count'] }} belum lapor
                        </strong>
                    </p>
                </div>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-2.5 flex items-center text-slate-400 pointer-events-none">
                        <i class="fa-solid fa-magnifying-glass text-[10px]"></i>
                    </span>
                    <input type="text" x-model="search" placeholder="Cari RDP / jenis alat..."
                           class="pl-7 pr-3 py-1.5 text-xs bg-white border border-slate-200 rounded-xl focus:ring-2 focus:ring-emerald-500/30 w-48">
                </div>
            </div>
            <div class="max-h-56 overflow-y-auto scroller pr-1 grid grid-cols-1 sm:grid-cols-2 gap-1.5">
                @foreach($compliance['equipments']['items'] as $eqItem)
                    @php
                        $haystack = strtolower($eqItem['no_equipment'] . ' ' . $eqItem['equipment_name']);
                    @endphp
                    <div x-show="(tab === 'all' || {{ $eqItem['reported'] ? 'false' : 'true' }}) && (!search.trim() || {{ \Illuminate\Support\Js::from($haystack) }}.includes(search.trim().toLowerCase()))"
                         class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl border text-xs bg-white {{ $eqItem['reported'] ? 'border-slate-200/80' : 'border-amber-200/90 bg-amber-50/35' }}">
                        <div class="min-w-0">
                            <div class="font-mono font-bold text-slate-900">{{ $eqItem['no_equipment'] }}</div>
                            <div class="text-[10px] text-slate-500 truncate" title="{{ $eqItem['equipment_name'] }}">{{ $eqItem['equipment_name'] }}</div>
                        </div>
                        @if($eqItem['reported'])
                            <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700 text-[10px] font-bold shrink-0">
                                {{ $eqItem['approved'] + $eqItem['draft'] }}x
                            </span>
                        @else
                            <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[10px] font-bold shrink-0">Belum</span>
                        @endif
                    </div>
                @endforeach
                @if($compliance['equipments']['missing_count'] === 0)
                    <div x-show="tab === 'missing' && !search.trim()" class="sm:col-span-2 py-6 text-center text-xs text-emerald-700 font-semibold">
                        <i class="fa-solid fa-circle-check mr-1"></i> Seluruh unit equipment master sudah ada laporannya.
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

<!-- Recent Reports -->
<div class="bg-white rounded-2xl border border-slate-200/80 shadow-card overflow-hidden">
    <div class="px-6 py-4 border-b border-slate-200/80 flex flex-wrap items-center justify-between gap-2">
        <div>
            <h2 id="recent-reports-title" class="font-extrabold text-slate-900 text-sm">10 Laporan Terakhir ({{ $dateObj->translatedFormat('F Y') }})</h2>
            <p class="text-[11px] text-slate-500 mt-0.5">Data terbaru yang telah disetujui pada periode aktif</p>
        </div>
        <a href="{{ route('reports.index', ['month' => $selectedMonth]) }}"
           class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 text-xs font-bold transition">
            <span>Lihat Semua</span>
            <i class="fa-solid fa-arrow-right text-[10px]"></i>
        </a>
    </div>
    <div tabindex="0" role="region" aria-labelledby="recent-reports-title" class="overflow-x-auto scroller">
        <table class="w-full text-xs text-left table-sticky">
            <thead class="bg-slate-50/95 text-slate-600 uppercase text-[10px] font-bold tracking-wider border-b border-slate-200">
                <tr>
                    <th class="px-5 py-3.5">Tanggal</th>
                    <th class="px-4 py-3.5">Supervisor</th>
                    <th class="px-4 py-3.5">Operator</th>
                    <th class="px-4 py-3.5">No Equipment</th>
                    <th class="px-4 py-3.5">Job Description</th>
                    <th class="px-4 py-3.5 text-center">Progress</th>
                    <th class="px-4 py-3.5 text-center">Work</th>
                    <th class="px-5 py-3.5 text-center">Sumber</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($recentReports as $rep)
                    <tr class="hover:bg-emerald-50/40 transition-colors">
                        <td class="px-5 py-3.5 whitespace-nowrap font-mono font-semibold text-slate-600">{{ $rep->report_date->format('m/d/Y') }}</td>
                        <td class="px-4 py-3.5 font-bold text-slate-900 whitespace-nowrap">{{ $rep->supervisor }}</td>
                        <td class="px-4 py-3.5 text-slate-700 whitespace-nowrap">{{ $rep->operator ?: '-' }}</td>
                        <td class="px-4 py-3.5 whitespace-nowrap">
                            @if($rep->no_equipment && $rep->no_equipment !== '-')
                                <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-emerald-50 border border-emerald-200/70 font-mono text-[11px] font-bold text-emerald-700">
                                    {{ $rep->no_equipment }}
                                </span>
                            @else
                                <span class="text-slate-400">-</span>
                            @endif
                        </td>
                        <td class="px-4 py-3.5 max-w-xs truncate text-slate-700" title="{{ $rep->job_description }}">{{ $rep->job_description ?: '-' }}</td>
                        <td class="px-4 py-3.5 text-center">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-slate-100 text-slate-800 font-bold text-[11px]">
                                {{ $rep->formatted_progress }}
                            </span>
                        </td>
                        <td class="px-4 py-3.5 text-center font-mono font-extrabold text-slate-900">{{ $rep->working ?: '-' }}</td>
                        <td class="px-5 py-3.5 text-center">
                            @if($rep->source === 'ai_paste')
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-indigo-50 text-indigo-700 border border-indigo-200/70 font-bold text-[10px]">
                                    <i class="fa-solid fa-wand-magic-sparkles text-[9px]"></i> AI Paste
                                </span>
                            @elseif($rep->source === 'whatsapp_bot')
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-green-50 text-green-700 border border-green-200/70 font-bold text-[10px]">
                                    <i class="fa-brands fa-whatsapp text-[10px]"></i> WA Bot
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-600 border border-slate-200 font-bold text-[10px]">
                                    <i class="fa-solid fa-pen text-[9px]"></i> Manual
                                </span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="px-6 py-14 text-center">
                            <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-3 text-lg">
                                <i class="fa-regular fa-folder-open"></i>
                            </div>
                            <p class="text-sm font-bold text-slate-700">Belum ada data laporan untuk {{ $dateObj->translatedFormat('F Y') }}</p>
                            <p class="text-xs text-slate-500 mt-1">
                                Mulai ekstraksi otomatis lewat menu
                                <a href="{{ route('ai.index') }}" class="text-emerald-600 font-bold underline">Smart AI Paste</a>.
                            </p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const dailyLabels = @json($dailyStats->keys()->values());
    const dailyWork   = @json($dailyStats->pluck('working')->values());

    const dailyCtx = document.getElementById('dailyChart').getContext('2d');
    const barGrad  = dailyCtx.createLinearGradient(0, 0, 0, 280);
    barGrad.addColorStop(0, '#059669');
    barGrad.addColorStop(1, '#34d399');

    new Chart(dailyCtx, {
        type: 'bar',
        data: {
            labels: dailyLabels.length ? dailyLabels : ['Belum ada data'],
            datasets: [{
                label: 'Total Working Hours',
                data: dailyWork.length ? dailyWork : [0],
                backgroundColor: barGrad,
                hoverBackgroundColor: '#047857',
                borderRadius: 8,
                maxBarThickness: 36,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: '#0f172a',
                    titleFont: { family: 'Plus Jakarta Sans', size: 12, weight: 'bold' },
                    bodyFont: { family: 'JetBrains Mono', size: 11 },
                    padding: 10,
                    cornerRadius: 10,
                    callbacks: { label: (ctx) => ` ${ctx.parsed.y} Hrs` }
                }
            },
            scales: {
                x: { grid: { display: false }, ticks: { font: { family: 'Plus Jakarta Sans', size: 11 }, color: '#64748b' } },
                y: { beginAtZero: true, grid: { color: '#f1f5f9' }, ticks: { font: { family: 'JetBrains Mono', size: 11 }, color: '#64748b' } }
            }
        }
    });

    const eqLabels = @json($equipmentStats->keys()->values());
    const eqCounts = @json($equipmentStats->values());

    new Chart(document.getElementById('equipChart'), {
        type: 'doughnut',
        data: {
            labels: eqLabels.length ? eqLabels : ['Kosong'],
            datasets: [{
                data: eqCounts.length ? eqCounts : [1],
                borderWidth: 2,
                borderColor: '#ffffff',
                backgroundColor: ['#059669', '#0ea5e9', '#6366f1', '#f59e0b', '#ec4899', '#14b8a6', '#8b5cf6', '#64748b']
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '62%',
            plugins: {
                tooltip: {
                    backgroundColor: '#0f172a',
                    padding: 10,
                    cornerRadius: 10,
                },
                legend: {
                    position: 'bottom',
                    labels: { boxWidth: 10, boxHeight: 10, usePointStyle: true, pointStyle: 'circle', padding: 12, font: { family: 'Plus Jakarta Sans', size: 11 } }
                }
            }
        }
    });
</script>
@endpush
