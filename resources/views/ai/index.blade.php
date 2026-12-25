@extends('layouts.app')

@section('title', 'Smart AI Paste - Daily Report RWWD AI')
@section('header', 'Smart AI Paste')
@section('subheader', 'Tempel chat laporan WhatsApp supervisor dan biarkan AI mengekstrak ke tabel siap validasi.')

@section('content')
@if(!$hasApiKey)
    <div class="mb-6 p-4 rounded-2xl bg-amber-50 border border-amber-300/80 text-amber-950 flex items-start gap-3 shadow-soft">
        <span class="w-9 h-9 rounded-xl bg-amber-500 text-white flex items-center justify-center shrink-0">
            <i class="fa-solid fa-key text-sm"></i>
        </span>
        <div class="text-sm">
            <div class="font-extrabold">GROQ_API_KEY belum diisi di file .env!</div>
            <p class="mt-1 text-xs text-amber-900">Buka <a href="https://console.groq.com/keys" target="_blank" class="underline font-bold">Groq Console</a> untuk membuat API Key gratis, lalu masukkan ke <code class="px-1.5 py-0.5 rounded bg-amber-100 font-mono">GROQ_API_KEY=...</code> di file <code class="font-mono">.env</code>.</p>
        </div>
    </div>
@endif

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6"
     x-data="{
        loading: false,
        charCount: {{ strlen((string) old('raw_text')) }},
        lineCount: {{ old('raw_text') ? substr_count((string) old('raw_text'), "\n") + 1 : 0 }},
        updateStats(el) {
            const val = el.value || '';
            this.charCount = val.length;
            this.lineCount = val.trim() ? val.split(/\r?\n/).length : 0;
        },
        clearText() {
            const el = document.getElementById('raw_text');
            el.value = '';
            this.updateStats(el);
            el.focus();
        }
     }">

    <!-- Editor Chat Mentah -->
    <div class="lg:col-span-8 bg-white rounded-2xl border border-slate-200/80 shadow-card overflow-hidden flex flex-col">
        <div class="px-6 py-4 bg-slate-50/80 border-b border-slate-200/80 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white flex items-center justify-center shadow-sm">
                    <i class="fa-brands fa-whatsapp text-lg"></i>
                </div>
                <div>
                    <h2 class="font-extrabold text-slate-900 text-sm">Tempel (Paste) Chat Laporan WhatsApp</h2>
                    <p class="text-[11px] text-slate-500">Mendukung gabungan chat beberapa supervisor sekaligus, format berbeda-beda, atau terpotong.</p>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" onclick="fillSampleChat()"
                        class="px-3 py-1.5 text-xs font-bold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 border border-indigo-200/70 rounded-xl transition cursor-pointer">
                    <i class="fa-solid fa-flask mr-1"></i> Contoh Chat
                </button>
                <button type="button" @click="clearText()" x-show="charCount > 0" x-cloak
                        class="px-3 py-1.5 text-xs font-bold text-slate-600 bg-white hover:bg-slate-100 border border-slate-200 rounded-xl transition cursor-pointer">
                    <i class="fa-solid fa-eraser mr-1"></i> Bersihkan
                </button>
            </div>
        </div>

        <form method="POST" action="{{ route('ai.parse') }}" @submit="loading = true" class="p-6 flex-1 flex flex-col">
            @csrf

            <div class="relative flex-1">
                <textarea id="raw_text" name="raw_text" rows="17" required
                          @input="updateStats($event.target)"
                          placeholder="Paste seluruh teks laporan WhatsApp dari supervisor di sini...&#10;&#10;Tips: Paste 5–8 supervisor per batch untuk kecepatan optimal (2–4 detik)."
                          class="w-full p-4 text-xs font-mono bg-slate-50/90 border border-slate-200 rounded-2xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500 leading-relaxed scroller transition">{{ old('raw_text') }}</textarea>
            </div>

            <div class="mt-3 flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-500">
                <div class="flex items-center gap-3 font-mono">
                    <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-600"><strong x-text="lineCount">0</strong> baris</span>
                    <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-600"><strong x-text="charCount">0</strong> karakter</span>
                </div>
                <div class="flex items-center gap-1.5 text-slate-500">
                    <i class="fa-solid fa-shield-halved text-emerald-600"></i>
                    <span>Masuk <strong>Tabel Pratinjau (Staging)</strong> dulu sebelum disimpan ke MySQL.</span>
                </div>
            </div>

            <div class="mt-5 pt-4 border-t border-slate-100 flex flex-wrap items-center justify-between gap-3">
                <div class="inline-flex items-center gap-2 text-xs text-slate-500">
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                    <span>Model aktif: <strong class="font-mono text-slate-700">{{ config('gemini.model') }}</strong></span>
                </div>
                <button type="submit" :disabled="loading"
                        class="inline-flex items-center gap-2.5 px-6 py-3 rounded-xl bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-500 hover:to-teal-500 disabled:opacity-70 text-white text-sm font-bold shadow-glow-emerald transition-all cursor-pointer">
                    <template x-if="!loading">
                        <span class="flex items-center gap-2"><i class="fa-solid fa-wand-magic-sparkles"></i> Ekstrak Sekarang</span>
                    </template>
                    <template x-if="loading">
                        <span class="flex items-center gap-2"><i class="fa-solid fa-spinner fa-spin"></i> AI sedang mengekstrak &amp; mencocokkan Master Data...</span>
                    </template>
                </button>
            </div>
        </form>
    </div>

    <!-- Panel Kanan: Fitur AI & Riwayat -->
    <div class="lg:col-span-4 space-y-6">
        <div class="rounded-2xl bg-gradient-to-br from-slate-900 via-slate-900 to-emerald-950 text-slate-100 p-5 shadow-card border border-slate-800">
            <div class="flex items-center gap-2.5 mb-3.5">
                <span class="w-8 h-8 rounded-xl bg-emerald-500/20 text-emerald-400 flex items-center justify-center">
                    <i class="fa-solid fa-bolt text-xs"></i>
                </span>
                <h3 class="font-extrabold text-sm text-white">Yang Otomatis Dikerjakan AI</h3>
            </div>
            <ul class="text-xs space-y-2.5 text-slate-300">
                <li class="flex items-start gap-2.5">
                    <i class="fa-solid fa-circle-check text-emerald-400 mt-0.5 shrink-0"></i>
                    <span>Menggabungkan 1 alat dengan banyak lokasi / 2+ sesi kerja menjadi <strong>1 baris</strong> + menjumlahkan jam kerjanya</span>
                </li>
                <li class="flex items-start gap-2.5">
                    <i class="fa-solid fa-circle-check text-emerald-400 mt-0.5 shrink-0"></i>
                    <span>Konversi kode alat (<code class="text-emerald-300 font-mono">DT.009</code>, <code class="text-emerald-300 font-mono">EX 749049</code>, <code class="text-emerald-300 font-mono">LB-649002</code>) ke <code class="text-emerald-300 font-mono">RDP-xxxxxx</code></span>
                </li>
                <li class="flex items-start gap-2.5">
                    <i class="fa-solid fa-circle-check text-emerald-400 mt-0.5 shrink-0"></i>
                    <span>Normalisasi 6 format Progress: persen (<code class="text-emerald-300">1</code>/<code class="text-emerald-300">0.4</code>), meter (<code class="text-emerald-300">100M</code>), <code class="text-emerald-300">CONTINUE</code>, <code class="text-emerald-300">X Load</code>, Water Tank, &amp; <code class="text-emerald-300">-</code></span>
                </li>
                <li class="flex items-start gap-2.5">
                    <i class="fa-solid fa-circle-check text-emerald-400 mt-0.5 shrink-0"></i>
                    <span>Membedakan <strong>Stand By</strong> (hujan/unsafe/lowboy/permit) vs <strong>Non Billable</strong> (broken/servis/no operator), multi-SAP, &amp; <code class="text-emerald-300">OPERATOR SPARE</code></span>
                </li>
                <li class="flex items-start gap-2.5 pt-2 border-t border-white/10">
                    <i class="fa-solid fa-gauge-high text-amber-400 mt-0.5 shrink-0"></i>
                    <span><strong class="text-amber-300">Tips Cepat:</strong> Paste 5–8 supervisor per batch agar selesai dalam 2–4 detik.</span>
                </li>
            </ul>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-card">
            <div class="flex items-center justify-between mb-3.5">
                <h3 class="font-extrabold text-slate-900 text-sm">Riwayat Ekstraksi Terakhir</h3>
                <span class="text-[10px] font-bold text-slate-400 uppercase">{{ $recentLogs->count() }} log</span>
            </div>
            <div class="space-y-2.5 max-h-80 overflow-y-auto scroller pr-1">
                @forelse($recentLogs as $log)
                    <div class="p-3 rounded-xl bg-slate-50/90 hover:bg-slate-100/80 border border-slate-200/60 text-xs transition">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-bold text-slate-800 flex items-center gap-1.5">
                                <i class="fa-solid {{ $log->source === 'whatsapp_bot' ? 'fa-brands fa-whatsapp text-green-600' : 'fa-wand-magic-sparkles text-indigo-500' }} text-[11px]"></i>
                                {{ $log->source === 'whatsapp_bot' ? 'WA Bot' : 'Web Paste' }}
                            </span>
                            @if($log->status === 'success')
                                <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 font-bold text-[10px]">
                                    {{ $log->parsed_rows_count }} baris
                                </span>
                            @else
                                <span class="px-2 py-0.5 rounded-full bg-rose-100 text-rose-700 font-bold text-[10px]" title="{{ $log->error_message }}">
                                    Gagal
                                </span>
                            @endif
                        </div>
                        <div class="text-[11px] text-slate-400 font-mono mt-1">{{ $log->created_at->format('d M Y • H:i') }}</div>
                    </div>
                @empty
                    <div class="py-8 text-center text-xs text-slate-400">
                        <i class="fa-regular fa-clock text-xl mb-2 block text-slate-300"></i>
                        Belum ada riwayat ekstraksi.
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function fillSampleChat() {
    const el = document.getElementById('raw_text');
    el.value = `DH Bapak / Ibuk,
Berikut terlampir Report moving Equipment Rabu tgl 17 -11-2026
============= ====
Supervisor : Fendi.JP

Equip no : *LB-649002*
SAP         : 8600127528
PA            : Taufiq B
Driver      : Irfan.G
Job Desc:
1. Move BD-029= 5G-0113A to 4F-0204A
2. Move SD-062= 5G-0113A to 4F-0204A
3. Move BD-071= 5J-76 to 5M-79
●Working            : 5 Hrs
●Non Bilable     : 0 hrs

Daily Report Supervisor
Tanggal : SELASA,17/11/2026
1.
Supervisor : Antonius Hamzah
PA : Rizki Fajar
Operator : Alfonso. S
SAP : 8600123230/EHS
Job Description : clean up Secondary canal
Lokasi : Road L1 dr 6L-17 kejln East/b Area 10.
Equipment : Exa/Amphibi/749020
Productivity : 60 METER
Working : 6 Hours
Standby :
Non Billable : 0
Keterangan :`;
    el.dispatchEvent(new Event('input'));
}
</script>
@endpush
