@extends('layouts.app')

@section('title', 'Data Laporan Bulanan - Daily Report RWWD AI')
@section('header', 'Data Laporan Harian & Export Excel')
@section('subheader', 'Filter, tinjau, ubah, dan unduh rekap laporan resmi bulanan berformat Excel.')

@section('content')
<!-- Filter Bar -->
<div class="bg-white rounded-2xl border border-slate-200/80 p-5 mb-6 shadow-card">
    <form method="GET" action="{{ route('reports.index') }}" class="grid grid-cols-1 md:grid-cols-12 gap-3.5 items-end">
        <div class="md:col-span-2">
            <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1.5">Periode Bulan</label>
            <input type="month" name="month" value="{{ $selectedMonth }}"
                   onchange="const rd = this.form.querySelector('input[name=report_date]'); if (rd && rd.value && !rd.value.startsWith(this.value)) { rd.value = ''; }"
                   class="w-full px-3 py-2.5 text-xs font-semibold bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500">
        </div>
        <div class="md:col-span-2">
            <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1.5">Per Tanggal (Opsional)</label>
            <input type="date" name="report_date" value="{{ $reportDate }}"
                   onchange="const m = this.form.querySelector('input[name=month]'); if (m && this.value) { m.value = this.value.slice(0, 7); }"
                   class="w-full px-3 py-2.5 text-xs font-mono font-semibold bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500">
        </div>
        <div class="md:col-span-2">
            <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1.5">Supervisor</label>
            <select name="supervisor" class="w-full px-3 py-2.5 text-xs font-semibold bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500">
                <option value="">Semua Supervisor</option>
                @foreach($supervisors as $s)
                    <option value="{{ $s }}" {{ $supervisor === $s ? 'selected' : '' }}>{{ $s }}</option>
                @endforeach
            </select>
        </div>
        <div class="md:col-span-2">
            <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1.5">Pencarian Cepat</label>
            <div class="relative">
                <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-400 pointer-events-none">
                    <i class="fa-solid fa-magnifying-glass text-xs"></i>
                </span>
                <input type="text" name="search" value="{{ $search }}" placeholder="RDP, operator, SAP..."
                       class="w-full pl-8 pr-3 py-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500">
            </div>
        </div>
        <div class="md:col-span-4 flex flex-wrap gap-2 justify-end">
            <button type="submit" class="px-4 py-2.5 text-xs font-bold text-white bg-slate-900 hover:bg-slate-800 rounded-xl shadow-xs transition cursor-pointer">
                <i class="fa-solid fa-filter mr-1"></i> Filter
            </button>
            @if($reportDate || $supervisor || $search)
                <a href="{{ route('reports.index', ['month' => $selectedMonth]) }}"
                   class="px-3 py-2.5 text-xs font-bold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-xl transition" title="Reset Filter">
                    <i class="fa-solid fa-rotate-left"></i>
                </a>
            @endif
            <a href="{{ route('reports.create') }}"
               class="px-3.5 py-2.5 text-xs font-bold text-slate-700 bg-slate-100 hover:bg-slate-200 border border-slate-200/80 rounded-xl transition">
                <i class="fa-solid fa-plus mr-1"></i> Manual
            </a>
            <a href="{{ route('reports.export', array_filter(['month' => $selectedMonth, 'report_date' => $reportDate, 'supervisor' => $supervisor])) }}"
               class="px-4 py-2.5 text-xs font-bold text-white bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-500 hover:to-teal-500 rounded-xl shadow-glow-emerald transition">
                <i class="fa-solid fa-file-excel mr-1"></i>
                Export ({{ $reportDate ? \Carbon\Carbon::parse($reportDate)->format('d/m/Y') : $selectedMonth }})
            </a>
        </div>
    </form>
</div>

<!-- Daily Unit Completeness Strip -->
@php
    $eqSummary       = $dailyCheckSummary['equipments'];
    $missingUnitsIdx = $eqSummary['items']->where('reported', false)->values();
    $supSummary      = $dailyCheckSummary['supervisors'];
    $idxWaCopyText   = $dailyCheckSummary['wa_text'];
@endphp

<div x-data="{ openDetail: false, copied: false }"
     class="bg-white rounded-2xl border {{ $eqSummary['missing_count'] > 0 ? 'border-amber-200/90' : 'border-emerald-200/90' }} p-4 mb-6 shadow-card">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <span class="w-9 h-9 rounded-xl {{ $eqSummary['missing_count'] > 0 ? 'bg-amber-100 text-amber-700' : 'bg-emerald-100 text-emerald-700' }} flex items-center justify-center shrink-0">
                <i class="fa-solid {{ $eqSummary['missing_count'] > 0 ? 'fa-clipboard-question' : 'fa-circle-check' }} text-sm"></i>
            </span>
            <div>
                <div class="text-xs font-extrabold text-slate-900">
                    Kelengkapan Harian ({{ \Carbon\Carbon::parse($checkDate)->translatedFormat('d M Y') }}):
                    <span class="font-mono {{ $eqSummary['missing_count'] > 0 ? 'text-amber-700' : 'text-emerald-700' }}">
                        {{ $eqSummary['reported_count'] }}/{{ $eqSummary['total'] }} unit
                    </span>
                    @if($eqSummary['missing_count'] > 0)
                        <span class="ml-1 px-2 py-0.5 rounded-full bg-amber-100 text-amber-900 text-[10px] font-bold">
                            {{ $eqSummary['missing_count'] }} belum lapor
                        </span>
                    @else
                        <span class="ml-1 px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-bold">
                            Lengkap 100%
                        </span>
                    @endif
                </div>
                <p class="text-[11px] text-slate-500 mt-0.5">
                    Supervisor lapor: <strong>{{ $supSummary['reported_count'] }}/{{ $supSummary['total'] }}</strong>
                    @if($supSummary['missing_count'] > 0)
                        &bull; {{ $supSummary['missing_count'] }} supervisor belum lapor
                    @endif
                </p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <form method="GET" action="{{ route('reports.index') }}" class="flex items-center gap-1.5">
                <input type="hidden" name="month" value="{{ $selectedMonth }}">
                @if($reportDate)<input type="hidden" name="report_date" value="{{ $reportDate }}">@endif
                @if($supervisor)<input type="hidden" name="supervisor" value="{{ $supervisor }}">@endif
                @if($search)<input type="hidden" name="search" value="{{ $search }}">@endif
                <input type="date" name="check_date" value="{{ $checkDate }}"
                       class="px-2.5 py-1.5 text-xs font-mono bg-slate-50 border border-slate-200 rounded-xl focus:bg-white">
                <button type="submit" class="px-3 py-1.5 text-xs font-bold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-xl transition cursor-pointer">
                    Cek Tgl
                </button>
            </form>

            @if($eqSummary['missing_count'] > 0)
                <button type="button" @click="openDetail = !openDetail"
                        class="px-3 py-1.5 text-xs font-bold text-amber-900 bg-amber-100 hover:bg-amber-200 rounded-xl transition cursor-pointer">
                    <i class="fa-solid fa-eye mr-1"></i>
                    <span x-text="openDetail ? 'Tutup Daftar' : 'Lihat Alat Belum Lapor'"></span>
                </button>
                <button type="button"
                        @click="navigator.clipboard.writeText({{ \Illuminate\Support\Js::from($idxWaCopyText) }}); copied = true; setTimeout(() => copied = false, 2000)"
                        class="px-3 py-1.5 text-xs font-bold text-white bg-slate-900 hover:bg-slate-800 rounded-xl transition cursor-pointer">
                    <i class="fa-brands fa-whatsapp text-emerald-400 mr-1"></i>
                    <span x-text="copied ? 'Tersalin!' : 'Salin ke WA'"></span>
                </button>
            @endif
        </div>
    </div>

    @if($eqSummary['missing_count'] > 0)
        <div x-show="openDetail" x-cloak x-transition class="mt-4 pt-4 border-t border-amber-200/70">
            <div class="text-[11px] font-bold text-amber-900 uppercase tracking-wider mb-2">
                Daftar Unit Belum Lapor ({{ $eqSummary['missing_count'] }} unit):
            </div>
            <div class="flex flex-wrap gap-1.5 max-h-44 overflow-y-auto scroller pr-1">
                @foreach($missingUnitsIdx as $mu)
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-amber-50 border border-amber-200 text-[11px]">
                        <strong class="font-mono text-amber-800">{{ $mu['no_equipment'] }}</strong>
                        <span class="text-slate-600">{{ $mu['equipment_name'] }}</span>
                    </span>
                @endforeach
            </div>
        </div>
    @endif
</div>

<!-- Data Table -->
<div class="bg-white rounded-2xl border border-slate-200/80 shadow-card overflow-hidden">
    <div class="px-5 py-3.5 bg-slate-50/70 border-b border-slate-200/80 flex flex-wrap items-center justify-between gap-2">
        <div class="flex items-center gap-2.5">
            <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
            <h2 id="monthly-reports-title" class="text-xs font-extrabold text-slate-800 uppercase tracking-wider">
                Rekap Approved &bull; {{ $reportDate ? \Carbon\Carbon::parse($reportDate)->translatedFormat('d M Y') : $selectedMonth }}
            </h2>
            <span class="px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 font-mono font-bold text-[11px]">
                {{ number_format($reports->total()) }} baris
            </span>
        </div>
        <div class="text-[11px] text-slate-500">
            Menampilkan {{ $reports->firstItem() ?? 0 }}–{{ $reports->lastItem() ?? 0 }} dari {{ $reports->total() }} data
        </div>
    </div>

    <div tabindex="0" role="region" aria-labelledby="monthly-reports-title" class="overflow-x-auto max-h-[68vh] scroller">
        <table class="w-full text-xs text-left table-sticky">
            <thead class="bg-slate-900 text-slate-100 uppercase text-[10px] font-bold tracking-wider">
                <tr>
                    <th class="px-3.5 py-3.5 whitespace-nowrap">Date</th>
                    <th class="px-3 py-3.5">Supervisor</th>
                    <th class="px-3 py-3.5">Foreman</th>
                    <th class="px-3 py-3.5">SAP</th>
                    <th class="px-3 py-3.5">Lokasi Kerja</th>
                    <th class="px-3 py-3.5">Job Description</th>
                    <th class="px-3 py-3.5">Operator</th>
                    <th class="px-3 py-3.5 whitespace-nowrap">No Equipment</th>
                    <th class="px-3 py-3.5">Equipment</th>
                    <th class="px-3 py-3.5 text-center">Progress</th>
                    <th class="px-3 py-3.5 text-center">Work</th>
                    <th class="px-3 py-3.5 text-center">Std By</th>
                    <th class="px-3 py-3.5 text-center">Non Bill</th>
                    <th class="px-3 py-3.5">Keterangan</th>
                    <th class="px-3.5 py-3.5 text-center">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($reports as $rep)
                    <tr class="hover:bg-emerald-50/40 transition-colors">
                        <td class="px-3.5 py-3 whitespace-nowrap font-mono font-semibold text-slate-600 align-top">{{ $rep->report_date->format('m/d/Y') }}</td>
                        <td class="px-3 py-3 font-bold text-slate-900 whitespace-nowrap align-top">{{ $rep->supervisor }}</td>
                        <td class="px-3 py-3 whitespace-nowrap text-slate-700 align-top">{{ $rep->foreman ?: '-' }}</td>
                        <td class="px-3 py-3 font-mono text-[11px] text-slate-600 whitespace-pre-line max-w-[165px] break-all align-top">{{ $rep->sap_no ?: '-' }}</td>
                        <td class="px-3 py-3 max-w-[220px] whitespace-pre-line text-slate-700 align-top">{{ $rep->lokasi_kerja ?: '-' }}</td>
                        <td class="px-3 py-3 max-w-[240px] whitespace-pre-line text-slate-800 font-medium align-top">{{ $rep->job_description ?: '-' }}</td>
                        <td class="px-3 py-3 whitespace-nowrap text-slate-700 align-top">{{ $rep->operator ?: '-' }}</td>
                        <td class="px-3 py-3 whitespace-nowrap align-top">
                            @if($rep->no_equipment && $rep->no_equipment !== '-')
                                <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-emerald-50 border border-emerald-200/80 font-mono text-[11px] font-bold text-emerald-700">
                                    {{ $rep->no_equipment }}
                                </span>
                            @else
                                <span class="text-slate-400">-</span>
                            @endif
                        </td>
                        <td class="px-3 py-3 max-w-[200px] truncate text-slate-600 align-top" title="{{ $rep->equipment }}">{{ $rep->equipment ?: '-' }}</td>
                        <td class="px-3 py-3 text-center align-top">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-slate-100 font-bold text-slate-800 text-[11px]">
                                {{ $rep->formatted_progress }}
                            </span>
                        </td>
                        <td class="px-3 py-3 text-center font-mono font-extrabold text-slate-900 align-top">{{ $rep->working ?: '-' }}</td>
                        <td class="px-3 py-3 text-center font-mono font-bold {{ ($rep->stand_by && $rep->stand_by !== '-') ? 'text-amber-600' : 'text-slate-400' }} align-top">{{ $rep->stand_by ?: '-' }}</td>
                        <td class="px-3 py-3 text-center font-mono font-bold {{ ($rep->non_billable && $rep->non_billable !== '-') ? 'text-rose-600' : 'text-slate-400' }} align-top">{{ $rep->non_billable ?: '-' }}</td>
                        <td class="px-3 py-3 max-w-[230px] whitespace-pre-line text-slate-600 align-top">{{ $rep->keterangan ?: '-' }}</td>
                        <td class="px-3.5 py-3 whitespace-nowrap text-center align-top">
                            <div class="inline-flex items-center gap-1">
                                <a href="{{ route('reports.edit', $rep) }}"
                                   class="p-2 text-blue-600 hover:bg-blue-50 rounded-lg transition" title="Edit">
                                    <i class="fa-solid fa-pen-to-square"></i>
                                </a>
                                <form method="POST" action="{{ route('reports.destroy', $rep) }}" onsubmit="return confirm('Hapus baris laporan ini?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="p-2 text-rose-500 hover:bg-rose-50 rounded-lg transition cursor-pointer" title="Hapus">
                                        <i class="fa-solid fa-trash-can"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="15" class="px-6 py-16 text-center">
                            <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-3 text-lg">
                                <i class="fa-regular fa-file-excel"></i>
                            </div>
                            <p class="text-sm font-bold text-slate-700">
                                Belum ada data laporan untuk {{ $reportDate ? 'tanggal ' . \Carbon\Carbon::parse($reportDate)->format('d/m/Y') : 'periode ' . $selectedMonth }}
                            </p>
                            <p class="text-xs text-slate-500 mt-1">Gunakan <a href="{{ route('ai.index') }}" class="text-emerald-600 font-bold underline">Smart AI Paste</a> atau klik tombol <strong>Manual</strong> di atas.</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($reports->hasPages())
        <div class="px-5 py-3.5 border-t border-slate-200 bg-slate-50/70">
            {{ $reports->links() }}
        </div>
    @endif
</div>
@endsection
