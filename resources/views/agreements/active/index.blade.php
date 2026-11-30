@extends('layouts.app')

@section('title', 'Manajemen & Pemantauan MoU Aktif - SI TALA')
@section('page-title', 'Manajemen & Pemantauan MoU Aktif')
@section('page-subtitle', 'Monitoring masa berlaku kerja sama RSD Sidawangi, pelacakan masa sanggah auto-renewal, dan perpanjangan berkas')

@section('content')
<div class="space-y-6">
    <!-- Top Action Bar & Summary Metrics -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h3 class="text-lg font-extrabold text-slate-900">Direktori Kerja Sama Berjalan</h3>
            <p class="text-xs text-slate-500">Seluruh dokumen perjanjian yang telah ditandatangani dan berstatus hukum aktif</p>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <a href="{{ route('agreements.import.form') }}" 
               class="px-4 py-2.5 rounded-2xl bg-white hover:bg-slate-50 border border-slate-200/90 text-slate-700 font-bold text-xs shadow-xs flex items-center gap-2 transition-all">
                <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path></svg>
                <span>Impor Spreadsheet (Excel/CSV)</span>
            </a>

            @can('create', App\Models\Agreement::class)
                <a href="{{ route('agreements.create') }}" 
                   class="px-4 py-2.5 rounded-2xl bg-teal-700 hover:bg-teal-800 text-white font-bold text-xs shadow-xs flex items-center gap-2 transition-all">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                    <span>Inisiasi MoU Baru</span>
                </a>
            @endcan
        </div>
    </div>

    <!-- 5 Key Stat Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-5 gap-4">
        <!-- Total Aktif -->
        <a href="{{ route('agreements.active', ['tab' => 'all']) }}" 
           class="p-5 rounded-3xl bg-white border border-slate-200/80 shadow-xs hover:border-emerald-300 transition-all block group">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">MoU Aktif</span>
                <div class="w-9 h-9 rounded-2xl bg-emerald-50 text-emerald-700 flex items-center justify-center font-bold">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                </div>
            </div>
            <div class="mt-3">
                <span class="text-2xl sm:text-3xl font-black text-slate-900">{{ $totalActive }}</span>
                <span class="text-xs text-slate-400 font-semibold ml-1">dokumen</span>
            </div>
            <p class="text-[11px] text-slate-400 mt-1">Perjanjian berlaku saat ini</p>
        </a>

        <!-- Segera Berakhir <= 90 hari -->
        <a href="{{ route('agreements.active', ['tab' => 'expiring']) }}" 
           class="p-5 rounded-3xl bg-white border border-slate-200/80 shadow-xs hover:border-amber-300 transition-all block group">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Segera Berakhir</span>
                <div class="w-9 h-9 rounded-2xl bg-amber-50 text-amber-700 flex items-center justify-center font-bold">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                </div>
            </div>
            <div class="mt-3">
                <span class="text-2xl sm:text-3xl font-black text-amber-600">{{ $totalExpiring }}</span>
                <span class="text-xs text-slate-400 font-semibold ml-1">dokumen</span>
            </div>
            <p class="text-[11px] text-amber-700 font-medium mt-1">Masa berlaku ≤ 90 hari</p>
        </a>

        <!-- Kedaluwarsa -->
        <a href="{{ route('agreements.active', ['tab' => 'expired']) }}" 
           class="p-5 rounded-3xl bg-white border border-slate-200/80 shadow-xs hover:border-rose-300 transition-all block group">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Kedaluwarsa</span>
                <div class="w-9 h-9 rounded-2xl bg-rose-50 text-rose-700 flex items-center justify-center font-bold">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                </div>
            </div>
            <div class="mt-3">
                <span class="text-2xl sm:text-3xl font-black text-rose-600">{{ $totalExpired }}</span>
                <span class="text-xs text-slate-400 font-semibold ml-1">dokumen</span>
            </div>
            <p class="text-[11px] text-slate-400 mt-1">Melewati tanggal akhir</p>
        </a>

        <!-- Dalam Perpanjangan -->
        <a href="{{ route('agreements.active', ['tab' => 'renewing']) }}" 
           class="p-5 rounded-3xl bg-white border border-slate-200/80 shadow-xs hover:border-amber-300 transition-all block group">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Perpanjangan</span>
                <div class="w-9 h-9 rounded-2xl bg-amber-50 text-amber-700 flex items-center justify-center font-bold">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path></svg>
                </div>
            </div>
            <div class="mt-3">
                <span class="text-2xl sm:text-3xl font-black text-amber-700">{{ $totalRenewing }}</span>
                <span class="text-xs text-slate-400 font-semibold ml-1">dokumen</span>
            </div>
            <p class="text-[11px] text-amber-700 font-medium mt-1">Sedang proses perpanjangan</p>
        </a>

        <!-- Auto-Renewal -->
        <div class="p-5 rounded-3xl bg-white border border-slate-200/80 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Auto-Renewal</span>
                <div class="w-9 h-9 rounded-2xl bg-teal-50 text-teal-700 flex items-center justify-center font-bold">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                </div>
            </div>
            <div class="mt-3">
                <span class="text-2xl sm:text-3xl font-black text-teal-700">{{ $totalAutoRenewal }}</span>
                <span class="text-xs text-slate-400 font-semibold ml-1">dokumen</span>
            </div>
            <p class="text-[11px] text-teal-700 font-medium mt-1">Memonitor masa sanggah</p>
        </div>
    </div>

    <!-- Navigation Tabs & Filter Section -->
    <div class="bg-white rounded-3xl p-5 sm:p-6 border border-slate-200/80 shadow-xs space-y-5">
        <!-- Tabs Nav -->
        <div class="flex flex-wrap items-center gap-2 border-b border-slate-100 pb-4">
            <a href="{{ route('agreements.active', array_merge(request()->query(), ['tab' => 'all'])) }}"
               class="px-4 py-2 rounded-xl text-xs font-bold transition-all flex items-center gap-2 {{ $tab === 'all' ? 'bg-teal-700 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100' }}">
                <span>Semua MoU Aktif</span>
                <span class="px-2 py-0.5 rounded-full text-[10px] {{ $tab === 'all' ? 'bg-teal-800 text-teal-100' : 'bg-slate-200 text-slate-700' }}">
                    {{ $totalActive }}
                </span>
            </a>

            <a href="{{ route('agreements.active', array_merge(request()->query(), ['tab' => 'expiring'])) }}"
               class="px-4 py-2 rounded-xl text-xs font-bold transition-all flex items-center gap-2 {{ $tab === 'expiring' ? 'bg-amber-600 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100' }}">
                <span>Segera Berakhir (≤ 90 Hari)</span>
                <span class="px-2 py-0.5 rounded-full text-[10px] {{ $tab === 'expiring' ? 'bg-amber-700 text-amber-100' : 'bg-amber-100 text-amber-800' }}">
                    {{ $totalExpiring }}
                </span>
            </a>

            <a href="{{ route('agreements.active', array_merge(request()->query(), ['tab' => 'expired'])) }}"
               class="px-4 py-2 rounded-xl text-xs font-bold transition-all flex items-center gap-2 {{ $tab === 'expired' ? 'bg-rose-600 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100' }}">
                <span>Kedaluwarsa</span>
                <span class="px-2 py-0.5 rounded-full text-[10px] {{ $tab === 'expired' ? 'bg-rose-700 text-rose-100' : 'bg-rose-100 text-rose-800' }}">
                    {{ $totalExpired }}
                </span>
            </a>

            <a href="{{ route('agreements.active', array_merge(request()->query(), ['tab' => 'renewing'])) }}"
               class="px-4 py-2 rounded-xl text-xs font-bold transition-all flex items-center gap-2 {{ $tab === 'renewing' ? 'bg-amber-600 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100' }}">
                <span>Dalam Perpanjangan</span>
                <span class="px-2 py-0.5 rounded-full text-[10px] {{ $tab === 'renewing' ? 'bg-amber-700 text-amber-100' : 'bg-amber-100 text-amber-800' }}">
                    {{ $totalRenewing }}
                </span>
            </a>

            <a href="{{ route('agreements.active', array_merge(request()->query(), ['tab' => 'cancelled'])) }}"
               class="px-4 py-2 rounded-xl text-xs font-bold transition-all flex items-center gap-2 {{ $tab === 'cancelled' ? 'bg-slate-700 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100' }}">
                <span>Dibatalkan</span>
            </a>
        </div>

        <!-- Filter Form -->
        <form method="GET" action="{{ route('agreements.active') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <input type="hidden" name="tab" value="{{ $tab }}">

            <!-- Search -->
            <div>
                <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Cari MoU</label>
                <div class="relative">
                    <input type="text" name="search" value="{{ $search }}" placeholder="No. Resmi, Judul, atau Mitra..."
                           class="w-full pl-9 pr-3 py-2 rounded-xl border border-slate-200 text-xs focus:border-teal-600 focus:outline-hidden">
                    <svg class="w-4 h-4 text-slate-400 absolute left-3 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                </div>
            </div>

            <!-- Department Filter -->
            <div>
                <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Unit Pengusung</label>
                <select name="department_id" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:border-teal-600 focus:outline-hidden">
                    <option value="">Semua Unit Kerja</option>
                    @foreach($departments as $dept)
                        <option value="{{ $dept->id }}" {{ $deptId == $dept->id ? 'selected' : '' }}>{{ $dept->name }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Category Filter -->
            <div>
                <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Kategori Kerja Sama</label>
                <select name="category" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:border-teal-600 focus:outline-hidden">
                    <option value="">Semua Kategori</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat }}" {{ $category == $cat ? 'selected' : '' }}>{{ $cat }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Sort & Actions -->
            <div class="flex items-end gap-2">
                <div class="flex-1">
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Urutkan</label>
                    <select name="sort" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:border-teal-600 focus:outline-hidden">
                        <option value="end_date_asc" {{ $sort === 'end_date_asc' ? 'selected' : '' }}>Masa Berlaku Terdekat</option>
                        <option value="end_date_desc" {{ $sort === 'end_date_desc' ? 'selected' : '' }}>Masa Berlaku Terjauh</option>
                        <option value="start_date_desc" {{ $sort === 'start_date_desc' ? 'selected' : '' }}>Tanggal Mulai Terbaru</option>
                        <option value="title_asc" {{ $sort === 'title_asc' ? 'selected' : '' }}>Judul (A-Z)</option>
                    </select>
                </div>
                <button type="submit" class="px-4 py-2 rounded-xl bg-teal-700 hover:bg-teal-800 text-white font-bold text-xs shadow-xs transition-colors shrink-0">
                    Filter
                </button>
                @if($search || $deptId || $category || $sort !== 'end_date_asc')
                    <a href="{{ route('agreements.active', ['tab' => $tab]) }}" class="px-3 py-2 rounded-xl border border-slate-200 text-slate-500 hover:bg-slate-50 text-xs font-bold shrink-0" title="Reset filter">
                        ✕
                    </a>
                @endif
            </div>
        </form>

        <!-- Active Agreements Table -->
        <div class="overflow-x-auto rounded-2xl border border-slate-100">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50/80 text-slate-500 uppercase tracking-wider text-[10px] border-b border-slate-100 font-bold">
                        <th class="py-3 px-4">Nomor Resmi & Judul MoU</th>
                        <th class="py-3 px-4">Instansi Mitra</th>
                        <th class="py-3 px-4">Unit Kerja</th>
                        <th class="py-3 px-4">Masa Berlaku & Progres</th>
                        <th class="py-3 px-4">Status & Sisa Waktu</th>
                        <th class="py-3 px-4">Berkas Final Sah</th>
                        <th class="py-3 px-4">Klausul Auto-Renewal</th>
                        <th class="py-3 px-4 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($agreements as $agr)
                        @php
                            $expiry = $agr->expiryStatus();
                            $progress = $agr->validityProgressPercent();
                            $daysLeft = $agr->remainingDays();
                        @endphp
                        <tr class="hover:bg-slate-50/60 transition-colors">
                            <!-- Nomor & Judul -->
                            <td class="py-3.5 px-4 max-w-xs">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="font-mono font-bold text-teal-700 bg-teal-50 px-2 py-0.5 rounded-md border border-teal-100 text-[11px]" title="No. Resmi RSD Sidawangi">
                                        RSD: {{ $agr->official_no ?: $agr->reference_no }}
                                    </span>
                                    @if($agr->partner_official_no)
                                        <span class="font-mono font-bold text-indigo-700 bg-indigo-50 px-2 py-0.5 rounded-md border border-indigo-100 text-[11px]" title="No. Resmi Mitra">
                                            Mitra: {{ $agr->partner_official_no }}
                                        </span>
                                    @endif
                                    @if($agr->renewal_of_id)
                                        <span class="px-2 py-0.5 rounded-md bg-purple-50 text-purple-700 border border-purple-200 text-[10px] font-bold">
                                            Perpanjangan
                                        </span>
                                    @endif
                                </div>
                                <a href="{{ route('agreements.show', $agr) }}" class="font-bold text-slate-900 hover:text-teal-700 mt-1 block leading-snug line-clamp-2">
                                    {{ $agr->title }}
                                </a>
                                <p class="text-[10px] text-slate-400 mt-0.5 font-mono">Ref: {{ $agr->reference_no }}</p>
                            </td>

                            <!-- Mitra -->
                            <td class="py-3.5 px-4">
                                <p class="font-bold text-slate-800">{{ $agr->partner ? $agr->partner->name : '-' }}</p>
                                <span class="inline-block mt-0.5 px-2 py-0.5 rounded-md text-[10px] font-semibold bg-slate-100 text-slate-600">
                                    {{ $agr->partner ? ucfirst($agr->partner->category) : '-' }}
                                </span>
                            </td>

                            <!-- Unit Pengusung -->
                            <td class="py-3.5 px-4">
                                <p class="font-semibold text-slate-800">{{ $agr->department ? $agr->department->name : '-' }}</p>
                                <span class="text-[10px] text-slate-400 font-mono">Kode: {{ $agr->department ? $agr->department->code : '-' }}</span>
                            </td>

                            <!-- Masa Berlaku & Progress Bar -->
                            <td class="py-3.5 px-4 min-w-[200px]">
                                <div class="text-[11px] font-bold text-slate-700">
                                    {{ $agr->start_date ? $agr->start_date->translatedFormat('d M Y') : '-' }}
                                    <span class="text-slate-400 font-normal">s/d</span>
                                    {{ $agr->end_date ? $agr->end_date->translatedFormat('d M Y') : '-' }}
                                </div>

                                <!-- Progress Bar -->
                                <div class="w-full bg-slate-100 rounded-full h-2 mt-1.5 overflow-hidden">
                                    @php
                                        $barColor = 'bg-emerald-500';
                                        if ($progress >= 85 || ($daysLeft !== null && $daysLeft <= 30)) {
                                            $barColor = 'bg-rose-500';
                                        } elseif ($progress >= 70 || ($daysLeft !== null && $daysLeft <= 90)) {
                                            $barColor = 'bg-amber-500';
                                        }
                                    @endphp
                                    <div class="{{ $barColor }} h-2 rounded-full transition-all duration-500" style="width: {{ $progress }}%"></div>
                                </div>
                                <div class="flex items-center justify-between text-[10px] text-slate-400 mt-1">
                                    <span>{{ $progress }}% berjalan</span>
                                    <span>{{ $agr->planned_duration_months }} bulan</span>
                                </div>
                            </td>

                            <!-- Status & Sisa Waktu -->
                            <td class="py-3.5 px-4">
                                <span class="px-2.5 py-1 rounded-full text-[11px] font-bold border inline-block {{ $expiry['class'] }}">
                                    {{ $expiry['label'] }}
                                </span>
                            </td>

                            <!-- Berkas Final Sah -->
                            <td class="py-3.5 px-4">
                                @if($agr->latest_signed_document)
                                    @php $sDoc = $agr->latest_signed_document; @endphp
                                    <div class="space-y-1">
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-emerald-100 text-emerald-800 border border-emerald-300 flex items-center gap-1 w-max">
                                            <svg class="w-3 h-3 text-emerald-700" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path></svg>
                                            <span>v{{ $sDoc->version }} Sah</span>
                                        </span>
                                        <div class="flex items-center gap-1.5 text-[11px]">
                                            <a href="{{ route('agreements.documents.download', [$agr, $sDoc]) }}" 
                                               class="text-teal-700 hover:text-teal-900 font-bold flex items-center gap-0.5" title="Unduh Berkas Resmi PDF">
                                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                                                <span>Unduh</span>
                                            </a>
                                        </div>
                                    </div>
                                @else
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200 flex items-center gap-1 w-max" title="Scan berkas bertanda tangan belum diunggah">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                        <span>Belum Ada</span>
                                    </span>
                                @endif
                            </td>

                            <!-- Auto-Renewal -->
                            <td class="py-3.5 px-4">
                                @if($agr->is_auto_renewal)
                                    <div>
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-teal-50 text-teal-800 border border-teal-200 flex items-center gap-1 w-max">
                                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path></svg>
                                            <span>Auto-Renewal</span>
                                        </span>
                                        <p class="text-[10px] text-slate-400 mt-1">
                                            Sanggah: <strong>{{ $agr->notice_period_days }} hari</strong>
                                            @if($agr->noticePeriodDate())
                                                ({{ $agr->noticePeriodDate()->translatedFormat('d M Y') }})
                                            @endif
                                        </p>
                                    </div>
                                @else
                                    <span class="text-slate-400 text-xs">Tidak Aktif</span>
                                @endif
                            </td>

                            <!-- Aksi -->
                            <td class="py-3.5 px-4 text-center">
                                <div class="flex items-center justify-center gap-2">
                                    <a href="{{ route('agreements.show', $agr) }}" 
                                       class="px-3 py-1.5 rounded-xl bg-teal-50 hover:bg-teal-100 text-teal-700 font-bold text-xs border border-teal-200/80 transition-colors"
                                       title="Lihat Detail Dokumen & Riwayat">
                                        Detail
                                    </a>

                                    @if($agr->hasActiveRenewal())
                                        @php $activeRen = $agr->activeRenewal(); @endphp
                                        <a href="{{ route('agreements.show', $activeRen) }}" 
                                           class="px-2.5 py-1.5 rounded-xl bg-amber-50 hover:bg-amber-100 text-amber-800 font-bold text-xs border border-amber-200 transition-colors flex items-center gap-1.5"
                                           title="Sedang dalam proses perpanjangan (No. Ref: {{ $activeRen->reference_no }}, Tahap {{ $activeRen->stage }})">
                                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                                            <span>Di Proses</span>
                                        </a>
                                    @elseif($agr->status === 'proses')
                                        <span class="px-2.5 py-1.5 rounded-xl bg-amber-50 text-amber-800 font-bold text-xs border border-amber-200 flex items-center gap-1.5">
                                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                            <span>Di Proses</span>
                                        </span>
                                    @else
                                        @can('create', App\Models\Agreement::class)
                                            <form method="POST" action="{{ route('agreements.renew', $agr) }}"
                                                  onsubmit="return confirm('Ajukan proses perpanjangan kerja sama untuk MoU \'{{ addslashes($agr->title) }}\'? Berkas baru akan dibuat otomatis dan mulai di Tahap 2.')">
                                                @csrf
                                                <button type="submit" 
                                                        class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs border border-slate-200 transition-colors cursor-pointer"
                                                        title="Ajukan perpanjangan kerja sama baru">
                                                    Perpanjang
                                                </button>
                                            </form>
                                        @endcan
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-12 text-center text-slate-400 text-xs">
                                Tidak ada data MoU aktif yang sesuai dengan kriteria filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <div class="pt-3">
            {{ $agreements->links() }}
        </div>
    </div>
</div>
@endsection
