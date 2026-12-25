@extends('layouts.app')

@section('title', 'Master Equipment - Daily Report RWWD AI')
@section('header', 'Master Equipment')
@section('subheader', 'Daftar resmi kode RDP-xxxxxx & nama alat berat sebagai referensi validasi AI dan Export Excel.')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <!-- Add Form -->
    <div class="lg:col-span-4 bg-white rounded-2xl border border-slate-200/80 p-6 shadow-card h-fit lg:sticky lg:top-24">
        <div class="flex items-center gap-3 mb-4">
            <span class="w-10 h-10 rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white flex items-center justify-center shadow-sm">
                <i class="fa-solid fa-truck-monster text-sm"></i>
            </span>
            <div>
                <h2 class="font-extrabold text-slate-900 text-sm">Tambah Unit Baru</h2>
                <p class="text-[11px] text-slate-500">Otomatis dipakai AI untuk mencocokkan kode alat</p>
            </div>
        </div>
        <form method="POST" action="{{ route('master.equipments.store') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">No Equipment *</label>
                <input type="text" name="no_equipment" placeholder="Contoh: RDP-749073" required
                       class="w-full px-3.5 py-2.5 text-sm font-mono font-bold uppercase bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">Nama Resmi Equipment *</label>
                <input type="text" name="equipment_name" placeholder="Contoh: Track Excavator" required
                       class="w-full px-3.5 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500">
            </div>
            <button type="submit"
                    class="w-full py-3 bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-500 hover:to-teal-500 text-white text-xs font-bold rounded-xl shadow-glow-emerald transition cursor-pointer">
                <i class="fa-solid fa-plus mr-1.5"></i> Simpan Unit Baru
            </button>
        </form>
    </div>

    <!-- List Table -->
    <div class="lg:col-span-8 bg-white rounded-2xl border border-slate-200/80 shadow-card overflow-hidden">
        <div class="p-4 sm:px-5 border-b border-slate-200/80 bg-slate-50/70 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2.5">
                <h2 id="master-equip-title" class="text-sm font-extrabold text-slate-900">Daftar Unit Terdaftar</h2>
                <span class="px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 font-mono font-bold text-[11px]">
                    {{ $equipments->total() }} unit
                </span>
            </div>
            <form method="GET" action="{{ route('master.equipments') }}" class="flex gap-2">
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-400 pointer-events-none">
                        <i class="fa-solid fa-magnifying-glass text-[11px]"></i>
                    </span>
                    <input type="text" name="search" value="{{ $search }}" placeholder="Cari kode RDP / jenis alat..."
                           class="pl-8 pr-3 py-2 text-xs bg-white border border-slate-200 rounded-xl focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500">
                </div>
                <button type="submit" class="px-3.5 py-2 text-xs font-bold text-white bg-slate-900 hover:bg-slate-800 rounded-xl transition cursor-pointer">Cari</button>
            </form>
        </div>

        <div tabindex="0" role="region" aria-labelledby="master-equip-title" class="overflow-x-auto scroller">
            <table class="w-full text-xs text-left table-sticky">
                <thead class="bg-slate-900 text-slate-100 uppercase text-[10px] font-bold tracking-wider">
                    <tr>
                        <th class="px-5 py-3.5">No Equipment</th>
                        <th class="px-4 py-3.5">Nama Resmi Equipment</th>
                        <th class="px-5 py-3.5 text-center w-20">Hapus</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($equipments as $eq)
                        <tr class="hover:bg-emerald-50/40 transition-colors">
                            <td class="px-5 py-3 whitespace-nowrap">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-lg bg-emerald-50 border border-emerald-200/80 font-mono font-bold text-emerald-700">
                                    {{ $eq->no_equipment }}
                                </span>
                            </td>
                            <td class="px-4 py-3 font-medium text-slate-800">{{ $eq->equipment_name }}</td>
                            <td class="px-5 py-3 text-center">
                                <form method="POST" action="{{ route('master.equipments.destroy', $eq) }}" onsubmit="return confirm('Hapus unit {{ $eq->no_equipment }}?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="p-2 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition cursor-pointer" title="Hapus">
                                        <i class="fa-solid fa-trash-can"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="px-5 py-12 text-center text-slate-400">Tidak ada unit equipment ditemukan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($equipments->hasPages())
            <div class="p-4 bg-slate-50/70 border-t border-slate-200">{{ $equipments->links() }}</div>
        @endif
    </div>
</div>
@endsection
