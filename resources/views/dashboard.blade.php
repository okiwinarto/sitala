@extends('layouts.app')

@section('title', 'Dashboard Eksekutif Kemitraan - SI TALA')
@section('page-title', 'Dashboard Eksekutif')
@section('page-subtitle', 'Sistem Informasi Tindak Lanjut Kerja Sama & Pemantauan Masa Berlaku RSUD Sidawangi')

@section('content')
<div class="space-y-8 pb-12">
    <!-- 1. Hero Banner with Executive Hospital Branding -->
    <div class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-teal-900 via-teal-800 to-slate-900 p-6 sm:p-8 text-white shadow-xl shadow-teal-950/20 border border-teal-700/40">
        <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-6">
            <div class="max-w-2xl">
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-teal-500/20 border border-teal-400/30 text-teal-200 text-xs font-semibold mb-3">
                    <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                    <span>RSUD Sidawangi Provinsi Jawa Barat</span>
                    <span class="text-teal-400">·</span>
                    <span class="capitalize">{{ auth()->user()->role }}</span>
                </div>
                <h2 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-white leading-tight">
                    Selamat Datang, {{ auth()->user()->name }}
                </h2>
                <p class="mt-2 text-sm sm:text-base text-teal-100/90 leading-relaxed font-normal">
                    Pusat kendali siklus kerja sama, evaluasi telaah hukum, dan pencegahan otomatis kedaluwarsa MoU rumah sakit.
                </p>
            </div>

            <!-- Quick Action Buttons -->
            <div class="flex flex-wrap items-center gap-3 shrink-0">
                <a href="{{ route('agreements.create') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-2xl bg-teal-500 hover:bg-teal-400 text-slate-950 font-bold text-xs shadow-lg shadow-teal-950/30 transition-all hover:scale-[1.02]">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"></path></svg>
                    <span>Inisiasi MoU Baru</span>
                </a>
                <a href="{{ route('agreements.active') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-2xl bg-white/10 hover:bg-white/20 text-white font-bold text-xs backdrop-blur-md border border-white/20 transition-colors">
                    <svg class="w-4 h-4 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    <span>Pantau MoU Aktif</span>
                </a>
                <a href="{{ route('agreements.import.form') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-2xl bg-white/10 hover:bg-white/20 text-white font-bold text-xs backdrop-blur-md border border-white/20 transition-colors">
                    <svg class="w-4 h-4 text-sky-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path></svg>
                    <span>Impor Excel</span>
                </a>
            </div>
        </div>

        <!-- Decorative Glow Accents -->
        <div class="absolute -right-12 -bottom-12 w-80 h-80 bg-teal-500/15 rounded-full blur-3xl pointer-events-none"></div>
        <div class="absolute -left-12 -top-12 w-64 h-64 bg-emerald-500/10 rounded-full blur-2xl pointer-events-none"></div>
    </div>

    <!-- 2. Primary KPI Metric Cards (4 Columns) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
        <!-- Card 1: Sedang Berproses -->
        <a href="{{ route('agreements.process') }}" class="group bg-white rounded-3xl p-5 border border-slate-200/80 shadow-xs hover:shadow-lg hover:border-amber-200 transition-all block">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Sedang Berproses</span>
                <div class="w-10 h-10 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center group-hover:scale-110 transition-transform">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                </div>
            </div>
            <div class="mt-4 flex items-baseline gap-2">
                <span class="text-3xl font-extrabold text-slate-900">{{ $totalInProcess }}</span>
                <span class="text-xs text-slate-500 font-medium">dokumen usulan</span>
            </div>
            <div class="mt-3 flex items-center justify-between text-xs text-slate-500 pt-2 border-t border-slate-100">
                <span class="text-amber-600 font-semibold">6 Tahapan Siklus</span>
                <span class="group-hover:translate-x-1 transition-transform text-slate-400">Buka Alur →</span>
            </div>
        </a>

        <!-- Card 2: MoU Aktif -->
        <a href="{{ route('agreements.active') }}" class="group bg-white rounded-3xl p-5 border border-slate-200/80 shadow-xs hover:shadow-lg hover:border-emerald-200 transition-all block">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-400">MoU Aktif & Berlaku</span>
                <div class="w-10 h-10 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center group-hover:scale-110 transition-transform">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                </div>
            </div>
            <div class="mt-4 flex items-baseline gap-2">
                <span class="text-3xl font-extrabold text-slate-900">{{ $totalActive }}</span>
                <span class="text-xs text-slate-500 font-medium">naskah efektif</span>
            </div>
            <div class="mt-3 flex items-center justify-between text-xs text-slate-500 pt-2 border-t border-slate-100">
                <span class="text-emerald-600 font-semibold">100% Legal Berlaku</span>
                <span class="group-hover:translate-x-1 transition-transform text-slate-400">Lihat Semua →</span>
            </div>
        </a>

        <!-- Card 3: Segera Berakhir -->
        <a href="{{ route('agreements.active', ['tab' => 'expiring_soon']) }}" class="group bg-white rounded-3xl p-5 border border-slate-200/80 shadow-xs hover:shadow-lg hover:border-sky-200 transition-all block">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Segera Berakhir (≤ 90 Hari)</span>
                <div class="w-10 h-10 rounded-2xl bg-sky-50 text-sky-600 flex items-center justify-center group-hover:scale-110 transition-transform">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path></svg>
                </div>
            </div>
            <div class="mt-4 flex items-baseline gap-2">
                <span class="text-3xl font-extrabold text-slate-900">{{ $totalExpiringSoon }}</span>
                <span class="text-xs text-slate-500 font-medium">dokumen prioritas</span>
            </div>
            <div class="mt-3 flex items-center justify-between text-xs text-slate-500 pt-2 border-t border-slate-100">
                <span class="text-sky-600 font-semibold">Pengingat Siaga H-X</span>
                <span class="group-hover:translate-x-1 transition-transform text-slate-400">Buka Daftar →</span>
            </div>
        </a>

        <!-- Card 4: Kedaluwarsa -->
        <a href="{{ route('agreements.active', ['tab' => 'expired']) }}" class="group bg-white rounded-3xl p-5 border border-slate-200/80 shadow-xs hover:shadow-lg hover:border-rose-200 transition-all block">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Kedaluwarsa</span>
                <div class="w-10 h-10 rounded-2xl bg-rose-50 text-rose-600 flex items-center justify-center group-hover:scale-110 transition-transform">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"></path></svg>
                </div>
            </div>
            <div class="mt-4 flex items-baseline gap-2">
                <span class="text-3xl font-extrabold text-slate-900">{{ $totalExpired }}</span>
                <span class="text-xs text-slate-500 font-medium">telah berakhir</span>
            </div>
            <div class="mt-3 flex items-center justify-between text-xs text-slate-500 pt-2 border-t border-slate-100">
                <span class="text-rose-600 font-semibold">Siap Perpanjangan</span>
                <span class="group-hover:translate-x-1 transition-transform text-slate-400">Evaluasi →</span>
            </div>
        </a>
    </div>

    <!-- 3. Visualisasi Proyeksi Berakhir 12 Bulan & Funnel Alur Kerja -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Proyeksi 12 Bulan ke Depan (2 Cols) -->
        <div class="lg:col-span-2 bg-white rounded-3xl p-6 border border-slate-200/80 shadow-xs flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                    <div>
                        <h3 class="font-extrabold text-base text-slate-900">Proyeksi Masa Berlaku MoU (12 Bulan ke Depan)</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Distribusi jadwal kedaluwarsa naskah kerja sama aktif untuk persiapan evaluasi perpanjangan</p>
                    </div>
                    <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-teal-50 text-teal-700 border border-teal-200/60">
                        {{ $totalActive }} Total Aktif
                    </span>
                </div>

                <!-- Custom Interactive Bar Chart -->
                <div class="mt-6 pt-2">
                    @php
                        $maxCount = max(array_column($monthlyProjection, 'count'));
                        $chartHeight = 160; // pixels
                    @endphp

                    <div class="flex items-end justify-between gap-2 h-44 px-2 pb-2 border-b border-slate-200">
                        @foreach($monthlyProjection as $month)
                            @php
                                $heightPct = $maxCount > 0 ? max(10, ($month['count'] / $maxCount) * 100) : 10;
                                $isPeak = $month['count'] > 0 && $month['count'] === $maxCount;
                            @endphp
                            <div class="flex-1 flex flex-col items-center gap-1.5 h-full justify-end group relative cursor-pointer">
                                <!-- Tooltip Hover -->
                                <div class="opacity-0 group-hover:opacity-100 transition-opacity absolute -top-10 bg-slate-900 text-white text-[11px] font-bold py-1 px-2.5 rounded-lg whitespace-nowrap z-20 pointer-events-none shadow-md">
                                    {{ $month['label'] }}: {{ $month['count'] }} MoU berakhir
                                </div>

                                <!-- Value Label -->
                                <span class="text-[11px] font-bold {{ $month['count'] > 0 ? 'text-slate-800' : 'text-slate-300' }}">
                                    {{ $month['count'] }}
                                </span>

                                <!-- Bar Column -->
                                <div class="w-full max-w-[28px] rounded-t-xl transition-all duration-300 {{ $isPeak ? 'bg-gradient-to-t from-teal-700 to-teal-500 shadow-md shadow-teal-500/30' : ($month['count'] > 0 ? 'bg-teal-600/70 group-hover:bg-teal-600' : 'bg-slate-100 group-hover:bg-slate-200') }}"
                                     style="height: {{ $month['count'] > 0 ? $heightPct : 8 }}%;">
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <!-- Month Labels X-Axis -->
                    <div class="flex items-center justify-between gap-2 px-2 mt-2">
                        @foreach($monthlyProjection as $month)
                            <div class="flex-1 text-center">
                                <span class="text-[10px] font-bold text-slate-500 uppercase tracking-tight block truncate">
                                    {{ substr($month['label'], 0, 3) }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="mt-6 pt-4 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
                <div class="flex items-center gap-4">
                    <span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-md bg-teal-600"></span> Jadwal Berakhir</span>
                    <span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-md bg-slate-200"></span> Nihil</span>
                </div>
                <span>Pembaruan otomatis real-time</span>
            </div>
        </div>

        <!-- Sebaran 6 Tahap Siklus MoU (1 Col) -->
        <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-xs flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <h3 class="font-extrabold text-base text-slate-900">Funnel 6 Tahap MoU</h3>
                    <a href="{{ route('agreements.process') }}" class="text-xs font-bold text-teal-600 hover:text-teal-800">Buka Proses →</a>
                </div>

                <div class="mt-4 space-y-3.5">
                    @php
                        $maxStageCount = max(1, max(array_column($stageBreakdown, 'count')));
                    @endphp

                    @foreach($stageBreakdown as $num => $stage)
                        @php
                            $percentage = ($stage['count'] / $maxStageCount) * 100;
                        @endphp
                        <div>
                            <div class="flex items-center justify-between text-xs mb-1">
                                <span class="font-bold text-slate-700 truncate max-w-[200px]" title="{{ $stage['name'] }}">
                                    {{ $stage['name'] }}
                                </span>
                                <span class="font-extrabold text-slate-900 ml-2">{{ $stage['count'] }}</span>
                            </div>
                            <div class="w-full bg-slate-100 h-2.5 rounded-full overflow-hidden">
                                <div class="h-full rounded-full transition-all duration-500 {{ $num == '6' ? 'bg-emerald-500' : ($num == '5' ? 'bg-sky-500' : ($num == '2' ? 'bg-purple-500' : 'bg-teal-600')) }}" 
                                     style="width: {{ $stage['count'] > 0 ? max(8, $percentage) : 0 }}%">
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="mt-5 p-3 rounded-2xl bg-amber-50/70 border border-amber-200/60 text-xs text-amber-800 flex items-center gap-2">
                <span class="text-base">⚠️</span>
                <span>Terdapat <strong>{{ $stalledCount }}</strong> usulan tertahan &gt; 14 hari yang memerlukan telaah segera.</span>
            </div>
        </div>
    </div>

    <!-- 4. Menunggu Tindakan Anda & MoU Kritis Mendekati Masa Berakhir -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Widget: Menunggu Tindakan Anda -->
        <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-xs flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                    <div>
                        <div class="flex items-center gap-2">
                            <h3 class="font-extrabold text-base text-slate-900">Menunggu Tindakan Anda</h3>
                            <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-teal-100 text-teal-800">
                                {{ $pendingActions->count() }} Usulan
                            </span>
                        </div>
                        <p class="text-xs text-slate-500 mt-0.5">Daftar usulan kerja sama yang memerlukan verifikasi atau telaah peran Anda</p>
                    </div>
                </div>

                <div class="mt-4 divide-y divide-slate-100">
                    @forelse($pendingActions as $item)
                        @php
                            $daysInStage = $item->daysInCurrentStage();
                            $isStalled = $daysInStage >= 14;
                        @endphp
                        <div class="py-3.5 flex items-start justify-between gap-4">
                            <div class="space-y-1">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <span class="px-2 py-0.5 rounded-md text-[10px] font-bold uppercase bg-slate-100 text-slate-700 font-mono">
                                        {{ $item->reference_no }}
                                    </span>
                                    @if($item->official_no)
                                        <span class="px-1.5 py-0.5 rounded text-[9px] font-mono font-bold bg-teal-50 text-teal-700 border border-teal-200">
                                            RSUD: {{ $item->official_no }}
                                        </span>
                                    @endif
                                    @if($item->partner_official_no)
                                        <span class="px-1.5 py-0.5 rounded text-[9px] font-mono font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">
                                            Mitra: {{ $item->partner_official_no }}
                                        </span>
                                    @endif
                                    <span class="text-xs font-semibold text-slate-500 truncate max-w-[150px]">
                                        {{ $item->partner?->name }}
                                    </span>
                                    @if($isStalled)
                                        <span class="px-2 py-0.2 rounded-full text-[10px] font-bold bg-rose-100 text-rose-700 animate-pulse">
                                            Macet {{ $daysInStage }}h
                                        </span>
                                    @endif
                                </div>
                                <h4 class="text-sm font-bold text-slate-900 leading-tight">
                                    <a href="{{ route('agreements.show', $item) }}" class="hover:text-teal-700 transition-colors">
                                        {{ $item->title }}
                                    </a>
                                </h4>
                                <div class="flex items-center gap-3 text-[11px] text-slate-400">
                                    <span>Posisi: <strong class="text-teal-700">{{ $item->stage_name }}</strong></span>
                                    <span>·</span>
                                    <span>Unit: {{ $item->department?->code ?? 'RSUD' }}</span>
                                </div>
                            </div>

                            <a href="{{ route('agreements.show', $item) }}" class="px-3.5 py-1.5 rounded-xl bg-teal-50 hover:bg-teal-600 hover:text-white text-teal-800 font-bold text-xs transition-colors shrink-0 flex items-center gap-1">
                                <span>Tindak Lanjuti</span>
                                <span>→</span>
                            </a>
                        </div>
                    @empty
                        <div class="py-12 text-center">
                            <div class="w-12 h-12 mx-auto rounded-2xl bg-teal-50 text-teal-600 flex items-center justify-center mb-2.5 font-bold text-lg">
                                ✓
                            </div>
                            <h4 class="font-bold text-sm text-slate-800">Semua Tindakan Selesai</h4>
                            <p class="text-xs text-slate-400 mt-1 max-w-sm mx-auto">Saat ini tidak ada usulan MoU yang tertunda pada tanggung jawab akun Anda.</p>
                        </div>
                    @endforelse
                </div>
            </div>

            <div class="mt-4 pt-3 border-t border-slate-100 text-right">
                <a href="{{ route('agreements.process') }}" class="text-xs font-bold text-teal-700 hover:text-teal-900">
                    Buka Seluruh Alur Berjalan →
                </a>
            </div>
        </div>

        <!-- Widget: MoU Kritis Segera Berakhir -->
        <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-xs flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                    <div>
                        <h3 class="font-extrabold text-base text-slate-900">MoU Prioritas Berakhir</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Naskah kerja sama aktif dengan masa berlaku terdekat yang perlu evaluasi</p>
                    </div>
                    <a href="{{ route('agreements.active', ['tab' => 'expiring_soon']) }}" class="text-xs font-bold text-sky-600 hover:text-sky-800">
                        Lihat Semua →
                    </a>
                </div>

                <div class="mt-4 divide-y divide-slate-100">
                    @forelse($criticalExpiringAgreements as $item)
                        @php
                            $daysLeft = $item->remainingDays();
                        @endphp
                        <div class="py-3 flex items-center justify-between gap-4">
                            <div class="space-y-1 min-w-0">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <span class="font-mono text-[10px] font-bold text-teal-700 bg-teal-50 px-1.5 py-0.5 rounded border border-teal-100">
                                        RSUD: {{ $item->official_no ?: $item->reference_no }}
                                    </span>
                                    @if($item->partner_official_no)
                                        <span class="font-mono text-[10px] font-bold text-indigo-700 bg-indigo-50 px-1.5 py-0.5 rounded border border-indigo-100">
                                            Mitra: {{ $item->partner_official_no }}
                                        </span>
                                    @endif
                                </div>
                                <h4 class="text-xs font-bold text-slate-900 truncate">
                                    <a href="{{ route('agreements.show', $item) }}" class="hover:text-teal-700">
                                        {{ $item->title }}
                                    </a>
                                </h4>
                                <div class="flex items-center gap-2 text-[11px] text-slate-500">
                                    <span>{{ $item->partner?->name }}</span>
                                    <span>·</span>
                                    <span>S/d: {{ $item->end_date?->translatedFormat('d M Y') }}</span>
                                </div>
                            </div>

                            <div class="shrink-0 flex items-center gap-2">
                                <span class="px-2.5 py-1 rounded-xl text-xs font-extrabold {{ $daysLeft <= 30 ? 'bg-rose-100 text-rose-800' : 'bg-sky-100 text-sky-800' }}">
                                    {{ $daysLeft }} hari lagi
                                </span>
                            </div>
                        </div>
                    @empty
                        <div class="py-12 text-center text-xs text-slate-400">
                            Tidak ada naskah kerja sama yang mendekati masa kedaluwarsa saat ini.
                        </div>
                    @endforelse
                </div>
            </div>

            <!-- Footer Hospital Info -->
            <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
                <span>Total Mitra Terdaftar: <strong>{{ $totalPartners }}</strong></span>
                <span>Unit Pengusung: <strong>{{ $totalDepartments }}</strong></span>
            </div>
        </div>
    </div>
</div>
@endsection
