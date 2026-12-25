@extends('layouts.app')

@section('title', 'Staging Review AI - Daily Report RWWD AI')
@section('header', 'Review & Validasi Hasil Ekstraksi')
@section('subheader', 'Periksa dan sesuaikan langsung di tabel sebelum disimpan ke database laporan bulanan.')

@section('content')
@php
    $totalRows      = count($parsedRows);
    $warningCount   = collect($parsedRows)->where('needs_review', true)->count();
    $duplicateCount = collect($parsedRows)->where('is_duplicate', true)->count();
    $validCount     = $totalRows - $warningCount;
    $equipmentList  = collect($equipmentMap)->map(fn ($name, $code) => [
        'no_equipment'   => (string) $code,
        'equipment_name' => (string) $name,
    ])->values();
@endphp

<div x-data="stagingManager({
        totalRows: {{ $totalRows }},
        masterSupervisors: @js($supervisors->values()),
        masterEquipments: @js($equipmentList),
        dbCoverageByDate: @js($dbCoverageByDate)
     })"
     x-init="init()"
     class="space-y-5">
    <!-- Top Summary Strip -->
    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-card flex flex-wrap items-center justify-between gap-4">
        <div class="flex flex-wrap items-center gap-4">
            <div class="w-12 h-12 rounded-2xl {{ $warningCount > 0 ? 'bg-gradient-to-br from-amber-400 to-orange-500 text-white' : 'bg-gradient-to-br from-emerald-500 to-teal-600 text-white' }} flex items-center justify-center text-xl shadow-sm shrink-0">
                <i class="fa-solid {{ $warningCount > 0 ? 'fa-triangle-exclamation' : 'fa-circle-check' }}"></i>
            </div>
            <div>
                <h2 class="font-extrabold text-slate-900 text-base">
                    Berhasil mengekstrak <span class="font-mono text-emerald-700" x-text="rowCount">{{ $totalRows }}</span> baris laporan
                </h2>
                <div class="flex flex-wrap items-center gap-2 mt-1.5 text-[11px]">
                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 font-bold">
                        <i class="fa-solid fa-check text-[9px]"></i> {{ $validCount }} Valid
                    </span>
                    @if($warningCount > 0)
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-amber-50 text-amber-800 border border-amber-200 font-bold">
                            <i class="fa-solid fa-triangle-exclamation text-[9px]"></i> {{ $warningCount }} Perlu Cek Manual
                        </span>
                    @endif
                    @if($duplicateCount > 0)
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-rose-50 text-rose-700 border border-rose-200 font-bold">
                            <i class="fa-solid fa-clone text-[9px]"></i> {{ $duplicateCount }} Terindikasi Duplikat DB
                        </span>
                    @endif
                </div>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if($warningCount > 0)
                <div class="inline-flex rounded-xl bg-slate-100 p-1 border border-slate-200 text-xs font-bold">
                    <button type="button" @click="filterMode = 'all'"
                            :class="filterMode === 'all' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-500 hover:text-slate-800'"
                            class="px-3 py-1.5 rounded-lg transition cursor-pointer">
                        Semua ({{ $totalRows }})
                    </button>
                    <button type="button" @click="filterMode = 'warning'"
                            :class="filterMode === 'warning' ? 'bg-amber-500 text-white shadow-xs' : 'text-amber-700 hover:text-amber-900'"
                            class="px-3 py-1.5 rounded-lg transition cursor-pointer">
                        Perlu Cek ({{ $warningCount }})
                    </button>
                </div>
            @endif

            <button type="button" @click="showChecklist = !showChecklist"
                    class="px-3.5 py-2 text-xs font-bold rounded-xl transition cursor-pointer border"
                    :class="showChecklist ? 'bg-amber-50 text-amber-800 border-amber-200 hover:bg-amber-100' : 'bg-slate-100 text-slate-700 border-slate-200 hover:bg-slate-200'">
                <i class="fa-solid fa-clipboard-list mr-1"></i>
                <span>Checklist Belum Lapor</span>
                <span class="ml-1 px-1.5 py-0.5 rounded-full text-[10px] font-mono bg-white/80 text-slate-800"
                      x-text="supervisorStats().missing + ' Spv • ' + equipmentStats().missing + ' Unit'"></span>
            </button>

            <button type="button" @click="showRaw = !showRaw"
                    class="px-3.5 py-2 text-xs font-bold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-xl transition cursor-pointer">
                <i class="fa-regular fa-file-lines mr-1"></i>
                <span x-text="showRaw ? 'Sembunyikan Chat Asli' : 'Lihat Chat Asli'"></span>
            </button>
            <a href="{{ route('ai.index') }}"
               class="px-3.5 py-2 text-xs font-bold text-rose-700 bg-rose-50 hover:bg-rose-100 border border-rose-200/80 rounded-xl transition">
                <i class="fa-solid fa-rotate-left mr-1"></i> Ulangi
            </a>
        </div>
    </div>

    <!-- Checklist Supervisor & Unit Belum Lapor (Sebelum Simpan ke DB) -->
    <div x-show="showChecklist" x-transition class="bg-white rounded-2xl border border-slate-200/80 shadow-card overflow-hidden">
        <div class="px-5 py-4 bg-slate-50/80 border-b border-slate-200/80 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <span class="w-9 h-9 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-list-check text-sm"></i>
                </span>
                <div>
                    <h3 class="font-extrabold text-slate-900 text-sm">Checklist Kelengkapan Sebelum Konfirmasi Simpan ke DB</h3>
                    <p class="text-[11px] text-slate-500">
                        Menggabungkan data yang <strong>sudah ada di DB</strong> + <strong>tabel staging ini</strong> secara real-time saat Anda mengedit baris.
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <template x-if="availableDates.length > 0">
                    <div class="flex items-center gap-1.5">
                        <label class="text-[11px] font-bold text-slate-500">Tanggal:</label>
                        <select x-model="selectedDate"
                                class="px-2.5 py-1.5 text-xs font-mono font-bold bg-white border border-slate-200 rounded-xl focus:ring-2 focus:ring-emerald-500/30">
                            <template x-for="dt in availableDates" :key="dt">
                                <option :value="dt" x-text="dt"></option>
                            </template>
                        </select>
                    </div>
                </template>

                <div class="inline-flex rounded-xl bg-slate-200/70 p-1 text-xs font-bold">
                    <button type="button" @click="checklistTab = 'missing'"
                            :class="checklistTab === 'missing' ? 'bg-slate-900 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900'"
                            class="px-3 py-1 rounded-lg transition cursor-pointer">
                        Belum Lapor Saja
                    </button>
                    <button type="button" @click="checklistTab = 'all'"
                            :class="checklistTab === 'all' ? 'bg-slate-900 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900'"
                            class="px-3 py-1 rounded-lg transition cursor-pointer">
                        Semua Master
                    </button>
                </div>
            </div>
        </div>

        <div class="p-5 grid grid-cols-1 lg:grid-cols-12 gap-5">
            <!-- Checklist Supervisor -->
            <div class="lg:col-span-5 border border-slate-200/80 rounded-2xl p-4 bg-slate-50/40 flex flex-col">
                <div class="flex items-center justify-between gap-2 mb-3">
                    <div>
                        <h4 class="text-xs font-extrabold text-slate-900 uppercase tracking-wider">Supervisor</h4>
                        <p class="text-[11px] text-slate-500 mt-0.5">
                            <span class="font-bold text-emerald-700" x-text="supervisorStats().reported"></span>/<span x-text="supervisorStats().total"></span> sudah lapor
                            &bull;
                            <span class="font-bold" :class="supervisorStats().missing > 0 ? 'text-rose-600' : 'text-emerald-600'"
                                  x-text="supervisorStats().missing + ' belum lapor'"></span>
                        </p>
                    </div>
                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold"
                          :class="supervisorStats().missing > 0 ? 'bg-rose-100 text-rose-700 border border-rose-200' : 'bg-emerald-100 text-emerald-700 border border-emerald-200'"
                          x-text="supervisorStats().missing > 0 ? supervisorStats().missing + ' Kurang' : 'Lengkap'"></span>
                </div>

                <div class="max-h-56 overflow-y-auto scroller pr-1 space-y-1.5">
                    <template x-for="item in filteredSupervisors()" :key="item.name">
                        <div class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl border text-xs bg-white"
                             :class="item.status === 'missing' ? 'border-rose-200/90 bg-rose-50/40' : 'border-slate-200/80'">
                            <span class="font-bold text-slate-800 truncate" x-text="item.name"></span>
                            <div class="flex items-center gap-1 shrink-0 text-[10px] font-bold">
                                <template x-if="item.status === 'missing'">
                                    <span class="px-2 py-0.5 rounded-full bg-rose-100 text-rose-700">Belum Lapor</span>
                                </template>
                                <template x-if="item.dbApproved + item.dbDraft > 0">
                                    <span class="px-2 py-0.5 rounded-full bg-blue-50 text-blue-700 border border-blue-200"
                                          x-text="'DB: ' + (item.dbApproved + item.dbDraft)"></span>
                                </template>
                                <template x-if="item.stagingCount > 0">
                                    <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700 border border-emerald-200"
                                          x-text="'Staging: ' + item.stagingCount"></span>
                                </template>
                            </div>
                        </div>
                    </template>
                    <div x-show="filteredSupervisors().length === 0" class="py-6 text-center text-xs text-emerald-700 font-semibold">
                        <i class="fa-solid fa-circle-check mr-1"></i> Semua supervisor sudah ada laporannya untuk tanggal ini.
                    </div>
                </div>
            </div>

            <!-- Checklist Unit Equipment -->
            <div class="lg:col-span-7 border border-slate-200/80 rounded-2xl p-4 bg-slate-50/40 flex flex-col">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                    <div>
                        <h4 class="text-xs font-extrabold text-slate-900 uppercase tracking-wider">Unit Equipment (Master)</h4>
                        <p class="text-[11px] text-slate-500 mt-0.5">
                            <span class="font-bold text-emerald-700" x-text="equipmentStats().reported"></span>/<span x-text="equipmentStats().total"></span> unit terlapor
                            &bull;
                            <span class="font-bold" :class="equipmentStats().missing > 0 ? 'text-amber-700' : 'text-emerald-600'"
                                  x-text="equipmentStats().missing + ' belum lapor'"></span>
                        </p>
                    </div>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-2.5 flex items-center text-slate-400 pointer-events-none">
                            <i class="fa-solid fa-magnifying-glass text-[10px]"></i>
                        </span>
                        <input type="text" x-model="equipSearch" placeholder="Filter RDP / jenis alat..."
                               class="pl-7 pr-3 py-1.5 text-xs bg-white border border-slate-200 rounded-xl focus:ring-2 focus:ring-emerald-500/30 w-48 sm:w-56">
                    </div>
                </div>

                <div class="max-h-56 overflow-y-auto scroller pr-1 grid grid-cols-1 sm:grid-cols-2 gap-1.5">
                    <template x-for="eq in filteredEquipments()" :key="eq.code">
                        <div class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl border text-xs bg-white"
                             :class="eq.status === 'missing' ? 'border-amber-200/90 bg-amber-50/35' : 'border-slate-200/80'">
                            <div class="min-w-0">
                                <div class="font-mono font-bold text-slate-900" x-text="eq.code"></div>
                                <div class="text-[10px] text-slate-500 truncate" :title="eq.name" x-text="eq.name"></div>
                            </div>
                            <div class="flex items-center gap-1 shrink-0 text-[10px] font-bold">
                                <template x-if="eq.status === 'missing'">
                                    <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800">Belum</span>
                                </template>
                                <template x-if="eq.dbApproved + eq.dbDraft > 0">
                                    <span class="px-2 py-0.5 rounded-full bg-blue-50 text-blue-700 border border-blue-200"
                                          x-text="'DB:' + (eq.dbApproved + eq.dbDraft)"></span>
                                </template>
                                <template x-if="eq.stagingCount > 0">
                                    <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700 border border-emerald-200"
                                          x-text="'Stg:' + eq.stagingCount"></span>
                                </template>
                            </div>
                        </div>
                    </template>
                    <div x-show="filteredEquipments().length === 0" class="sm:col-span-2 py-6 text-center text-xs text-slate-500 font-medium">
                        Tidak ada unit yang sesuai filter pada tanggal ini.
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Collapsible Raw Text -->
    <div x-show="showRaw" x-cloak x-transition class="bg-slate-950 text-slate-200 rounded-2xl p-5 shadow-card border border-slate-800">
        <div class="flex items-center justify-between mb-2.5">
            <span class="text-xs font-bold text-emerald-400 flex items-center gap-2">
                <i class="fa-brands fa-whatsapp"></i> Teks Chat WhatsApp Mentah (Referensi Pengecekan)
            </span>
            <button type="button" @click="showRaw = false" class="text-xs text-slate-400 hover:text-white cursor-pointer">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <pre class="text-xs font-mono whitespace-pre-wrap max-h-64 overflow-y-auto scroller leading-relaxed text-slate-300 bg-slate-900/80 p-4 rounded-xl border border-slate-800">{{ $rawText }}</pre>
    </div>

    <!-- Datalists for Autocomplete -->
    <datalist id="list-supervisors">
        @foreach($supervisors as $s)<option value="{{ $s }}">@endforeach
    </datalist>
    <datalist id="list-foremen">
        @foreach($foremen as $f)<option value="{{ $f }}">@endforeach
    </datalist>
    <datalist id="list-operators">
        @foreach($operators as $o)<option value="{{ $o }}">@endforeach
    </datalist>
    <datalist id="list-equipments">
        @foreach($equipmentMap as $code => $name)<option value="{{ $code }}">{{ $name }}</option>@endforeach
    </datalist>

    <!-- Staging Editable Form -->
    <form method="POST" action="{{ route('ai.store-batch') }}" @submit="confirmSubmit($event)">
        @csrf
        <input type="hidden" name="raw_log_id" value="{{ $rawLogId }}">

        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-card overflow-hidden">
            <div tabindex="0" role="region" aria-label="Tabel pratinjau hasil ekstraksi AI" class="overflow-x-auto max-h-[66vh] scroller">
                <table class="w-full text-xs text-left border-collapse table-sticky" id="stagingTable">
                    <thead class="bg-slate-900 text-slate-100 uppercase text-[10px] font-bold tracking-wider">
                        <tr>
                            <th class="px-2.5 py-3.5 text-center w-10">#</th>
                            <th class="px-2 py-3.5 min-w-[138px]">Date</th>
                            <th class="px-2 py-3.5 min-w-[180px]">Supervisor</th>
                            <th class="px-2 py-3.5 min-w-[165px]">Foreman</th>
                            <th class="px-2 py-3.5 min-w-[135px]">SAP</th>
                            <th class="px-2 py-3.5 min-w-[215px]">Lokasi Kerja</th>
                            <th class="px-2 py-3.5 min-w-[215px]">Job Description</th>
                            <th class="px-2 py-3.5 min-w-[165px]">Operator</th>
                            <th class="px-2 py-3.5 min-w-[130px]">No Equipment</th>
                            <th class="px-2 py-3.5 min-w-[205px]">Equipment (Auto)</th>
                            <th class="px-2 py-3.5 min-w-[95px] text-center">Progress</th>
                            <th class="px-2 py-3.5 min-w-[68px] text-center">Work</th>
                            <th class="px-2 py-3.5 min-w-[68px] text-center">Std By</th>
                            <th class="px-2 py-3.5 min-w-[72px] text-center">Non Bill</th>
                            <th class="px-2 py-3.5 min-w-[215px]">Keterangan</th>
                            <th class="px-2.5 py-3.5 text-center">Hapus</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200/80" id="stagingBody" @input="recomputeCoverage()" @change="recomputeCoverage()">
                        @foreach($parsedRows as $idx => $row)
                            @php $isWarn = !empty($row['needs_review']); @endphp
                            <tr class="staging-row transition-colors {{ $isWarn ? 'bg-amber-50/75 border-l-4 border-l-amber-400' : 'hover:bg-slate-50/90 border-l-4 border-l-emerald-500/40' }}"
                                x-show="filterMode === 'all' || {{ $isWarn ? 'true' : 'false' }}">
                                <td class="px-2 py-2.5 text-center font-mono font-bold text-slate-500 align-top">
                                    <div>{{ $idx + 1 }}</div>
                                    @if($isWarn)
                                        <div class="text-amber-600 mt-1.5" title="{{ $row['review_note'] }}">
                                            <i class="fa-solid fa-triangle-exclamation"></i>
                                        </div>
                                    @else
                                        <div class="text-emerald-500 mt-1.5" title="Valid">
                                            <i class="fa-solid fa-circle-check text-[10px]"></i>
                                        </div>
                                    @endif
                                </td>
                                <td class="p-1.5 align-top">
                                    <input type="date" name="rows[{{ $idx }}][report_date]" value="{{ $row['report_date'] }}" required
                                           class="w-full px-2 py-1.5 border border-slate-200 rounded-lg text-xs bg-white font-mono focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500">
                                    @if(!empty($row['review_note']))
                                        <div class="mt-1.5 text-[10px] text-amber-900 bg-amber-100/95 border border-amber-200 px-2 py-1 rounded-lg font-semibold leading-snug">
                                            {{ $row['review_note'] }}
                                        </div>
                                    @endif
                                </td>
                                <td class="p-1.5 align-top">
                                    <input type="text" list="list-supervisors" name="rows[{{ $idx }}][supervisor]" value="{{ $row['supervisor'] }}" required
                                           class="w-full px-2.5 py-1.5 border border-slate-200 rounded-lg text-xs bg-white font-bold text-slate-900 focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500">
                                </td>
                                <td class="p-1.5 align-top">
                                    <input type="text" list="list-foremen" name="rows[{{ $idx }}][foreman]" value="{{ $row['foreman'] }}"
                                           class="w-full px-2.5 py-1.5 border border-slate-200 rounded-lg text-xs bg-white focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500">
                                </td>
                                <td class="p-1.5 align-top">
                                    <textarea name="rows[{{ $idx }}][sap_no]" rows="2"
                                              class="w-full px-2 py-1.5 border border-slate-200 rounded-lg text-xs bg-white font-mono focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500">{{ $row['sap_no'] }}</textarea>
                                </td>
                                <td class="p-1.5 align-top">
                                    <textarea name="rows[{{ $idx }}][lokasi_kerja]" rows="2"
                                              class="w-full px-2 py-1.5 border border-slate-200 rounded-lg text-xs bg-white focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500">{{ $row['lokasi_kerja'] }}</textarea>
                                </td>
                                <td class="p-1.5 align-top">
                                    <textarea name="rows[{{ $idx }}][job_description]" rows="2"
                                              class="w-full px-2 py-1.5 border border-slate-200 rounded-lg text-xs bg-white focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500">{{ $row['job_description'] }}</textarea>
                                </td>
                                <td class="p-1.5 align-top">
                                    <input type="text" list="list-operators" name="rows[{{ $idx }}][operator]" value="{{ $row['operator'] }}"
                                           class="w-full px-2.5 py-1.5 border border-slate-200 rounded-lg text-xs bg-white font-medium focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500">
                                </td>
                                <td class="p-1.5 align-top">
                                    <input type="text" list="list-equipments" name="rows[{{ $idx }}][no_equipment]" value="{{ $row['no_equipment'] }}"
                                           oninput="syncEquipmentName(this)"
                                           class="w-full px-2 py-1.5 border {{ $row['no_equipment'] === '[CEK MANUAL]' ? 'border-rose-400 bg-rose-50 text-rose-700 font-bold' : 'border-emerald-200 bg-emerald-50/40 font-mono font-bold text-emerald-700' }} rounded-lg text-xs focus:ring-2 focus:ring-emerald-500/30">
                                </td>
                                <td class="p-1.5 align-top">
                                    <input type="text" name="rows[{{ $idx }}][equipment]" value="{{ $row['equipment'] }}"
                                           class="equip-name-input w-full px-2 py-1.5 border border-slate-200/80 rounded-lg text-xs bg-slate-50 text-slate-700">
                                </td>
                                <td class="p-1.5 align-top">
                                    <input type="text" name="rows[{{ $idx }}][progress_productivity]" value="{{ $row['progress_productivity'] }}"
                                           title="1 = 100%, 0.4 = 40%, 100M, CONTINUE, 3 Load, 2 Load ( 10.000 L )"
                                           class="w-full px-2 py-1.5 border border-slate-200 rounded-lg text-xs bg-white text-center font-bold text-slate-800">
                                </td>
                                <td class="p-1.5 align-top">
                                    <input type="text" name="rows[{{ $idx }}][working]" value="{{ $row['working'] }}"
                                           class="w-full px-1.5 py-1.5 border border-slate-200 rounded-lg text-xs bg-white text-center font-mono font-extrabold text-slate-900">
                                </td>
                                <td class="p-1.5 align-top">
                                    <input type="text" name="rows[{{ $idx }}][stand_by]" value="{{ $row['stand_by'] }}"
                                           class="w-full px-1.5 py-1.5 border border-slate-200 rounded-lg text-xs bg-white text-center font-mono font-semibold text-amber-700">
                                </td>
                                <td class="p-1.5 align-top">
                                    <input type="text" name="rows[{{ $idx }}][non_billable]" value="{{ $row['non_billable'] }}"
                                           class="w-full px-1.5 py-1.5 border border-slate-200 rounded-lg text-xs bg-white text-center font-mono font-semibold text-rose-700">
                                </td>
                                <td class="p-1.5 align-top">
                                    <textarea name="rows[{{ $idx }}][keterangan]" rows="2"
                                              class="w-full px-2 py-1.5 border border-slate-200 rounded-lg text-xs bg-white focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500">{{ $row['keterangan'] }}</textarea>
                                </td>
                                <td class="p-1.5 text-center align-top">
                                    <button type="button" @click="$event.target.closest('tr').remove(); recomputeCoverage()"
                                            class="p-2 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition cursor-pointer" title="Hapus baris ini">
                                        <i class="fa-solid fa-trash-can"></i>
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="px-5 py-4 bg-slate-50/90 border-t border-slate-200 flex flex-wrap items-center justify-between gap-3">
                <p class="text-[11px] text-slate-500">
                    <i class="fa-solid fa-circle-info text-emerald-600 mr-1"></i>
                    <strong>Format Progress:</strong> <code class="px-1 py-0.5 bg-white border border-slate-200 rounded font-mono">1</code> = 100%,
                    <code class="px-1 py-0.5 bg-white border border-slate-200 rounded font-mono">0.4</code> = 40%,
                    <code class="px-1 py-0.5 bg-white border border-slate-200 rounded font-mono">100M</code>,
                    <code class="px-1 py-0.5 bg-white border border-slate-200 rounded font-mono">CONTINUE</code>,
                    <code class="px-1 py-0.5 bg-white border border-slate-200 rounded font-mono">3 Load</code>.
                </p>
                <div class="flex flex-wrap items-center gap-3">
                    <span x-show="equipmentStats().missing > 0" x-cloak
                          class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-xs font-bold">
                        <i class="fa-solid fa-triangle-exclamation text-[11px]"></i>
                        <span x-text="equipmentStats().missing + ' unit belum lapor (' + selectedDate + ')'"></span>
                    </span>
                    <button type="submit"
                            class="inline-flex items-center gap-2 px-6 py-3 rounded-xl bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-500 hover:to-teal-500 text-white text-sm font-bold shadow-glow-emerald transition-all cursor-pointer">
                        <i class="fa-solid fa-database"></i>
                        <span>Simpan <span x-text="rowCount">{{ $totalRows }}</span> Baris ke MySQL</span>
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
    const equipmentMap = @json($equipmentMap);

    function syncEquipmentName(inputEl) {
        const code = inputEl.value.trim().toUpperCase();
        const row = inputEl.closest('tr');
        const nameInput = row.querySelector('.equip-name-input');
        if (equipmentMap[code]) {
            nameInput.value = equipmentMap[code];
            inputEl.classList.remove('border-rose-400', 'bg-rose-50', 'text-rose-700');
            inputEl.classList.add('border-emerald-200', 'bg-emerald-50/40', 'text-emerald-700');
        }
    }

    function stagingManager(config) {
        return {
            showRaw: false,
            showChecklist: true,
            filterMode: 'all',
            checklistTab: 'missing',
            equipSearch: '',
            rowCount: config.totalRows || 0,
            masterSupervisors: config.masterSupervisors || [],
            masterEquipments: config.masterEquipments || [],
            dbCoverageByDate: config.dbCoverageByDate || {},
            availableDates: [],
            selectedDate: '',
            stagingCoverage: {},

            init() {
                this.recomputeCoverage();
            },

            recomputeCoverage() {
                const rows = document.querySelectorAll('#stagingBody tr.staging-row');
                this.rowCount = rows.length;

                const cov = {};
                const datesSet = new Set();

                rows.forEach((tr) => {
                    const dateInput = tr.querySelector('input[name$="[report_date]"]');
                    const supInput  = tr.querySelector('input[name$="[supervisor]"]');
                    const eqInput   = tr.querySelector('input[name$="[no_equipment]"]');

                    const date = (dateInput?.value || '').trim();
                    const sup  = (supInput?.value || '').trim().toUpperCase();
                    const eq   = (eqInput?.value || '').trim().toUpperCase();

                    if (!date) return;
                    datesSet.add(date);

                    if (!cov[date]) {
                        cov[date] = { supervisors: {}, equipments: {} };
                    }

                    if (sup && !sup.includes('OPERATOR SPARE')) {
                        cov[date].supervisors[sup] = (cov[date].supervisors[sup] || 0) + 1;
                    }

                    if (eq && eq !== '-' && eq !== '[CEK MANUAL]') {
                        cov[date].equipments[eq] = (cov[date].equipments[eq] || 0) + 1;
                    }
                });

                this.stagingCoverage = cov;
                this.availableDates = Array.from(datesSet).sort();

                if (!this.selectedDate || !datesSet.has(this.selectedDate)) {
                    this.selectedDate = this.availableDates[0] || '';
                }
            },

            buildSupervisorItems() {
                const date = this.selectedDate;
                const dbSup  = (this.dbCoverageByDate[date]?.supervisors) || {};
                const stgSup = (this.stagingCoverage[date]?.supervisors) || {};

                return this.masterSupervisors.map((rawName) => {
                    const name = String(rawName).trim().toUpperCase();
                    const dbEntry = dbSup[name] || { approved: 0, draft: 0 };
                    const dbApproved = dbEntry.approved || 0;
                    const dbDraft = dbEntry.draft || 0;
                    const stagingCount = stgSup[name] || 0;
                    const reported = (dbApproved + dbDraft + stagingCount) > 0;

                    return {
                        name,
                        dbApproved,
                        dbDraft,
                        stagingCount,
                        status: reported ? 'reported' : 'missing',
                    };
                });
            },

            supervisorStats() {
                const items = this.buildSupervisorItems();
                const reported = items.filter((i) => i.status !== 'missing').length;
                return {
                    total: items.length,
                    reported,
                    missing: items.length - reported,
                };
            },

            filteredSupervisors() {
                const items = this.buildSupervisorItems();
                if (this.checklistTab === 'missing') {
                    return items.filter((i) => i.status === 'missing');
                }
                return items;
            },

            buildEquipmentItems() {
                const date = this.selectedDate;
                const dbEq  = (this.dbCoverageByDate[date]?.equipments) || {};
                const stgEq = (this.stagingCoverage[date]?.equipments) || {};

                return this.masterEquipments.map((eq) => {
                    const code = String(eq.no_equipment).trim().toUpperCase();
                    const name = String(eq.equipment_name || '');
                    const dbEntry = dbEq[code] || { approved: 0, draft: 0 };
                    const dbApproved = dbEntry.approved || 0;
                    const dbDraft = dbEntry.draft || 0;
                    const stagingCount = stgEq[code] || 0;
                    const reported = (dbApproved + dbDraft + stagingCount) > 0;

                    return {
                        code,
                        name,
                        dbApproved,
                        dbDraft,
                        stagingCount,
                        status: reported ? 'reported' : 'missing',
                    };
                });
            },

            equipmentStats() {
                const items = this.buildEquipmentItems();
                const reported = items.filter((i) => i.status !== 'missing').length;
                return {
                    total: items.length,
                    reported,
                    missing: items.length - reported,
                };
            },

            filteredEquipments() {
                const q = this.equipSearch.trim().toLowerCase();
                return this.buildEquipmentItems().filter((item) => {
                    if (this.checklistTab === 'missing' && item.status !== 'missing') {
                        return false;
                    }
                    if (q && !item.code.toLowerCase().includes(q) && !item.name.toLowerCase().includes(q)) {
                        return false;
                    }
                    return true;
                });
            },

            confirmSubmit(event) {
                const eq = this.equipmentStats();
                if (eq.total > 0 && eq.missing > 0) {
                    const ok = confirm(
                        `Perhatian: Untuk tanggal ${this.selectedDate || 'ini'}, baru ${eq.reported}/${eq.total} unit terlapor (${eq.missing} unit belum lapor).\n\nTetap simpan ${this.rowCount} baris ke MySQL sekarang?`
                    );
                    if (!ok) {
                        event.preventDefault();
                    }
                }
            },
        };
    }
</script>
@endpush
