@extends('layouts.app')

@section('title', 'Laporan & Rekapitulasi Kerja Sama (MoU) - SI TALA')
@section('page-title', 'Laporan & Rekapitulasi Kerja Sama (MoU)')
@section('page-subtitle', 'Pusat rekapitulasi data naskah kerja sama RSUD Sidawangi. Unduh berkas format Excel (.xlsx) dan dokumen cetak PDF resmi')

@section('content')
<div class="space-y-6 pb-12">
    <!-- 1. Top Header Actions & Export Buttons -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white rounded-3xl p-5 sm:p-6 border border-slate-200/80 shadow-xs">
        <div>
            <div class="flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-teal-600"></span>
                <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Pusat Cetak & Unduh</span>
            </div>
            <h3 class="text-lg font-extrabold text-slate-900 mt-1">
                Rekapitulasi: 
                <span class="text-teal-700">
                    {{ $selectedDepartment ? $selectedDepartment->name : 'Seluruh Unit / RSUD Sidawangi' }}
                </span>
            </h3>
            <p class="text-xs text-slate-500 mt-0.5">
                Ditemukan <strong>{{ $stats['total'] }}</strong> dokumen sesuai kriteria penyaringan aktif.
            </p>
        </div>

        <!-- Export Buttons -->
        <div class="flex items-center gap-3 shrink-0">
            <!-- Unduh Excel -->
            <a href="{{ route('reports.excel', $queryParams) }}" 
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-2xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-md shadow-emerald-900/10 transition-all hover:scale-[1.02] cursor-pointer">
                <svg class="w-4 h-4 text-emerald-100" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                </svg>
                <span>Unduh Excel (.xlsx)</span>
            </a>

            <!-- Unduh PDF -->
            <a href="{{ route('reports.pdf', $queryParams) }}" 
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-2xl bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs shadow-md shadow-rose-900/10 transition-all hover:scale-[1.02] cursor-pointer">
                <svg class="w-4 h-4 text-rose-100" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path>
                </svg>
                <span>Unduh PDF Resmi</span>
            </a>
        </div>
    </div>

    <!-- 2. Ringkasan Metrik (5 KPI Cards) -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3.5">
        <!-- Total Terdata -->
        <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-xs">
            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Total MoU</span>
            <div class="mt-2 text-2xl font-extrabold text-slate-900">{{ $stats['total'] }}</div>
            <div class="mt-1 text-[10px] text-slate-400">Seluruh dokumen</div>
        </div>

        <!-- Aktif -->
        <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-xs">
            <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-600">Aktif & Efektif</span>
            <div class="mt-2 text-2xl font-extrabold text-emerald-700">{{ $stats['aktif'] }}</div>
            <div class="mt-1 text-[10px] text-emerald-600/80">Kekuatan hukum aktif</div>
        </div>

        <!-- Proses -->
        <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-xs">
            <span class="text-[11px] font-bold uppercase tracking-wider text-amber-600">Dalam Proses</span>
            <div class="mt-2 text-2xl font-extrabold text-amber-700">{{ $stats['proses'] }}</div>
            <div class="mt-1 text-[10px] text-amber-600/80">6 Tahap verifikasi</div>
        </div>

        <!-- Kedaluwarsa -->
        <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-xs">
            <span class="text-[11px] font-bold uppercase tracking-wider text-orange-600">Kedaluwarsa</span>
            <div class="mt-2 text-2xl font-extrabold text-orange-700">{{ $stats['kedaluwarsa'] }}</div>
            <div class="mt-1 text-[10px] text-orange-600/80">Perlu perpanjangan</div>
        </div>

        <!-- Dibatalkan -->
        <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-xs col-span-2 sm:col-span-1">
            <span class="text-[11px] font-bold uppercase tracking-wider text-rose-600">Dibatalkan</span>
            <div class="mt-2 text-2xl font-extrabold text-rose-700">{{ $stats['batal'] }}</div>
            <div class="mt-1 text-[10px] text-rose-600/80">Tidak dilanjutkan</div>
        </div>
    </div>

    <!-- STARKES Compliance Indicator (Fase 2) -->
    <div class="bg-gradient-to-r from-slate-900 to-teal-950 rounded-2xl p-4 text-white shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-teal-500/20 text-teal-300 border border-teal-500/30 flex items-center justify-center font-bold text-xs shrink-0">
                TKRS
            </div>
            <div>
                <h4 class="text-xs font-bold uppercase tracking-wider text-teal-300">Kesiapan Akreditasi STARKES (TKRS 6 & 7)</h4>
                <p class="text-xs text-slate-300 mt-0.5">Tata kelola kontrak klinis & manajemen serta audit pelaksanaan evaluasi berkala</p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-3 text-xs">
            <div class="bg-white/10 px-3 py-1.5 rounded-xl border border-white/10">
                <span class="text-slate-400 block text-[10px] uppercase font-bold">Kontrak Klinis</span>
                <strong class="text-white text-sm">{{ $stats['starkes_klinis'] ?? 0 }}</strong>
            </div>
            <div class="bg-white/10 px-3 py-1.5 rounded-xl border border-white/10">
                <span class="text-slate-400 block text-[10px] uppercase font-bold">Kontrak Manajemen</span>
                <strong class="text-white text-sm">{{ $stats['starkes_manajemen'] ?? 0 }}</strong>
            </div>
            <div class="bg-emerald-500/20 px-3 py-1.5 rounded-xl border border-emerald-500/30">
                <span class="text-emerald-300 block text-[10px] uppercase font-bold">Telah Dievaluasi Mutu</span>
                <strong class="text-emerald-200 text-sm">{{ $stats['evaluated_count'] ?? 0 }}</strong>
            </div>
            <div class="bg-amber-500/20 px-3 py-1.5 rounded-xl border border-amber-500/30">
                <span class="text-amber-300 block text-[10px] uppercase font-bold">Belum Evaluasi</span>
                <strong class="text-amber-200 text-sm">{{ $stats['not_evaluated_count'] ?? 0 }}</strong>
            </div>
        </div>
    </div>

    <!-- 3. Form Filter Interaktif -->
    <div class="bg-white rounded-3xl p-5 sm:p-6 border border-slate-200/80 shadow-xs">
        <form method="GET" action="{{ route('reports.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <!-- Filter Bagian / Unit Pengusung -->
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Unit Pengusung (Bagian)</label>
                <select name="department_id" class="w-full text-xs rounded-xl border border-slate-200 px-3 py-2 text-slate-700 focus:outline-hidden focus:ring-2 focus:ring-teal-500">
                    <option value="">Semua Bagian (Seluruh RSUD)</option>
                    @foreach($departments as $dept)
                        <option value="{{ $dept->id }}" {{ request('department_id') == $dept->id ? 'selected' : '' }}>
                            {{ $dept->name }} ({{ $dept->code }})
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Filter Status -->
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Status Kerja Sama</label>
                <select name="status" class="w-full text-xs rounded-xl border border-slate-200 px-3 py-2 text-slate-700 focus:outline-hidden focus:ring-2 focus:ring-teal-500">
                    <option value="all" {{ request('status') === 'all' ? 'selected' : '' }}>Semua Status</option>
                    <option value="aktif" {{ request('status') === 'aktif' ? 'selected' : '' }}>Aktif (Berlaku)</option>
                    <option value="proses" {{ request('status') === 'proses' ? 'selected' : '' }}>Dalam Proses (Tahap 1-5)</option>
                    <option value="kedaluwarsa" {{ request('status') === 'kedaluwarsa' ? 'selected' : '' }}>Kedaluwarsa (Habis Masa Berlaku)</option>
                    <option value="batal" {{ request('status') === 'batal' ? 'selected' : '' }}>Dibatalkan</option>
                </select>
            </div>

            <!-- Filter Kategori -->
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Kategori Kerja Sama</label>
                <select name="category" class="w-full text-xs rounded-xl border border-slate-200 px-3 py-2 text-slate-700 focus:outline-hidden focus:ring-2 focus:ring-teal-500">
                    <option value="all" {{ request('category') === 'all' ? 'selected' : '' }}>Semua Kategori</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat }}" {{ request('category') === $cat ? 'selected' : '' }}>
                            {{ $cat }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Filter Mitra -->
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Mitra Kerja Sama</label>
                <select name="partner_id" class="w-full text-xs rounded-xl border border-slate-200 px-3 py-2 text-slate-700 focus:outline-hidden focus:ring-2 focus:ring-teal-500">
                    <option value="">Semua Mitra</option>
                    @foreach($partners as $partner)
                        <option value="{{ $partner->id }}" {{ request('partner_id') == $partner->id ? 'selected' : '' }}>
                            {{ $partner->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Filter Tanggal Mulai -->
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Mulai Berlaku Dari</label>
                <input type="date" name="start_date" value="{{ request('start_date') }}" 
                       class="w-full text-xs rounded-xl border border-slate-200 px-3 py-2 text-slate-700 focus:outline-hidden focus:ring-2 focus:ring-teal-500">
            </div>

            <!-- Filter Tanggal Akhir -->
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Mulai Berlaku Sampai</label>
                <input type="date" name="end_date" value="{{ request('end_date') }}" 
                       class="w-full text-xs rounded-xl border border-slate-200 px-3 py-2 text-slate-700 focus:outline-hidden focus:ring-2 focus:ring-teal-500">
            </div>

            <!-- Filter Klasifikasi STARKES -->
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Klasifikasi STARKES</label>
                <select name="starkes_type" class="w-full text-xs rounded-xl border border-slate-200 px-3 py-2 text-slate-700 focus:outline-hidden focus:ring-2 focus:ring-teal-500">
                    <option value="all" {{ request('starkes_type') === 'all' ? 'selected' : '' }}>Semua Klasifikasi</option>
                    <option value="klinis" {{ request('starkes_type') === 'klinis' ? 'selected' : '' }}>Kontrak Klinis (TKRS 6)</option>
                    <option value="manajemen" {{ request('starkes_type') === 'manajemen' ? 'selected' : '' }}>Kontrak Manajemen (TKRS 7)</option>
                </select>
            </div>

            <!-- Pencarian Teks -->
            <div class="sm:col-span-1">
                <label class="block text-xs font-bold text-slate-700 mb-1">Pencarian Kata Kunci</label>
                <div class="flex gap-2">
                    <input type="text" name="search" value="{{ request('search') }}" 
                           placeholder="Cari nomor atau judul..."
                           class="flex-1 text-xs rounded-xl border border-slate-200 px-3 py-2 text-slate-700 focus:outline-hidden focus:ring-2 focus:ring-teal-500">
                    <button type="submit" class="px-4 py-2 rounded-xl bg-teal-700 hover:bg-teal-800 text-white font-bold text-xs transition-colors shadow-xs flex items-center gap-1.5 cursor-pointer">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                        <span>Filter</span>
                    </button>
                    @if(request()->anyFilled(['department_id', 'status', 'category', 'partner_id', 'start_date', 'end_date', 'starkes_type', 'search']))
                        <a href="{{ route('reports.index') }}" class="px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition-colors flex items-center" title="Reset Filter">
                            ✕
                        </a>
                    @endif
                </div>
            </div>
        </form>
    </div>

    <!-- 4. Sebaran per Unit Pengusung (Jika melihat seluruh RSUD) -->
    @if(!$selectedDepartment && $byDepartment->count() > 0)
        <div class="bg-white rounded-3xl p-5 sm:p-6 border border-slate-200/80 shadow-xs space-y-3">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h4 class="text-sm font-extrabold text-slate-900">Rekapitulasi per Unit Pengusung</h4>
                <span class="text-xs font-semibold text-slate-500">{{ $byDepartment->count() }} Bagian Terdata</span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                @foreach($byDepartment as $deptName => $deptStats)
                    <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/60 flex items-center justify-between">
                        <div>
                            <p class="text-xs font-bold text-slate-800">{{ $deptName }}</p>
                            <div class="flex items-center gap-2 mt-1 text-[11px] text-slate-500">
                                <span>Aktif: <strong class="text-emerald-600">{{ $deptStats['aktif'] }}</strong></span>
                                <span>·</span>
                                <span>Proses: <strong class="text-amber-600">{{ $deptStats['proses'] }}</strong></span>
                                <span>·</span>
                                <span>Kedaluwarsa: <strong class="text-orange-600">{{ $deptStats['kedaluwarsa'] }}</strong></span>
                            </div>
                        </div>
                        <span class="px-2.5 py-1 rounded-xl text-xs font-extrabold bg-white border border-slate-200 text-slate-800 shadow-2xs">
                            {{ $deptStats['total'] }} MoU
                        </span>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <!-- 5. Tabel Pratinjau Data Laporan -->
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="p-5 border-b border-slate-100 flex items-center justify-between">
            <h4 class="text-sm font-extrabold text-slate-900">Pratinjau Data Rekapitulasi ({{ $agreements->count() }} Data)</h4>
            <div class="text-xs text-slate-400">Siap diekspor ke Excel dan PDF</div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead class="bg-slate-50/75 border-b border-slate-200 text-slate-500 font-bold uppercase tracking-wider">
                    <tr>
                        <th class="py-3 px-4 text-center w-12">No</th>
                        <th class="py-3 px-4">No. Registrasi & Resmi</th>
                        <th class="py-3 px-4">Judul Kerja Sama</th>
                        <th class="py-3 px-4">Mitra & PIC Mitra</th>
                        <th class="py-3 px-4">Unit Pengusung</th>
                        <th class="py-3 px-4">Periode Berlaku</th>
                        <th class="py-3 px-4 text-center">Status</th>
                        <th class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($agreements as $index => $agr)
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="py-3 px-4 text-center font-bold text-slate-400">{{ $index + 1 }}</td>
                            
                            <!-- No Registrasi -->
                            <td class="py-3 px-4 font-mono whitespace-nowrap">
                                <div class="font-bold text-teal-800">{{ $agr->reference_no }}</div>
                                <div class="text-[10px] text-slate-500 mt-0.5 space-y-0.5">
                                    @if($agr->official_no)
                                        <div><span class="text-slate-400 font-sans">RS:</span> {{ $agr->official_no }}</div>
                                    @else
                                        <span class="text-slate-400 italic font-sans">Belum TTD</span>
                                    @endif
                                    @if($agr->partner_official_no)
                                        <div class="text-indigo-600"><span class="text-slate-400 font-sans">Mitra:</span> {{ $agr->partner_official_no }}</div>
                                    @endif
                                </div>
                            </td>

                            <!-- Judul -->
                            <td class="py-3 px-4 max-w-xs">
                                <a href="{{ route('agreements.show', $agr) }}" class="font-bold text-slate-900 hover:text-teal-700 transition-colors block leading-snug">
                                    {{ $agr->title }}
                                </a>
                                <div class="flex flex-wrap items-center gap-1.5 mt-1">
                                    <span class="text-[10px] text-slate-400 mr-1">{{ $agr->category }}</span>
                                    <span class="px-1.5 py-0.5 rounded text-[9px] font-bold uppercase tracking-wider {{ $agr->starkes_contract_type === 'klinis' ? 'bg-indigo-50 text-indigo-700 border border-indigo-200' : 'bg-slate-100 text-slate-700 border border-slate-200' }}">
                                        {{ $agr->starkes_contract_type === 'klinis' ? 'STARKES Klinis' : 'STARKES Manajemen' }}
                                    </span>
                                    @if($agr->evaluations->isNotEmpty())
                                        <span class="px-1.5 py-0.5 rounded text-[9px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200" title="Kepatuhan evaluasi berkala terpenuhi">
                                            ✓ Ter-evaluasi ({{ $agr->evaluations->count() }}x)
                                        </span>
                                    @else
                                        <span class="px-1.5 py-0.5 rounded text-[9px] font-bold bg-amber-50 text-amber-700 border border-amber-200" title="Wajib evaluasi tahunan untuk STARKES">
                                            Belum Evaluasi
                                        </span>
                                    @endif
                                    @if($agr->pks->isNotEmpty())
                                        <span class="px-1.5 py-0.5 rounded text-[9px] font-bold bg-teal-50 text-teal-700 border border-teal-200">
                                            {{ $agr->pks->count() }} PKS
                                        </span>
                                    @endif
                                </div>
                            </td>

                            <!-- Mitra & PIC Mitra -->
                            <td class="py-3 px-4 min-w-[200px]">
                                <div class="font-bold text-slate-800">{{ $agr->partner?->name ?? '-' }}</div>
                                @if($agr->partner?->pic_name)
                                    <div class="mt-1 text-[11px] text-slate-600 bg-slate-50 border border-slate-200/80 rounded-xl p-1.5 space-y-0.5">
                                        <div class="font-bold text-teal-800 flex items-center gap-1">
                                            <svg class="w-3 h-3 text-teal-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                                            <span>PIC: {{ $agr->partner->pic_name }}</span>
                                        </div>
                                        @if($agr->partner->pic_phone || $agr->partner->pic_email)
                                            <div class="text-[10px] text-slate-500 font-mono flex flex-wrap items-center gap-1.5">
                                                @if($agr->partner->pic_phone)
                                                    <span class="inline-flex items-center gap-0.5">
                                                        <svg class="w-2.5 h-2.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"></path></svg>
                                                        {{ $agr->partner->pic_phone }}
                                                    </span>
                                                @endif
                                                @if($agr->partner->pic_email)
                                                    <span class="inline-flex items-center gap-0.5 text-slate-400 truncate max-w-[130px]" title="{{ $agr->partner->pic_email }}">
                                                        ✉ {{ $agr->partner->pic_email }}
                                                    </span>
                                                @endif
                                            </div>
                                        @endif
                                    </div>
                                @else
                                    <div class="text-[10px] text-slate-400 italic mt-0.5">PIC belum terdaftar</div>
                                @endif
                            </td>

                            <!-- Unit -->
                            <td class="py-3 px-4 whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-slate-100 text-slate-700 font-mono">
                                    {{ $agr->department?->code ?? $agr->department?->name ?? '-' }}
                                </span>
                            </td>

                            <!-- Periode -->
                            <td class="py-3 px-4 whitespace-nowrap text-[11px] text-slate-600">
                                @if($agr->start_date && $agr->end_date)
                                    <div>{{ $agr->start_date->format('d/m/Y') }} s/d</div>
                                    <div class="font-bold text-slate-800">{{ $agr->end_date->format('d/m/Y') }}</div>
                                @else
                                    <span class="text-slate-400 italic">Belum ditentukan</span>
                                @endif
                            </td>

                            <!-- Status Badge -->
                            <td class="py-3 px-4 text-center whitespace-nowrap">
                                @if($agr->status === 'aktif')
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">
                                        Aktif
                                    </span>
                                @elseif($agr->status === 'proses')
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">
                                        Proses: {{ $agr->stage_name }}
                                    </span>
                                @elseif($agr->status === 'kedaluwarsa')
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-orange-100 text-orange-800">
                                        Kedaluwarsa
                                    </span>
                                @elseif($agr->status === 'batal')
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-rose-100 text-rose-800">
                                        Dibatalkan
                                    </span>
                                @endif
                            </td>

                            <!-- Link Akses -->
                            <td class="py-3 px-4 text-right whitespace-nowrap">
                                <a href="{{ route('agreements.show', $agr) }}" class="text-xs font-bold text-teal-700 hover:text-teal-900 underline">
                                    Lihat Detail →
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-16 text-center text-xs text-slate-400">
                                Tidak ada dokumen kerja sama yang memenuhi kriteria penyaringan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
