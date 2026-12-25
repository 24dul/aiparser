@extends('layouts.app')

@section('title', 'Antrean WhatsApp Bot - Daily Report RWWD AI')
@section('header', 'Antrean Review WhatsApp Bot')
@section('subheader', 'Tinjau, edit, atau setujui laporan otomatis yang masuk dari webhook WhatsApp.')

@section('content')
<!-- Info Webhook Card -->
<div x-data="{ copied: '' }" class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-slate-900 via-slate-900 to-emerald-950 text-slate-100 p-6 mb-6 shadow-card border border-slate-800">
    <div class="pointer-events-none absolute -right-10 -top-10 w-48 h-48 rounded-full bg-emerald-500/15 blur-2xl"></div>
    <div class="relative flex flex-wrap items-center justify-between gap-5">
        <div class="max-w-3xl">
            <div class="inline-flex items-center gap-2 px-2.5 py-1 rounded-full bg-emerald-500/15 border border-emerald-400/30 text-emerald-300 text-[11px] font-bold mb-2">
                <i class="fa-brands fa-whatsapp text-sm"></i>
                <span>Webhook Siap Pakai</span>
            </div>
            <h2 class="font-extrabold text-white text-base">Integrasi Bot WhatsApp (Fonnte / Wablas / WAHA / n8n)</h2>
            <p class="text-xs text-slate-300 mt-1 leading-relaxed">
                Setiap chat laporan supervisor yang dikirim ke Bot WA akan otomatis diproses AI dan masuk ke tabel antrean berstatus <strong>Draft</strong> — aman untuk ditinjau dulu sebelum masuk rekap bulanan resmi.
            </p>
            <div class="mt-4 flex flex-wrap items-center gap-2.5 text-xs font-mono">
                <button type="button"
                        @click="navigator.clipboard.writeText('{{ url('/api/webhook/whatsapp') }}'); copied = 'url'; setTimeout(() => copied = '', 1800)"
                        class="inline-flex items-center gap-2 px-3 py-2 bg-slate-800/90 hover:bg-slate-800 rounded-xl border border-slate-700 text-emerald-300 transition cursor-pointer">
                    <span class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-emerald-500/20 text-emerald-300">POST</span>
                    <span>{{ url('/api/webhook/whatsapp') }}</span>
                    <i class="fa-regular" :class="copied === 'url' ? 'fa-circle-check text-emerald-400' : 'fa-copy text-slate-400'"></i>
                </button>
                <button type="button"
                        @click="navigator.clipboard.writeText('{{ config('gemini.wa_webhook_secret') }}'); copied = 'secret'; setTimeout(() => copied = '', 1800)"
                        class="inline-flex items-center gap-2 px-3 py-2 bg-slate-800/90 hover:bg-slate-800 rounded-xl border border-slate-700 text-amber-300 transition cursor-pointer">
                    <span class="text-[10px] font-bold text-slate-400">X-Webhook-Secret:</span>
                    <span>{{ config('gemini.wa_webhook_secret') }}</span>
                    <i class="fa-regular" :class="copied === 'secret' ? 'fa-circle-check text-emerald-400' : 'fa-copy text-slate-400'"></i>
                </button>
            </div>
        </div>
        @if($drafts->count() > 0)
            <form method="POST" action="{{ route('reports.approve-all') }}" onsubmit="return confirm('Approve semua {{ $drafts->count() }} laporan masuk ke database resmi?')">
                @csrf
                <button type="submit" class="px-5 py-3 rounded-xl bg-gradient-to-r from-emerald-500 to-teal-500 hover:from-emerald-400 hover:to-teal-400 text-slate-950 text-xs font-extrabold shadow-glow-emerald transition cursor-pointer">
                    <i class="fa-solid fa-check-double mr-1.5"></i> Approve Semua ({{ $drafts->count() }})
                </button>
            </form>
        @endif
    </div>
</div>

<!-- Draft List -->
<div class="bg-white rounded-2xl border border-slate-200/80 shadow-card overflow-hidden" x-data="{ openRawId: null }">
    <div tabindex="0" role="region" aria-label="Daftar antrean draft WhatsApp Bot" class="overflow-x-auto scroller">
        <table class="w-full text-xs text-left table-sticky">
            <thead class="bg-slate-900 text-slate-100 uppercase text-[10px] font-bold tracking-wider">
                <tr>
                    <th class="px-4 py-3.5">Status</th>
                    <th class="px-3 py-3.5">Tanggal</th>
                    <th class="px-3 py-3.5">Supervisor / Foreman</th>
                    <th class="px-3 py-3.5">Operator</th>
                    <th class="px-3 py-3.5">No Equipment</th>
                    <th class="px-3 py-3.5">Job &amp; Lokasi</th>
                    <th class="px-3 py-3.5 text-center">Progress</th>
                    <th class="px-3 py-3.5 text-center">Work / StdBy / NB</th>
                    <th class="px-4 py-3.5 text-center">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($drafts as $d)
                    <tr class="transition-colors {{ $d->needs_review ? 'bg-amber-50/75 border-l-4 border-l-amber-400' : 'hover:bg-emerald-50/30 border-l-4 border-l-emerald-500/40' }}">
                        <td class="px-4 py-3.5 align-top">
                            @if($d->needs_review)
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-amber-100 text-amber-900 border border-amber-200 font-bold text-[10px]">
                                    <i class="fa-solid fa-triangle-exclamation"></i> Cek Manual
                                </span>
                                @if(!empty($d->review_note))
                                    <div class="mt-1.5 text-[10px] text-amber-900 bg-amber-100/90 border border-amber-200/80 px-2 py-1 rounded-lg leading-snug max-w-[190px] font-medium">
                                        {{ $d->review_note }}
                                    </div>
                                @endif
                            @else
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-800 border border-emerald-200 font-bold text-[10px]">
                                    <i class="fa-solid fa-check"></i> Valid
                                </span>
                            @endif
                        </td>
                        <td class="px-3 py-3.5 whitespace-nowrap font-mono font-semibold text-slate-600 align-top">{{ $d->report_date->format('m/d/Y') }}</td>
                        <td class="px-3 py-3.5 align-top">
                            <div class="font-bold text-slate-900">{{ $d->supervisor }}</div>
                            <div class="text-[11px] text-slate-500 mt-0.5">PA: {{ $d->foreman ?: '-' }}</div>
                            <div class="text-[10px] font-mono text-slate-400 whitespace-pre-line">SAP: {{ $d->sap_no ?: '-' }}</div>
                        </td>
                        <td class="px-3 py-3.5 font-semibold text-slate-800 align-top">{{ $d->operator ?: '-' }}</td>
                        <td class="px-3 py-3.5 align-top">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md font-mono font-bold text-[11px] {{ $d->no_equipment === '[CEK MANUAL]' ? 'bg-rose-50 text-rose-700 border border-rose-200' : 'bg-emerald-50 text-emerald-700 border border-emerald-200' }}">
                                {{ $d->no_equipment ?: '-' }}
                            </span>
                            <div class="text-[10px] text-slate-500 max-w-[180px] truncate mt-1">{{ $d->equipment }}</div>
                        </td>
                        <td class="px-3 py-3.5 max-w-xs align-top">
                            <div class="font-semibold text-slate-800 whitespace-pre-line">{{ $d->job_description }}</div>
                            <div class="text-[11px] text-slate-500 whitespace-pre-line mt-0.5">{{ $d->lokasi_kerja }}</div>
                            @if($d->rawLog)
                                <button type="button" @click="openRawId = (openRawId === {{ $d->id }} ? null : {{ $d->id }})"
                                        class="mt-1.5 inline-flex items-center gap-1 text-[10px] font-bold text-indigo-600 hover:text-indigo-800 cursor-pointer">
                                    <i class="fa-regular fa-comment-dots"></i>
                                    <span x-text="openRawId === {{ $d->id }} ? 'Tutup Chat Asli' : 'Lihat Chat WA Asli'"></span>
                                </button>
                            @endif
                        </td>
                        <td class="px-3 py-3.5 text-center align-top">
                            <span class="px-2 py-0.5 rounded-md bg-slate-100 font-bold text-slate-800">{{ $d->formatted_progress }}</span>
                        </td>
                        <td class="px-3 py-3.5 text-center whitespace-nowrap font-mono align-top">
                            <span class="font-extrabold text-slate-900">{{ $d->working ?: '-' }}</span>
                            <span class="text-slate-300">/</span>
                            <span class="font-bold text-amber-600">{{ $d->stand_by ?: '-' }}</span>
                            <span class="text-slate-300">/</span>
                            <span class="font-bold text-rose-600">{{ $d->non_billable ?: '-' }}</span>
                        </td>
                        <td class="px-4 py-3.5 whitespace-nowrap text-center align-top">
                            <div class="inline-flex items-center gap-1.5">
                                <form method="POST" action="{{ route('reports.approve', $d) }}">
                                    @csrf
                                    <button type="submit" class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg font-bold text-[11px] shadow-xs transition cursor-pointer">
                                        <i class="fa-solid fa-check mr-1"></i> Approve
                                    </button>
                                </form>
                                <a href="{{ route('reports.edit', $d) }}" class="px-2.5 py-1.5 bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200/70 rounded-lg font-bold text-[11px] transition">
                                    Edit
                                </a>
                                <form method="POST" action="{{ route('reports.destroy', $d) }}" onsubmit="return confirm('Tolak & hapus draft ini?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="p-1.5 text-rose-500 hover:bg-rose-50 rounded-lg transition cursor-pointer" title="Hapus Draft">
                                        <i class="fa-solid fa-trash-can"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @if($d->rawLog)
                        <tr x-show="openRawId === {{ $d->id }}" x-cloak class="bg-slate-950 text-slate-200">
                            <td colspan="9" class="p-4">
                                <div class="text-[11px] font-bold text-emerald-400 mb-1.5">
                                    Pesan WA Asli ({{ $d->rawLog->sender_info }} • {{ $d->rawLog->created_at->format('d M Y H:i') }}):
                                </div>
                                <pre class="text-xs font-mono whitespace-pre-wrap max-h-52 overflow-y-auto scroller bg-slate-900 p-3 rounded-xl border border-slate-800">{{ $d->rawLog->raw_text }}</pre>
                            </td>
                        </tr>
                    @endif
                @empty
                    <tr>
                        <td colspan="9" class="px-6 py-16 text-center">
                            <div class="w-14 h-14 rounded-2xl bg-emerald-50 text-emerald-500 flex items-center justify-center mx-auto mb-3 text-2xl border border-emerald-100">
                                <i class="fa-brands fa-whatsapp"></i>
                            </div>
                            <p class="text-sm font-extrabold text-slate-800">Antrean Bersih!</p>
                            <p class="text-xs text-slate-500 mt-1">Semua laporan masuk dari WhatsApp Bot sudah direview dan disetujui.</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
