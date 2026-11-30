@extends('layouts.app')

@section('title', 'Mitra Kerja Sama')
@section('page-title', 'Mitra Kerja Sama')
@section('page-subtitle', 'Kelola direktori instansi mitra pendidikan, faskes rujukan, vendor, dan pemerintah')

@section('content')
<div class="space-y-6">
    <!-- Top Action & Search Bar -->
    <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs flex flex-col md:flex-row items-center justify-between gap-4">
        <form method="GET" action="{{ route('partners.index') }}" class="w-full md:w-auto flex-1 flex flex-col sm:flex-row items-center gap-3">
            <div class="relative w-full sm:w-80">
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                </div>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama mitra, kota, atau PIC..." 
                       class="w-full pl-10 pr-4 py-2 rounded-xl border border-slate-200 text-xs text-slate-800 focus:outline-hidden focus:border-teal-600 focus:ring-3 focus:ring-teal-500/20">
            </div>

            <select name="category" onchange="this.form.submit()" class="w-full sm:w-48 px-3 py-2 rounded-xl border border-slate-200 text-xs text-slate-700 focus:outline-hidden focus:border-teal-600">
                <option value="">Semua Kategori</option>
                <option value="pendidikan" {{ request('category') === 'pendidikan' ? 'selected' : '' }}>Pendidikan</option>
                <option value="faskes" {{ request('category') === 'faskes' ? 'selected' : '' }}>Faskes / Rujukan</option>
                <option value="vendor" {{ request('category') === 'vendor' ? 'selected' : '' }}>Vendor / Alkes</option>
                <option value="pemerintah" {{ request('category') === 'pemerintah' ? 'selected' : '' }}>Pemerintah</option>
                <option value="lainnya" {{ request('category') === 'lainnya' ? 'selected' : '' }}>Lainnya</option>
            </select>

            @if(request('search') || request('category'))
                <a href="{{ route('partners.index') }}" class="text-xs font-semibold text-rose-600 hover:text-rose-800">Reset</a>
            @endif
        </form>

        <a href="{{ route('partners.create') }}" class="w-full sm:w-auto px-4 py-2.5 rounded-xl bg-teal-700 hover:bg-teal-800 text-white font-bold text-xs shadow-sm flex items-center justify-center gap-2 transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
            <span>Daftarkan Mitra Baru</span>
        </a>
    </div>

    <!-- Partners Grid / Table -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-slate-700">
                <thead class="bg-slate-50/80 border-b border-slate-200/80 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-6 py-4">Nama Instansi Mitra</th>
                        <th class="px-6 py-4">Kategori</th>
                        <th class="px-6 py-4">Kota / Lokasi</th>
                        <th class="px-6 py-4">Narahubung (PIC)</th>
                        <th class="px-6 py-4 text-center">Riwayat MoU</th>
                        <th class="px-6 py-4 text-center">Status</th>
                        <th class="px-6 py-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($partners as $partner)
                    <tr class="hover:bg-slate-50/50 transition-colors">
                        <td class="px-6 py-4">
                            <a href="{{ route('partners.show', $partner) }}" class="font-bold text-slate-900 hover:text-teal-700 block transition-colors">
                                {{ $partner->name }}
                            </a>
                            @if($partner->notes)
                                <p class="text-xs text-slate-400 mt-0.5 line-clamp-1">{{ $partner->notes }}</p>
                            @endif
                        </td>
                        <td class="px-6 py-4">
                            @php
                                $badgeColor = match($partner->category) {
                                    'pendidikan' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
                                    'faskes' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                    'vendor' => 'bg-amber-50 text-amber-700 border-amber-200',
                                    'pemerintah' => 'bg-sky-50 text-sky-700 border-sky-200',
                                    default => 'bg-slate-50 text-slate-700 border-slate-200',
                                };
                            @endphp
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wider border {{ $badgeColor }}">
                                {{ $partner->category }}
                            </span>
                        </td>
                        <td class="px-6 py-4 text-xs text-slate-600">
                            {{ $partner->city ?: '-' }}
                        </td>
                        <td class="px-6 py-4 text-xs">
                            <p class="font-semibold text-slate-800">{{ $partner->pic_name ?: '-' }}</p>
                            <div class="flex items-center gap-2 text-[11px] text-slate-400 mt-0.5">
                                @if($partner->pic_phone) <span>{{ $partner->pic_phone }}</span> @endif
                                @if($partner->pic_email) <span>• {{ $partner->pic_email }}</span> @endif
                            </div>
                        </td>
                        <td class="px-6 py-4 text-center">
                            <span class="px-2.5 py-1 rounded-full text-xs font-bold {{ $partner->agreements_count > 0 ? 'bg-teal-50 text-teal-700 border border-teal-200' : 'bg-slate-100 text-slate-500' }}">
                                {{ $partner->agreements_count }} Total ({{ $partner->active_agreements_count }} Aktif)
                            </span>
                        </td>
                        <td class="px-6 py-4 text-center">
                            @if($partner->status === 'aktif')
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-800">Aktif</span>
                            @else
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-slate-100 text-slate-600">Nonaktif</span>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-right">
                            <div class="flex items-center justify-end gap-2">
                                <a href="{{ route('partners.show', $partner) }}" class="p-1.5 rounded-lg text-slate-500 hover:text-teal-700 hover:bg-teal-50 transition-colors" title="Lihat Profil & Riwayat">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                                </a>

                                <a href="{{ route('partners.edit', $partner) }}" class="p-1.5 rounded-lg text-slate-500 hover:text-teal-700 hover:bg-teal-50 transition-colors" title="Ubah Data">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                                </a>

                                @if($partner->agreements_count === 0 && (auth()->user()->isAdmin() || auth()->user()->isHumas()))
                                <form method="POST" action="{{ route('partners.destroy', $partner) }}" data-confirm-name="{{ $partner->name }}" onsubmit="return confirm('Hapus mitra ' + this.dataset.confirmName + '?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition-colors" title="Hapus Mitra">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                    </button>
                                </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="px-6 py-8 text-center text-xs text-slate-400">Tidak ada mitra ditemukan dengan kriteria pencarian tersebut.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($partners->hasPages())
            <div class="px-6 py-4 border-t border-slate-100">
                {{ $partners->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
