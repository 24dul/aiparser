@extends('layouts.app')

@section('title', ($report->exists ? 'Edit' : 'Tambah') . ' Laporan - Daily Report RWWD AI')
@section('header', $report->exists ? 'Edit Baris Laporan Harian' : 'Tambah Laporan Harian Manual')
@section('subheader', 'Lengkapi detail operasional harian. Format SAP, progress, dan jam akan dinormalisasi otomatis.')

@section('content')
<datalist id="list-supervisors">@foreach($supervisors as $s)<option value="{{ $s }}">@endforeach</datalist>
<datalist id="list-foremen">@foreach($foremen as $f)<option value="{{ $f }}">@endforeach</datalist>
<datalist id="list-operators">@foreach($operators as $o)<option value="{{ $o }}">@endforeach</datalist>
<datalist id="list-equipments">@foreach($equipmentMap as $code => $name)<option value="{{ $code }}">{{ $name }}</option>@endforeach</datalist>

<div class="max-w-4xl mx-auto bg-white rounded-2xl border border-slate-200/80 shadow-card overflow-hidden">
    <form method="POST" action="{{ $report->exists ? route('reports.update', $report) : route('reports.store') }}" class="divide-y divide-slate-100">
        @csrf
        @if($report->exists) @method('PUT') @endif

        <!-- Section 1: Identitas & Personel -->
        <div class="p-6 space-y-4">
            <div class="flex items-center gap-2.5">
                <span class="w-7 h-7 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center text-xs font-bold">1</span>
                <h2 class="text-sm font-extrabold text-slate-900">Identitas &amp; Personel</h2>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Tanggal *</label>
                    <input type="date" name="report_date" value="{{ old('report_date', $report->report_date ? $report->report_date->format('Y-m-d') : now()->format('Y-m-d')) }}" required
                           class="w-full px-3.5 py-2.5 text-sm font-mono bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Supervisor *</label>
                    <input type="text" list="list-supervisors" name="supervisor" value="{{ old('supervisor', $report->supervisor) }}" required
                           class="w-full px-3.5 py-2.5 text-sm font-semibold bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500 uppercase">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Foreman / PA</label>
                    <input type="text" list="list-foremen" name="foreman" value="{{ old('foreman', $report->foreman) }}"
                           class="w-full px-3.5 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500 uppercase">
                </div>
            </div>
        </div>

        <!-- Section 2: Unit & Produktivitas -->
        <div class="p-6 space-y-4">
            <div class="flex items-center gap-2.5">
                <span class="w-7 h-7 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center text-xs font-bold">2</span>
                <h2 class="text-sm font-extrabold text-slate-900">Unit Equipment &amp; Produktivitas</h2>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Operator</label>
                    <input type="text" list="list-operators" name="operator" value="{{ old('operator', $report->operator) }}"
                           class="w-full px-3.5 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500 uppercase">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">No Equipment (RDP-xxxxxx)</label>
                    <input type="text" list="list-equipments" id="no_equipment_field" name="no_equipment" value="{{ old('no_equipment', $report->no_equipment) }}"
                           oninput="autoFillEquipment(this.value)"
                           class="w-full px-3.5 py-2.5 text-sm font-mono font-bold text-emerald-700 bg-emerald-50/40 border border-emerald-200 rounded-xl focus:bg-white focus:ring-2 focus:ring-emerald-500/30 uppercase">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Equipment (Auto dari Master)</label>
                    <input type="text" id="equipment_field" name="equipment" value="{{ old('equipment', $report->equipment) }}"
                           class="w-full px-3.5 py-2.5 text-sm bg-slate-100/80 border border-slate-200 rounded-xl text-slate-700">
                </div>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Nomor SAP (bisa multi-baris atau dipisah /)</label>
                    <textarea name="sap_no" rows="2"
                              class="w-full px-3.5 py-2.5 text-sm font-mono bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500">{{ old('sap_no', $report->sap_no) }}</textarea>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Progress Productivity</label>
                    <input type="text" name="progress_productivity" value="{{ old('progress_productivity', $report->progress_productivity) }}"
                           placeholder="1=100%, 0.4=40%, 100M, CONTINUE, 3 Load"
                           class="w-full px-3.5 py-2.5 text-sm font-semibold bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500">
                    <p class="text-[11px] text-slate-400 mt-1">Contoh: <code>1</code> (100%), <code>0.4</code> (40%), <code>100M</code>, <code>CONTINUE</code>, <code>3 Load</code>, <code>2 Load ( 10.000 L )</code></p>
                </div>
            </div>
        </div>

        <!-- Section 3: Lokasi & Job Description -->
        <div class="p-6 space-y-4">
            <div class="flex items-center gap-2.5">
                <span class="w-7 h-7 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center text-xs font-bold">3</span>
                <h2 class="text-sm font-extrabold text-slate-900">Lokasi Kerja &amp; Deskripsi Pekerjaan</h2>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Lokasi Kerja</label>
                    <textarea name="lokasi_kerja" rows="3" class="w-full px-3.5 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500">{{ old('lokasi_kerja', $report->lokasi_kerja) }}</textarea>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Job Description</label>
                    <textarea name="job_description" rows="3" class="w-full px-3.5 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500">{{ old('job_description', $report->job_description) }}</textarea>
                </div>
            </div>
        </div>

        <!-- Section 4: Jam Operasional & Keterangan -->
        <div class="p-6 space-y-4">
            <div class="flex items-center gap-2.5">
                <span class="w-7 h-7 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center text-xs font-bold">4</span>
                <h2 class="text-sm font-extrabold text-slate-900">Jam Operasional &amp; Keterangan</h2>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
                <div>
                    <label class="block text-[11px] font-bold text-slate-600 mb-1.5">Working (GPS)</label>
                    <input type="text" name="working_gps" value="{{ old('working_gps', $report->working_gps) }}" class="w-full px-3 py-2.5 text-sm font-mono bg-slate-50 border border-slate-200 rounded-xl text-center focus:bg-white">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-emerald-700 mb-1.5">Working</label>
                    <input type="text" name="working" value="{{ old('working', $report->working) }}" class="w-full px-3 py-2.5 text-sm font-mono font-extrabold text-slate-900 bg-emerald-50/50 border border-emerald-200 rounded-xl text-center focus:bg-white">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-slate-600 mb-1.5">Work CCMS</label>
                    <input type="text" name="work_ccms" value="{{ old('work_ccms', $report->work_ccms) }}" class="w-full px-3 py-2.5 text-sm font-mono bg-slate-50 border border-slate-200 rounded-xl text-center focus:bg-white">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-amber-700 mb-1.5">Stand By</label>
                    <input type="text" name="stand_by" value="{{ old('stand_by', $report->stand_by) }}" class="w-full px-3 py-2.5 text-sm font-mono font-bold text-amber-700 bg-amber-50/50 border border-amber-200 rounded-xl text-center focus:bg-white">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-rose-700 mb-1.5">Non Billable</label>
                    <input type="text" name="non_billable" value="{{ old('non_billable', $report->non_billable) }}" class="w-full px-3 py-2.5 text-sm font-mono font-bold text-rose-700 bg-rose-50/50 border border-rose-200 rounded-xl text-center focus:bg-white">
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">Keterangan</label>
                <textarea name="keterangan" rows="2" class="w-full px-3.5 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500">{{ old('keterangan', $report->keterangan) }}</textarea>
            </div>
        </div>

        <!-- Footer Actions -->
        <div class="px-6 py-4 bg-slate-50/80 flex flex-wrap items-center justify-between gap-3">
            <a href="{{ $report->status === 'draft' ? route('reports.queue') : route('reports.index') }}"
               class="px-4 py-2.5 text-xs font-bold text-slate-600 hover:text-slate-900 bg-white border border-slate-200 rounded-xl transition">
                <i class="fa-solid fa-arrow-left mr-1"></i> Kembali
            </a>
            <div class="flex items-center gap-2.5">
                @if($report->exists && $report->status === 'draft')
                    <button type="submit" name="approve_now" value="1"
                            class="px-5 py-2.5 rounded-xl bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-500 hover:to-teal-500 text-white text-xs font-bold shadow-glow-emerald transition cursor-pointer">
                        <i class="fa-solid fa-check mr-1"></i> Simpan &amp; Approve
                    </button>
                @endif
                <button type="submit"
                        class="px-5 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold shadow-sm transition cursor-pointer">
                    <i class="fa-solid fa-floppy-disk mr-1"></i> Simpan Data
                </button>
            </div>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
const eqMap = @json($equipmentMap);
function autoFillEquipment(val) {
    const code = val.trim().toUpperCase();
    if (eqMap[code]) {
        document.getElementById('equipment_field').value = eqMap[code];
    }
}
</script>
@endpush
