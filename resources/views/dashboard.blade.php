@extends('layouts.app')

@section('title', 'Dashboard')
@section('page-title', 'Dashboard Kemitraan')
@section('page-subtitle', 'Ringkasan Siklus Hidup MoU RSUD Sidawangi')

@section('content')
<div class="space-y-6">
    <!-- Welcome Banner with Hospital Brand Accent -->
    <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-teal-900 via-teal-800 to-slate-900 p-6 sm:p-8 text-white shadow-xl shadow-teal-950/20">
        <div class="relative z-10 max-w-2xl">
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-teal-500/20 border border-teal-400/30 text-teal-200 text-xs font-semibold mb-3">
                <span class="w-2 h-2 rounded-full bg-teal-400 animate-pulse"></span>
                <span>Fase 1: Manajemen MoU Rumah Sakit</span>
            </div>
            <h2 class="text-2xl sm:text-3xl font-extrabold tracking-tight">Selamat Datang di SI TALA</h2>
            <p class="mt-2 text-sm sm:text-base text-teal-100/90 leading-relaxed font-normal">
                Sistem Informasi Tindak Lanjut Kerja Sama RSUD Sidawangi. Pantau seluruh proses dari penjajakan awal, telaah hukum, penandatanganan resmi, hingga masa berlaku kerja sama dalam satu pintu.
            </p>
        </div>
        
        <!-- Decorative Background Element -->
        <div class="absolute -right-10 -bottom-10 w-64 h-64 bg-teal-500/10 rounded-full blur-3xl pointer-events-none"></div>
    </div>

    <!-- Quick Stats Metric Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
        <!-- Card 1: MoU Sedang Berproses -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Sedang Berproses</span>
                <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                </div>
            </div>
            <div class="mt-4 flex items-baseline gap-2">
                <span class="text-3xl font-extrabold text-slate-900">0</span>
                <span class="text-xs text-slate-500 font-medium">dokumen usulan</span>
            </div>
            <div class="mt-3 text-xs text-slate-500 flex items-center gap-1 font-medium">
                <span class="text-amber-600 font-semibold">6 Tahapan</span> Gate Verifikasi
            </div>
        </div>

        <!-- Card 2: MoU Aktif -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-400">MoU Aktif & Berlaku</span>
                <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                </div>
            </div>
            <div class="mt-4 flex items-baseline gap-2">
                <span class="text-3xl font-extrabold text-slate-900">0</span>
                <span class="text-xs text-slate-500 font-medium">kerja sama aktif</span>
            </div>
            <div class="mt-3 text-xs text-slate-500 flex items-center gap-1 font-medium">
                <span class="text-emerald-600 font-semibold">100%</span> Arsip TTD Terunggah
            </div>
        </div>

        <!-- Card 3: Segera Berakhir -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Segera Berakhir (≤ 90 Hari)</span>
                <div class="w-10 h-10 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path></svg>
                </div>
            </div>
            <div class="mt-4 flex items-baseline gap-2">
                <span class="text-3xl font-extrabold text-slate-900">0</span>
                <span class="text-xs text-slate-500 font-medium">perlu tindak lanjut</span>
            </div>
            <div class="mt-3 text-xs text-slate-500 flex items-center gap-1 font-medium">
                Pengingat 4 Kanal Siaga
            </div>
        </div>

        <!-- Card 4: Kedaluwarsa -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Kedaluwarsa</span>
                <div class="w-10 h-10 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"></path></svg>
                </div>
            </div>
            <div class="mt-4 flex items-baseline gap-2">
                <span class="text-3xl font-extrabold text-slate-900">0</span>
                <span class="text-xs text-slate-500 font-medium">telah berakhir</span>
            </div>
            <div class="mt-3 text-xs text-slate-500 flex items-center gap-1 font-medium">
                Siap diajukan perpanjangan
            </div>
        </div>
    </div>

    <!-- Main Grid Content: Tasks & Activity -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Left: Menunggu Tindakan Anda (2 Cols) -->
        <div class="lg:col-span-2 bg-white rounded-2xl p-6 border border-slate-200/80 shadow-xs">
            <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                <div>
                    <h3 class="font-bold text-base text-slate-900">Menunggu Tindakan Anda</h3>
                    <p class="text-xs text-slate-500">Daftar usulan kerja sama yang memerlukan telaah atau persetujuan peran Anda</p>
                </div>
                <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-teal-50 text-teal-700 border border-teal-200/60">0 Dokumen</span>
            </div>

            <div class="py-12 text-center">
                <div class="w-14 h-14 mx-auto rounded-2xl bg-teal-50 text-teal-600 flex items-center justify-center mb-3">
                    <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M5 13l4 4L19 7"></path></svg>
                </div>
                <h4 class="font-bold text-sm text-slate-800">Semua Tugas Selesai</h4>
                <p class="text-xs text-slate-500 mt-1 max-w-sm mx-auto">Saat ini tidak ada usulan MoU yang tertunda pada tanggung jawab akun Anda.</p>
            </div>
        </div>

        <!-- Right: Status Sistem & Info Rumah Sakit (1 Col) -->
        <div class="bg-white rounded-2xl p-6 border border-slate-200/80 shadow-xs space-y-6">
            <div>
                <h3 class="font-bold text-base text-slate-900">Status Fondasi Sistem</h3>
                <p class="text-xs text-slate-500">Pondasi teknis SI TALA RSUD Sidawangi</p>
            </div>

            <div class="space-y-3">
                <div class="flex items-center justify-between p-3 rounded-xl bg-slate-50 border border-slate-100">
                    <div class="flex items-center gap-2.5">
                        <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
                        <span class="text-xs font-semibold text-slate-700">Framework Backend</span>
                    </div>
                    <span class="text-xs font-bold text-teal-700 bg-teal-100/60 px-2 py-0.5 rounded-md">Laravel 12 / PHP 8.5</span>
                </div>

                <div class="flex items-center justify-between p-3 rounded-xl bg-slate-50 border border-slate-100">
                    <div class="flex items-center gap-2.5">
                        <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
                        <span class="text-xs font-semibold text-slate-700">Basis Data MySQL</span>
                    </div>
                    <span class="text-xs font-bold text-teal-700 bg-teal-100/60 px-2 py-0.5 rounded-md">sitala_db (Connected)</span>
                </div>

                <div class="flex items-center justify-between p-3 rounded-xl bg-slate-50 border border-slate-100">
                    <div class="flex items-center gap-2.5">
                        <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
                        <span class="text-xs font-semibold text-slate-700">Frontend Toolchain</span>
                    </div>
                    <span class="text-xs font-bold text-teal-700 bg-teal-100/60 px-2 py-0.5 rounded-md">Tailwind v4 + Alpine.js</span>
                </div>

                <div class="flex items-center justify-between p-3 rounded-xl bg-slate-50 border border-slate-100">
                    <div class="flex items-center gap-2.5">
                        <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
                        <span class="text-xs font-semibold text-slate-700">Zona Waktu Operasional</span>
                    </div>
                    <span class="text-xs font-bold text-slate-700 bg-slate-200/60 px-2 py-0.5 rounded-md">Asia/Jakarta (WIB)</span>
                </div>
            </div>

            <div class="pt-3 border-t border-slate-100">
                <p class="text-[11px] text-slate-400 font-medium text-center">SI TALA Versi 1.1 · RSUD Sidawangi</p>
            </div>
        </div>
    </div>
</div>
@endsection
