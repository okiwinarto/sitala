@extends('layouts.app')

@section('title', 'Perjanjian Kerja Sama (PKS) Teknis - SI TALA')
@section('page-title', 'Perjanjian Kerja Sama (PKS) Teknis')
@section('page-subtitle', 'Pengelolaan dokumen perjanjian operasional teknis turunan dari MoU induk di lingkungan RSUD Sidawangi')

@section('content')
<div class="space-y-6 pb-12" x-data="{ editModalOpen: false, editPks: {} }">
    <!-- 1. KPI Stats Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-xs flex items-center justify-between">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-slate-400 block mb-1">Total PKS Teknis</span>
                <span class="text-2xl font-extrabold text-slate-900">{{ number_format($kpi['total']) }}</span>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-700 flex items-center justify-center">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
            </div>
        </div>

        <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-xs flex items-center justify-between">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-emerald-600 block mb-1">PKS Aktif Berjalan</span>
                <span class="text-2xl font-extrabold text-emerald-700">{{ number_format($kpi['aktif']) }}</span>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            </div>
        </div>

        <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-xs flex items-center justify-between">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-blue-600 block mb-1">PKS Selesai</span>
                <span class="text-2xl font-extrabold text-blue-700">{{ number_format($kpi['selesai']) }}</span>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
            </div>
        </div>

        <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-xs flex items-center justify-between">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-teal-600 block mb-1">Nilai Kontrak Aktif</span>
                <span class="text-lg font-extrabold text-teal-700">Rp {{ number_format($kpi['total_nilai'], 0, ',', '.') }}</span>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-teal-50 text-teal-600 flex items-center justify-center">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            </div>
        </div>
    </div>

    <!-- 2. Filter Bar -->
    <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-xs">
        <form method="GET" action="{{ route('pks.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-end">
            <div>
                <label for="status" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Status PKS</label>
                <select id="status" name="status" class="w-full text-xs rounded-xl border-slate-200 focus:border-teal-500 focus:ring-teal-500 py-2.5">
                    <option value="">Semua Status</option>
                    <option value="aktif" {{ request('status') === 'aktif' ? 'selected' : '' }}>Aktif Berjalan</option>
                    <option value="draft" {{ request('status') === 'draft' ? 'selected' : '' }}>Draft</option>
                    <option value="selesai" {{ request('status') === 'selesai' ? 'selected' : '' }}>Selesai</option>
                    <option value="batal" {{ request('status') === 'batal' ? 'selected' : '' }}>Dibatalkan</option>
                </select>
            </div>

            <div>
                <label for="department_id" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Unit Pelaksana</label>
                <select id="department_id" name="department_id" class="w-full text-xs rounded-xl border-slate-200 focus:border-teal-500 focus:ring-teal-500 py-2.5">
                    <option value="">Semua Bagian / Unit</option>
                    @foreach ($departments as $dept)
                        <option value="{{ $dept->id }}" {{ request('department_id') == $dept->id ? 'selected' : '' }}>{{ $dept->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="search" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Pencarian</label>
                <input type="text" id="search" name="search" value="{{ request('search') }}"
                    class="w-full text-xs rounded-xl border-slate-200 focus:border-teal-500 focus:ring-teal-500 py-2.5"
                    placeholder="Nomor PKS, Judul, Mitra, PIC...">
            </div>

            <div class="flex items-center gap-2">
                <button type="submit" class="flex-1 py-2.5 px-4 rounded-xl bg-teal-700 hover:bg-teal-800 text-white font-bold text-xs transition shadow-xs flex items-center justify-center gap-1.5">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                    <span>Filter Data</span>
                </button>
                @if(request()->anyFilled(['status', 'department_id', 'search']))
                    <a href="{{ route('pks.index') }}" class="py-2.5 px-3 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 font-bold text-xs transition" title="Reset Filter">
                        ✕
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- 3. Tabel Data PKS -->
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="p-5 border-b border-slate-100 flex items-center justify-between">
            <h4 class="font-extrabold text-sm text-slate-900">Rekapitulasi Perjanjian Kerja Sama (PKS)</h4>
            <span class="text-xs text-slate-500 font-medium">Menampilkan {{ $pksList->count() }} dari {{ $pksList->total() }} data PKS</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-500 uppercase tracking-wider font-bold border-b border-slate-100">
                    <tr>
                        <th class="py-3.5 px-4 text-center w-12">No</th>
                        <th class="py-3.5 px-4 min-w-[220px]">Nomor & Judul PKS</th>
                        <th class="py-3.5 px-4 min-w-[200px]">MoU Induk & Mitra</th>
                        <th class="py-3.5 px-4 min-w-[150px]">Unit Pelaksana & PIC</th>
                        <th class="py-3.5 px-4 min-w-[140px]">Masa Berlaku</th>
                        <th class="py-3.5 px-4 text-right min-w-[130px]">Nilai Kontrak</th>
                        <th class="py-3.5 px-4 text-center min-w-[100px]">Status</th>
                        <th class="py-3.5 px-4 text-center w-36">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($pksList as $index => $item)
                        <tr class="hover:bg-slate-50/60 transition-colors">
                            <td class="py-3.5 px-4 text-center font-bold text-slate-400">
                                {{ $pksList->firstItem() + $index }}
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="font-mono text-[11px] font-bold text-teal-800 bg-teal-50 border border-teal-200/60 px-2 py-0.5 rounded-md inline-block mb-1">
                                    {{ $item->pks_number }}
                                </span>
                                <p class="font-bold text-slate-900 leading-snug">{{ $item->title }}</p>
                                @if($item->scope_of_work)
                                    <p class="text-[11px] text-slate-500 mt-0.5 line-clamp-1">{{ $item->scope_of_work }}</p>
                                @endif
                            </td>
                            <td class="py-3.5 px-4">
                                @if($item->agreement)
                                    <div class="flex items-center gap-1.5 flex-wrap mb-1">
                                        <span class="font-mono text-[10px] font-bold text-teal-700 bg-teal-50 px-1.5 py-0.5 rounded border border-teal-100">
                                            RSUD: {{ $item->agreement->official_no ?: $item->agreement->reference_no }}
                                        </span>
                                        @if($item->agreement->partner_official_no)
                                            <span class="font-mono text-[10px] font-bold text-indigo-700 bg-indigo-50 px-1.5 py-0.5 rounded border border-indigo-100">
                                                Mitra: {{ $item->agreement->partner_official_no }}
                                            </span>
                                        @endif
                                    </div>
                                    <a href="{{ route('agreements.show', $item->agreement) }}" class="font-bold text-slate-800 hover:text-teal-700 line-clamp-1 block" title="Buka Detail MoU Induk">
                                        {{ $item->agreement->title }}
                                    </a>
                                    <span class="text-[11px] text-slate-500 font-medium block mt-0.5">
                                        Mitra: <strong>{{ $item->agreement->partner ? $item->agreement->partner->name : '-' }}</strong>
                                    </span>
                                @else
                                    <span class="text-slate-400 italic">-</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="font-semibold text-slate-800 block">{{ $item->department ? $item->department->name : '-' }}</span>
                                <span class="text-[11px] text-slate-500 block mt-0.5">
                                    PIC: {{ $item->pic_name ?: '-' }} {{ $item->pic_phone ? '(' . $item->pic_phone . ')' : '' }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-slate-700">
                                <span class="block font-medium">{{ $item->start_date->format('d/m/Y') }}</span>
                                <span class="text-[11px] text-slate-400">s/d {{ $item->end_date->format('d/m/Y') }}</span>
                            </td>
                            <td class="py-3.5 px-4 text-right font-bold text-slate-900 font-mono">
                                {{ $item->formattedContractValue() }}
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold border {{ $item->status_badge_class }}">
                                    {{ $item->status_label }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                <div class="flex items-center justify-center gap-1.5">
                                    @if ($item->hasFile())
                                        <a href="{{ route('pks.download', $item) }}" class="p-1.5 rounded-xl bg-teal-50 text-teal-700 hover:bg-teal-100 transition border border-teal-200" title="Unduh Berkas PKS">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                                        </a>
                                    @endif

                                    @if($item->agreement)
                                        <a href="{{ route('agreements.show', $item->agreement) }}" class="p-1.5 rounded-xl bg-slate-100 text-slate-700 hover:bg-slate-200 transition" title="Lihat MoU Induk">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                                        </a>
                                    @endif

                                    <form method="POST" action="{{ route('pks.destroy', $item) }}" onsubmit="return confirm('Apakah Anda yakin ingin menghapus data PKS \'{{ addslashes($item->pks_number) }}\'?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="p-1.5 rounded-xl text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition" title="Hapus PKS">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-12 text-center text-slate-400 italic">
                                Belum ada Perjanjian Kerja Sama (PKS) teknis yang terdaftar. Tambahkan PKS baru melalui halaman detail MoU terkait.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($pksList->hasPages())
            <div class="p-4 border-t border-slate-100">
                {{ $pksList->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
