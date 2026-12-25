@extends('layouts.app')

@section('title', 'Master Personel - Daily Report RWWD AI')
@section('header', 'Master Personel')
@section('subheader', 'Kelola daftar resmi Operator, Supervisor, dan Foreman/PA untuk normalisasi nama AI.')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <!-- Add Form -->
    <div class="lg:col-span-4 bg-white rounded-2xl border border-slate-200/80 p-6 shadow-card h-fit lg:sticky lg:top-24">
        <div class="flex items-center gap-3 mb-4">
            <span class="w-10 h-10 rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white flex items-center justify-center shadow-sm">
                <i class="fa-solid fa-user-plus text-sm"></i>
            </span>
            <div>
                <h2 class="font-extrabold text-slate-900 text-sm">Tambah / Update Personel</h2>
                <p class="text-[11px] text-slate-500">Nama tersimpan dalam huruf kapital resmi</p>
            </div>
        </div>
        <form method="POST" action="{{ route('master.personnels.store') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">Peran (Role) *</label>
                <select name="role" class="w-full px-3.5 py-2.5 text-sm font-semibold bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500">
                    <option value="operator" {{ $role === 'operator' ? 'selected' : '' }}>Operator</option>
                    <option value="supervisor" {{ $role === 'supervisor' ? 'selected' : '' }}>Supervisor</option>
                    <option value="foreman" {{ $role === 'foreman' ? 'selected' : '' }}>Foreman / PA</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">Nama Lengkap Resmi (KAPITAL) *</label>
                <input type="text" name="full_name" placeholder="Contoh: ALFONSO SIMANGUNSONG" required
                       class="w-full px-3.5 py-2.5 text-sm font-semibold uppercase bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Badge No</label>
                    <input type="text" name="badge_no" placeholder="470xxx"
                           class="w-full px-3 py-2.5 text-sm font-mono bg-slate-50 border border-slate-200 rounded-xl focus:bg-white">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Unit Biasa</label>
                    <input type="text" name="default_equipment" placeholder="RDP-749015"
                           class="w-full px-3 py-2.5 text-sm font-mono uppercase bg-slate-50 border border-slate-200 rounded-xl focus:bg-white">
                </div>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">Job Title</label>
                <input type="text" name="job_title" placeholder="Operator Excavator"
                       class="w-full px-3.5 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500">
            </div>
            <button type="submit"
                    class="w-full py-3 bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-500 hover:to-teal-500 text-white text-xs font-bold rounded-xl shadow-glow-emerald transition cursor-pointer">
                <i class="fa-solid fa-floppy-disk mr-1.5"></i> Simpan Personel
            </button>
        </form>
    </div>

    <!-- List Table -->
    <div class="lg:col-span-8 bg-white rounded-2xl border border-slate-200/80 shadow-card overflow-hidden">
        <div class="p-4 sm:px-5 border-b border-slate-200/80 bg-slate-50/70 flex flex-wrap items-center justify-between gap-3">
            <!-- Segmented Role Tabs -->
            <div class="inline-flex p-1 rounded-xl bg-slate-200/70 gap-1 text-xs font-bold">
                <a href="{{ route('master.personnels', ['role' => 'operator']) }}"
                   class="px-3 py-1.5 rounded-lg transition {{ $role === 'operator' ? 'bg-slate-900 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                    Operator <span class="ml-1 font-mono opacity-80">({{ $counts['operator'] }})</span>
                </a>
                <a href="{{ route('master.personnels', ['role' => 'supervisor']) }}"
                   class="px-3 py-1.5 rounded-lg transition {{ $role === 'supervisor' ? 'bg-slate-900 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                    Supervisor <span class="ml-1 font-mono opacity-80">({{ $counts['supervisor'] }})</span>
                </a>
                <a href="{{ route('master.personnels', ['role' => 'foreman']) }}"
                   class="px-3 py-1.5 rounded-lg transition {{ $role === 'foreman' ? 'bg-slate-900 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                    Foreman/PA <span class="ml-1 font-mono opacity-80">({{ $counts['foreman'] }})</span>
                </a>
            </div>
            <form method="GET" action="{{ route('master.personnels') }}" class="flex gap-2">
                <input type="hidden" name="role" value="{{ $role }}">
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-400 pointer-events-none">
                        <i class="fa-solid fa-magnifying-glass text-[11px]"></i>
                    </span>
                    <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama / badge..."
                           class="pl-8 pr-3 py-2 text-xs bg-white border border-slate-200 rounded-xl focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500">
                </div>
                <button type="submit" class="px-3.5 py-2 text-xs font-bold text-white bg-slate-900 hover:bg-slate-800 rounded-xl transition cursor-pointer">Cari</button>
            </form>
        </div>

        <div tabindex="0" role="region" aria-label="Daftar master personel" class="overflow-x-auto scroller">
            <table class="w-full text-xs text-left table-sticky">
                <thead class="bg-slate-900 text-slate-100 uppercase text-[10px] font-bold tracking-wider">
                    <tr>
                        <th class="px-5 py-3.5">Badge</th>
                        <th class="px-4 py-3.5">Nama Resmi</th>
                        <th class="px-4 py-3.5">Job Title</th>
                        <th class="px-4 py-3.5">Unit Biasa</th>
                        <th class="px-5 py-3.5 text-center w-20">Hapus</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($personnels as $p)
                        <tr class="hover:bg-emerald-50/40 transition-colors">
                            <td class="px-5 py-3 font-mono text-slate-500">{{ $p->badge_no ?: '-' }}</td>
                            <td class="px-4 py-3 font-bold text-slate-900">{{ $p->full_name }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $p->job_title ?: '-' }}</td>
                            <td class="px-4 py-3">
                                @if($p->default_equipment)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-emerald-50 border border-emerald-200/80 font-mono text-[11px] font-bold text-emerald-700">
                                        {{ $p->default_equipment }}
                                    </span>
                                @else
                                    <span class="text-slate-400">-</span>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-center">
                                <form method="POST" action="{{ route('master.personnels.destroy', $p) }}" onsubmit="return confirm('Hapus {{ $p->full_name }}?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="p-2 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition cursor-pointer" title="Hapus">
                                        <i class="fa-solid fa-trash-can"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-12 text-center text-slate-400">Tidak ada personel ditemukan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($personnels->hasPages())
            <div class="p-4 bg-slate-50/70 border-t border-slate-200">{{ $personnels->links() }}</div>
        @endif
    </div>
</div>
@endsection
