@extends('layouts.app')

@section('title', $partner->name)
@section('page-title', 'Profil & Riwayat Kemitraan')
@section('page-subtitle', 'Detail instansi mitra beserta seluruh rekam jejak kerja sama dengan RSUD Sidawangi')

@section('content')
<div class="space-y-6">
    <!-- Partner Header Card -->
    <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/80 shadow-xs flex flex-col md:flex-row items-start md:items-center justify-between gap-6">
        <div class="flex items-start gap-4">
            <div class="w-16 h-16 rounded-2xl bg-gradient-to-tr from-teal-700 to-teal-500 text-white font-extrabold text-2xl flex items-center justify-center shadow-md shadow-teal-900/20 shrink-0">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path></svg>
            </div>
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-xl sm:text-2xl font-extrabold text-slate-900">{{ $partner->name }}</h2>
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold uppercase tracking-wider bg-teal-100 text-teal-800 border border-teal-200">
                        {{ $partner->category }}
                    </span>
                    @if($partner->status === 'aktif')
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800">Mitra Aktif</span>
                    @else
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-slate-100 text-slate-600">Mitra Nonaktif</span>
                    @endif
                </div>

                <p class="text-xs text-slate-500 mt-1 flex items-center gap-1">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path></svg>
                    <span>{{ $partner->address ? $partner->address . ', ' : '' }}{{ $partner->city ?: 'Jawa Barat' }}</span>
                </p>

                @if($partner->notes)
                    <p class="text-xs text-slate-600 mt-2 bg-slate-50 p-2.5 rounded-xl border border-slate-100 max-w-xl">
                        {{ $partner->notes }}
                    </p>
                @endif
            </div>
        </div>

        <div class="flex items-center gap-3 shrink-0">
            <a href="{{ route('partners.edit', $partner) }}" class="px-4 py-2.5 rounded-xl border border-slate-200 text-slate-700 text-xs font-bold hover:bg-slate-50 transition-colors">
                Ubah Profil
            </a>
            <a href="{{ route('partners.index') }}" class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition-colors">
                Daftar Mitra
            </a>
        </div>
    </div>

    <!-- Contact & Meta Details Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs">
            <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Narahubung (PIC)</span>
            <p class="mt-2 text-sm font-bold text-slate-900">{{ $partner->pic_name ?: 'Belum ditentukan' }}</p>
            <p class="text-xs text-slate-500 mt-0.5">Penanggung Jawab Utama</p>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs">
            <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Telepon / WhatsApp</span>
            <p class="mt-2 text-sm font-bold text-slate-900">{{ $partner->pic_phone ?: '-' }}</p>
            <p class="text-xs text-slate-500 mt-0.5">Kontak Koordinasi Cepat</p>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs">
            <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Email Korespondensi</span>
            <p class="mt-2 text-sm font-bold text-slate-900 truncate">{{ $partner->pic_email ?: '-' }}</p>
            <p class="text-xs text-slate-500 mt-0.5">Surat Menyurat & Dokumen</p>
        </div>
    </div>

    <!-- Agreement History (FR-12) -->
    <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/80 shadow-xs space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <div>
                <h3 class="text-base font-bold text-slate-900">Riwayat Perjanjian Kerja Sama (MoU)</h3>
                <p class="text-xs text-slate-500">Seluruh dokumen usulan, MoU aktif, dan riwayat yang pernah dijalin dengan mitra ini</p>
            </div>
            <span class="px-3 py-1 rounded-full text-xs font-bold bg-teal-50 text-teal-700 border border-teal-200">
                Total {{ $partner->agreements->count() }} MoU
            </span>
        </div>

        @if($partner->agreements->isEmpty())
            <div class="py-12 text-center text-xs text-slate-400">
                Belum ada berkas MoU yang tercatat untuk mitra ini.
            </div>
        @else
            <div class="divide-y divide-slate-100">
                @foreach($partner->agreements as $agreement)
                    <div class="py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="space-y-1">
                            <div class="flex items-center gap-2">
                                <span class="text-xs font-mono font-bold text-teal-700">{{ $agreement->reference_no }}</span>
                                @if($agreement->official_no)
                                    <span class="text-xs text-slate-500">• RSUD: <strong class="text-teal-800 font-mono">{{ $agreement->official_no }}</strong></span>
                                @endif
                                @if($agreement->partner_official_no)
                                    <span class="text-xs text-slate-500">• Mitra: <strong class="text-indigo-800 font-mono">{{ $agreement->partner_official_no }}</strong></span>
                                @endif
                            </div>
                            <h4 class="font-bold text-sm text-slate-900">{{ $agreement->title }}</h4>
                            <div class="flex flex-wrap items-center gap-3 text-xs text-slate-500">
                                <span>Unit: <strong class="text-slate-700">{{ $agreement->department ? $agreement->department->name : '-' }}</strong></span>
                                <span>Tahap: <strong class="text-teal-700">{{ $agreement->stage_name }}</strong></span>
                                @if($agreement->end_date)
                                    <span>Berakhir: <strong>{{ $agreement->end_date->translatedFormat('d M Y') }}</strong></span>
                                @endif
                            </div>
                        </div>

                        <div>
                            @php
                                $statusBadge = match($agreement->status) {
                                    'aktif' => 'bg-emerald-100 text-emerald-800',
                                    'proses' => 'bg-amber-100 text-amber-800',
                                    'kedaluwarsa' => 'bg-rose-100 text-rose-800',
                                    default => 'bg-slate-100 text-slate-700',
                                };
                            @endphp
                            <span class="px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider {{ $statusBadge }}">
                                {{ $agreement->status }}
                            </span>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endsection
