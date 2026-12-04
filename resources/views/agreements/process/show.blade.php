@extends('layouts.app')

@section('title', $agreement->reference_no . ' - ' . $agreement->title)
@section('page-title')
    <div class="flex items-center gap-2 flex-wrap">
        <span>{{ $agreement->reference_no }}</span>
        @if($agreement->official_no)
            <span class="text-xs font-mono font-bold px-2 py-0.5 rounded-md bg-teal-50 text-teal-800 border border-teal-200" title="Nomor Resmi RSD Sidawangi">
                RSD: {{ $agreement->official_no }}
            </span>
        @endif
        @if($agreement->partner_official_no)
            <span class="text-xs font-mono font-bold px-2 py-0.5 rounded-md bg-indigo-50 text-indigo-800 border border-indigo-200" title="Nomor Resmi Mitra">
                Mitra: {{ $agreement->partner_official_no }}
            </span>
        @endif
        @if($agreement->renewal_of_id)
            <a href="{{ route('agreements.show', $agreement->renewal_of_id) }}" 
               class="text-xs font-bold px-2 py-0.5 rounded-md bg-purple-50 text-purple-800 border border-purple-200 hover:bg-purple-100 transition-colors flex items-center gap-1" 
               title="Lihat MoU lama yang diperpanjang">
                <svg class="w-3 h-3 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                <span>Perpanjangan dari: {{ $agreement->renewalOf?->reference_no ?? 'MoU Lama' }}</span>
            </a>
        @endif
        @if($agreement->hasActiveRenewal())
            @php $activeRen = $agreement->activeRenewal(); @endphp
            <a href="{{ route('agreements.show', $activeRen) }}" 
               class="text-xs font-bold px-2 py-0.5 rounded-md bg-amber-50 text-amber-800 border border-amber-200 hover:bg-amber-100 transition-colors flex items-center gap-1" 
               title="Lihat berkas usulan perpanjangan yang sedang berproses">
                <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                <span>Perpanjangan Berproses: {{ $activeRen->reference_no }}</span>
            </a>
        @endif
    </div>
@endsection
@section('page-subtitle', $agreement->title)

@section('content')
<div class="space-y-6" x-data="{ 
    activeTab: 'summary', 
    rollbackModalOpen: false, 
    cancelModalOpen: false,
    completeModalOpen: false,
    uploadModalOpen: false,
    signedUploadModalOpen: false,
    pksModalOpen: false,
    evalModalOpen: false,
    pdfViewerOpen: false,
    pdfTitle: '',
    pdfVersion: '',
    pdfCategory: '',
    pdfSize: '',
    pdfUrl: '',
    pdfDownloadUrl: '',
    openPdfViewer(title, version, category, size, previewUrl, downloadUrl) {
        this.pdfTitle = title;
        this.pdfVersion = version;
        this.pdfCategory = category;
        this.pdfSize = size;
        this.pdfUrl = previewUrl;
        this.pdfDownloadUrl = downloadUrl;
        this.pdfViewerOpen = true;
    }
}">
    <!-- Top Stepper 6 Tahapan -->
    <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-xs overflow-x-auto">
        @php
            $stages = [
                '1' => 'Penjajakan Awal',
                '2' => 'Pengumpulan Syarat',
                '3' => 'Drafting Awal',
                '4' => 'Drafting Akhir',
                '5' => 'Pengajuan TTD',
                '6' => 'Selesai / Aktif',
            ];
            $currentStageNum = (int) $agreement->stage;
            $isCancelled = $agreement->status === 'batal';
        @endphp

        <div class="min-w-[700px] flex items-center justify-between relative">
            <!-- Connecting Line -->
            <div class="absolute left-6 right-6 top-1/2 -translate-y-1/2 h-1 bg-slate-100 z-0"></div>
            <div class="absolute left-6 top-1/2 -translate-y-1/2 h-1 bg-teal-600 transition-all duration-500 z-0"
                 style="width: {{ $isCancelled ? '0%' : (($currentStageNum - 1) / 5) * 100 }}%;"></div>

            @foreach($stages as $num => $name)
                @php
                    $sNum = (int) $num;
                    $isPassed = !$isCancelled && $sNum < $currentStageNum;
                    $isCurrent = !$isCancelled && $sNum === $currentStageNum;
                @endphp
                <div class="flex flex-col items-center relative z-10">
                    <div class="w-10 h-10 rounded-full flex items-center justify-center font-bold text-xs transition-all shadow-sm
                        {{ $isPassed ? 'bg-teal-600 text-white' : ($isCurrent ? 'bg-teal-700 text-white ring-4 ring-teal-100 scale-110' : 'bg-white text-slate-400 border-2 border-slate-200') }}">
                        @if($isPassed)
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                        @else
                            {{ $num }}
                        @endif
                    </div>
                    <span class="text-[11px] font-bold mt-2 text-center max-w-[100px] leading-tight
                        {{ $isCurrent ? 'text-teal-800 font-extrabold' : ($isPassed ? 'text-slate-700' : 'text-slate-400') }}">
                        {{ $name }}
                    </span>
                </div>
            @endforeach
        </div>

        @if($isCancelled)
            <div class="mt-4 p-2.5 rounded-xl bg-rose-50 text-rose-700 text-xs font-semibold text-center border border-rose-200">
                MoU Ini Telah Dibatalkan. Alasan: {{ $agreement->cancellation_reason ?: '-' }}
            </div>
        @endif
    </div>

    <!-- Main 2-Column Cockpit Layout -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- LEFT 2 COLS: TABS CONTENT -->
        <div class="lg:col-span-2 min-w-0 space-y-6">
            <!-- Navigation Tabs -->
            <div class="bg-white rounded-2xl p-1.5 border border-slate-200/80 shadow-xs flex items-center gap-1 overflow-x-auto">
                <button @click="activeTab = 'summary'" :class="activeTab === 'summary' ? 'bg-teal-700 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100'"
                        class="px-4 py-2 rounded-xl text-xs font-bold transition-all whitespace-nowrap">
                    Ringkasan MoU
                </button>
                <button @click="activeTab = 'requirements'" :class="activeTab === 'requirements' ? 'bg-teal-700 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100'"
                        class="px-4 py-2 rounded-xl text-xs font-bold transition-all whitespace-nowrap flex items-center gap-1.5">
                    <span>Persyaratan</span>
                    <span class="px-1.5 py-0.5 rounded-full text-[10px]"
                          :class="activeTab === 'requirements' ? 'bg-teal-800 text-teal-100' : 'bg-slate-200 text-slate-700'">
                        {{ $agreement->requirements->where('is_fulfilled', true)->count() }}/{{ $agreement->requirements->count() }}
                    </span>
                </button>
                <button @click="activeTab = 'documents'" :class="activeTab === 'documents' ? 'bg-teal-700 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100'"
                        class="px-4 py-2 rounded-xl text-xs font-bold transition-all whitespace-nowrap flex items-center gap-1.5">
                    <span>Dokumen</span>
                    <span class="px-1.5 py-0.5 rounded-full text-[10px]"
                          :class="activeTab === 'documents' ? 'bg-teal-800 text-teal-100' : 'bg-slate-200 text-slate-700'">
                        {{ $agreement->documents->count() }}
                    </span>
                </button>
                <button @click="activeTab = 'pks'" :class="activeTab === 'pks' ? 'bg-teal-700 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100'"
                        class="px-4 py-2 rounded-xl text-xs font-bold transition-all whitespace-nowrap flex items-center gap-1.5">
                    <span>PKS Turunan</span>
                    <span class="px-1.5 py-0.5 rounded-full text-[10px]"
                          :class="activeTab === 'pks' ? 'bg-teal-800 text-teal-100' : 'bg-slate-200 text-slate-700'">
                        {{ $agreement->pks->count() }}
                    </span>
                </button>
                <button @click="activeTab = 'evaluations'" :class="activeTab === 'evaluations' ? 'bg-teal-700 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100'"
                        class="px-4 py-2 rounded-xl text-xs font-bold transition-all whitespace-nowrap flex items-center gap-1.5">
                    <span>Evaluasi Kinerja</span>
                    <span class="px-1.5 py-0.5 rounded-full text-[10px]"
                          :class="activeTab === 'evaluations' ? 'bg-teal-800 text-teal-100' : 'bg-slate-200 text-slate-700'">
                        {{ $agreement->evaluations->count() }}
                    </span>
                </button>
                <button @click="activeTab = 'comments'" :class="activeTab === 'comments' ? 'bg-teal-700 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100'"
                        class="px-4 py-2 rounded-xl text-xs font-bold transition-all whitespace-nowrap flex items-center gap-1.5">
                    <span>Diskusi</span>
                    <span class="px-1.5 py-0.5 rounded-full text-[10px]"
                          :class="activeTab === 'comments' ? 'bg-teal-800 text-teal-100' : 'bg-slate-200 text-slate-700'">
                        {{ $agreement->comments->count() }}
                    </span>
                </button>
                <button @click="activeTab = 'logs'" :class="activeTab === 'logs' ? 'bg-teal-700 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100'"
                        class="px-4 py-2 rounded-xl text-xs font-bold transition-all whitespace-nowrap">
                    Riwayat Tahap
                </button>
            </div>

            <!-- Tab 1: Ringkasan -->
            <div x-show="activeTab === 'summary'" class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/80 shadow-xs space-y-6">
                @php
                    $finalDoc = $agreement->latest_signed_document;
                @endphp

                <!-- HERO KARTU VITAL: BERKAS RESMI MOU FINAL BERTANDA TANGAN (SAH BERKEKUATAN HUKUM) -->
                @if($finalDoc)
                    <div class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-emerald-950 via-teal-900 to-slate-900 p-6 sm:p-7 text-white shadow-xl shadow-teal-950/20 border-2 border-emerald-500/40">
                        <div class="absolute -right-8 -bottom-8 w-60 h-60 bg-emerald-500/10 rounded-full blur-2xl pointer-events-none"></div>
                        <div class="absolute -left-8 -top-8 w-48 h-48 bg-teal-400/10 rounded-full blur-2xl pointer-events-none"></div>

                        <div class="relative z-10 space-y-4">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                                <div class="flex items-start sm:items-center gap-3">
                                    <div class="w-12 h-12 rounded-2xl bg-emerald-500/20 border border-emerald-400/40 flex items-center justify-center text-emerald-300 shadow-inner shrink-0">
                                        <svg class="w-6 h-6 text-emerald-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path>
                                        </svg>
                                    </div>
                                    <div>
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wider bg-emerald-400/20 text-emerald-300 border border-emerald-400/30">
                                                Naskah Sah Berkekuatan Hukum
                                            </span>
                                            <span class="px-2 py-0.5 rounded-md text-[10px] font-mono font-bold bg-white/10 text-white border border-white/10">
                                                Versi {{ $finalDoc->version }}
                                            </span>
                                        </div>
                                        <h4 class="text-base sm:text-lg font-black tracking-tight text-white mt-1">
                                            Naskah Asli MoU Final Bertanda Tangan Kedua Belah Pihak
                                        </h4>
                                    </div>
                                </div>

                                @can('uploadDocument', [$agreement, 'signed_mou'])
                                    <button type="button" @click="signedUploadModalOpen = true" 
                                            class="self-start sm:self-auto px-3.5 py-2 rounded-xl bg-white/10 hover:bg-white/20 text-teal-100 hover:text-white text-xs font-bold border border-white/15 transition-all flex items-center gap-1.5 cursor-pointer backdrop-blur-xs shrink-0">
                                        <svg class="w-4 h-4 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path>
                                        </svg>
                                        <span>Unggah Pembaruan / Versi Baru</span>
                                    </button>
                                @endcan
                            </div>

                            <!-- Metadata info box -->
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 p-3.5 rounded-2xl bg-white/5 border border-white/10 backdrop-blur-xs text-xs">
                                <div class="min-w-0">
                                    <span class="text-[10px] uppercase font-bold text-teal-200/70 block">Nama Berkas Fisik</span>
                                    <p class="font-bold text-white mt-0.5 truncate" title="{{ $finalDoc->file_name }}">{{ $finalDoc->file_name }}</p>
                                    <span class="text-[10px] text-teal-300/80">{{ $finalDoc->formattedFileSize() }} · Format PDF</span>
                                </div>
                                <div>
                                    <span class="text-[10px] uppercase font-bold text-teal-200/70 block">Waktu Pengunggahan</span>
                                    <p class="font-semibold text-white mt-0.5">{{ $finalDoc->created_at->translatedFormat('d M Y, H:i') }} WIB</p>
                                    <span class="text-[10px] text-teal-300/80">{{ $finalDoc->created_at->diffForHumans() }}</span>
                                </div>
                                <div class="min-w-0">
                                    <span class="text-[10px] uppercase font-bold text-teal-200/70 block">Petugas Pengunggah</span>
                                    <p class="font-semibold text-white mt-0.5 truncate">{{ $finalDoc->uploader ? $finalDoc->uploader->name : 'Sistem Arsip' }}</p>
                                    <span class="text-[10px] text-teal-300/80">{{ $finalDoc->uploader ? ucfirst($finalDoc->uploader->role) : 'Otomatis' }}</span>
                                </div>
                            </div>

                            @if($finalDoc->uploader_note)
                                <div class="text-xs text-teal-100/90 bg-emerald-950/40 p-3 rounded-xl border border-emerald-500/20 italic">
                                    "{{ $finalDoc->uploader_note }}"
                                </div>
                            @endif

                            <!-- Direct Action CTA Buttons -->
                            <div class="flex flex-wrap items-center gap-3 pt-1">
                                <button type="button" 
                                        @click="openPdfViewer('{{ addslashes($finalDoc->title) }}', '{{ $finalDoc->version }}', '{{ addslashes($finalDoc->category_name) }}', '{{ $finalDoc->formattedFileSize() }}', '{{ route('agreements.documents.preview', [$agreement, $finalDoc]) }}', '{{ route('agreements.documents.download', [$agreement, $finalDoc]) }}')"
                                        class="px-5 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-black text-xs shadow-lg shadow-emerald-950/30 flex items-center gap-2 transition-all hover:scale-[1.02] cursor-pointer">
                                    <svg class="w-4 h-4 text-slate-950" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                    </svg>
                                    <span>Buka Pratinjau Naskah PDF</span>
                                </button>

                                <a href="{{ route('agreements.documents.download', [$agreement, $finalDoc]) }}" 
                                   class="px-4 py-2.5 rounded-xl bg-white/10 hover:bg-white/20 text-white font-bold text-xs border border-white/20 flex items-center gap-2 transition-colors">
                                    <svg class="w-4 h-4 text-teal-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path>
                                    </svg>
                                    <span>Unduh Berkas Asli</span>
                                </a>

                                @if($agreement->signedDocuments->count() > 1)
                                    <span class="text-xs text-teal-200/80 font-medium ml-auto">
                                        Tersedia {{ $agreement->signedDocuments->count() }} versi riwayat naskah
                                    </span>
                                @endif
                            </div>
                        </div>
                    </div>
                @else
                    <div class="rounded-3xl bg-amber-50/90 border-2 border-amber-300 p-5 sm:p-6 text-amber-950 space-y-3 shadow-xs">
                        <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4">
                            <div class="flex items-start gap-3">
                                <div class="w-10 h-10 rounded-2xl bg-amber-100 text-amber-700 border border-amber-200 flex items-center justify-center shrink-0 mt-0.5">
                                    <svg class="w-5 h-5 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                                    </svg>
                                </div>
                                <div>
                                    <div class="flex items-center gap-2">
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wider bg-amber-200 text-amber-800">
                                            Peringatan Legalitas Vital
                                        </span>
                                        @if($agreement->stage === '6' || $agreement->status === 'aktif')
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-800 border border-rose-200">
                                                Berkas Scan Fisik Wajib Ada
                                            </span>
                                        @endif
                                    </div>
                                    <h4 class="text-base font-extrabold text-amber-900 mt-1">
                                        Berkas Naskah MoU Final Bertanda Tangan Belum Diunggah
                                    </h4>
                                    <p class="text-xs text-amber-800/90 mt-1 leading-relaxed max-w-2xl">
                                        Naskah pindaian (scan PDF) yang telah dibubuhi tanda tangan basah / elektronik tersertifikasi dari pimpinan kedua belah pihak beserta stempel resmi belum tersimpan dalam sistem. Unggah naskah final untuk menjamin kepastian hukum dan kelengkapan akreditasi STARKES.
                                    </p>
                                </div>
                            </div>

                            @can('uploadDocument', [$agreement, 'signed_mou'])
                                <button type="button" @click="signedUploadModalOpen = true" 
                                        class="self-start sm:self-center px-4 py-2.5 rounded-2xl bg-amber-600 hover:bg-amber-700 text-white font-bold text-xs shadow-md shadow-amber-700/20 flex items-center gap-2 transition-all shrink-0 cursor-pointer">
                                    <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path>
                                    </svg>
                                    <span>Unggah Berkas MoU Final Sekarang</span>
                                </button>
                            @endcan
                        </div>
                    </div>
                @endif

                <div>
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Judul Usulan Kerja Sama</span>
                    <h3 class="text-xl font-extrabold text-slate-900 mt-1 leading-snug">{{ $agreement->title }}</h3>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5 pt-4 border-t border-slate-100">
                    <div>
                        <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Instansi Mitra</span>
                        <p class="text-sm font-bold text-slate-800 mt-1">{{ $agreement->partner ? $agreement->partner->name : '-' }}</p>
                        <span class="inline-block mt-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase bg-slate-100 text-slate-700">
                            Kategori: {{ $agreement->partner ? $agreement->partner->category : '-' }}
                        </span>
                    </div>

                    <div>
                        <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Unit Pengusung Internal RSD</span>
                        <p class="text-sm font-bold text-slate-800 mt-1">{{ $agreement->department ? $agreement->department->name : '-' }}</p>
                        <p class="text-xs text-slate-400 mt-0.5">Kepala Unit: {{ $agreement->department ? $agreement->department->head_name : '-' }}</p>
                    </div>

                    <div>
                        <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Kategori Kerja Sama</span>
                        <p class="text-sm font-semibold text-slate-800 mt-1">{{ $agreement->category }}</p>
                    </div>

                    <div>
                        <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Rencana Durasi</span>
                        <p class="text-sm font-semibold text-slate-800 mt-1">{{ $agreement->planned_duration_months }} Bulan</p>
                    </div>

                    @if($agreement->official_no || $agreement->partner_official_no)
                    <div>
                        <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Nomor Resmi MoU</span>
                        <div class="space-y-1 mt-1">
                            @if($agreement->official_no)
                                <div class="flex items-center gap-1.5">
                                    <span class="text-[10px] font-bold uppercase px-1.5 py-0.5 rounded bg-teal-50 text-teal-700 border border-teal-200">RSD</span>
                                    <span class="text-xs font-mono font-bold text-teal-900">{{ $agreement->official_no }}</span>
                                </div>
                            @endif
                            @if($agreement->partner_official_no)
                                <div class="flex items-center gap-1.5">
                                    <span class="text-[10px] font-bold uppercase px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700 border border-indigo-200">Mitra</span>
                                    <span class="text-xs font-mono font-bold text-indigo-900">{{ $agreement->partner_official_no }}</span>
                                </div>
                            @endif
                        </div>
                    </div>
                    @endif

                    @if($agreement->start_date && $agreement->end_date)
                    <div>
                        <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Masa Berlaku</span>
                        <p class="text-sm font-semibold text-slate-800 mt-1">
                            {{ $agreement->start_date->translatedFormat('d M Y') }} s/d {{ $agreement->end_date->translatedFormat('d M Y') }}
                        </p>
                    </div>
                    @endif

                    @if($agreement->accreditation_tag)
                    <div>
                        <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Tagging Akreditasi STARKES</span>
                        <p class="text-sm font-bold text-teal-700 mt-1">{{ $agreement->accreditation_tag }}</p>
                    </div>
                    @endif
                </div>

                <div class="pt-4 border-t border-slate-100">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Ruang Lingkup Kesepakatan</span>
                    <p class="text-sm text-slate-700 mt-2 bg-slate-50 p-4 rounded-2xl border border-slate-100 whitespace-pre-line leading-relaxed">
                        {{ $agreement->scope ?: 'Belum diisi.' }}
                    </p>
                </div>
            </div>

            <!-- Tab 2: Persyaratan Checklist -->
            <div x-show="activeTab === 'requirements'" class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/80 shadow-xs space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <div>
                        <h4 class="font-bold text-base text-slate-900">Checklist Berkas Persyaratan Mitra</h4>
                        <p class="text-xs text-slate-500">Seluruh dokumen <span class="text-rose-600 font-bold">Wajib</span> harus terpenuhi sebelum MoU dapat dimajukan ke Tahap 3 (Drafting Hukum).</p>
                    </div>
                </div>

                <!-- Magic Link Box untuk Unggah Mandiri Mitra Eksternal (Fase 2) -->
                @can('manageMagicLink', $agreement)
                @php
                    $hasValidMagicLink = $agreement->guest_upload_token && $agreement->isGuestUploadTokenValid();
                    $magicUrl = $hasValidMagicLink ? route('portal.mitra.show', $agreement->guest_upload_token) : null;
                    $partnerPhone = preg_replace('/[^0-9]/', '', $agreement->partner?->pic_phone ?? '');
                    if (str_starts_with($partnerPhone, '0')) {
                        $partnerPhone = '62' . substr($partnerPhone, 1);
                    }
                    $waMsg = $magicUrl
                        ? "Yth. Perwakilan " . ($agreement->partner?->name ?? 'Mitra') . ",\n\nBerikut kami sampaikan tautan portal resmi pengunggahan berkas persyaratan kerja sama (MoU) dengan RSD Sidawangi:\n" . $magicUrl . "\n\nMohon dapat melengkapi berkas persyaratan yang diminta. Terima kasih.\n- Bagian Humas / Kerja Sama RSD Sidawangi"
                        : '';
                @endphp
                <div class="p-5 rounded-2xl bg-gradient-to-r from-teal-50/80 to-emerald-50/80 border border-teal-200/80 space-y-3">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span class="w-2.5 h-2.5 rounded-full {{ $hasValidMagicLink ? 'bg-teal-600 animate-pulse' : 'bg-slate-400' }}"></span>
                            <h5 class="text-xs font-bold uppercase tracking-wider text-teal-900">Tautan Mandiri Mitra (Magic Link Upload)</h5>
                        </div>
                        <span class="text-[11px] font-medium text-teal-800">
                            @if($hasValidMagicLink)
                                Berlaku s/d: <strong>{{ $agreement->guest_upload_token_expires_at ? $agreement->guest_upload_token_expires_at->format('d M Y, H:i') . ' WIB' : 'Aktif' }}</strong>
                            @else
                                Belum ada tautan aktif
                            @endif
                        </span>
                    </div>

                    <p class="text-xs text-teal-900 leading-relaxed">
                        Bagikan tautan ini kepada perwakilan <strong>{{ $agreement->partner ? $agreement->partner->name : 'Mitra' }}</strong> agar dapat mengunggah berkas persyaratan langsung tanpa perlu akun internal RSD.
                    </p>

                    @if($hasValidMagicLink && $magicUrl)
                    <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 pt-1">
                        <div class="flex-1 bg-white border border-teal-200 rounded-xl px-3 py-2 text-xs font-mono text-slate-700 select-all overflow-x-auto whitespace-nowrap shadow-xs">
                            {{ $magicUrl }}
                        </div>
                        <div class="flex items-center gap-1.5 shrink-0">
                            <button type="button"
                                    data-magic-url="{{ $magicUrl }}"
                                    onclick="navigator.clipboard.writeText(this.dataset.magicUrl); alert('Tautan portal mitra berhasil disalin ke clipboard!');"
                                    class="px-3 py-2 rounded-xl bg-teal-700 hover:bg-teal-800 text-white font-bold text-xs shadow-xs flex items-center gap-1 transition-colors">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 5H6a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2v-1M8 5a2 2 0 002 2h2a2 2 0 002-2M8 5a2 2 0 012-2h2a2 2 0 012 2m0 0h2a2 2 0 012 2v3m2 4H10m0 0l3-3m-3 3l3 3"></path></svg>
                                <span>Salin Tautan</span>
                            </button>

                            @if($partnerPhone)
                                <a href="https://wa.me/{{ $partnerPhone }}?text={{ urlencode($waMsg) }}" target="_blank" rel="noopener noreferrer"
                                   class="px-3 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-xs flex items-center gap-1 transition-colors"
                                   title="Kirim tautan langsung via WhatsApp mitra">
                                    <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 24 24"><path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.462-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.065 2.876 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z"/></svg>
                                    <span>Kirim WA</span>
                                </a>
                            @endif

                            <form method="POST" action="{{ route('agreements.magic-link.regenerate', $agreement) }}" onsubmit="return confirm('Regenerasi tautan akan membatalkan tautan lama. Apakah Anda yakin?')">
                                @csrf
                                <button type="submit" class="px-3 py-2 rounded-xl bg-white hover:bg-slate-50 text-teal-800 border border-teal-200 font-bold text-xs shadow-xs transition-colors" title="Buat Token Baru">
                                    ↻ Baru
                                </button>
                            </form>
                        </div>
                    </div>
                    @else
                    <div class="pt-1">
                        <form method="POST" action="{{ route('agreements.magic-link.regenerate', $agreement) }}">
                            @csrf
                            <button type="submit" class="px-4 py-2 rounded-xl bg-teal-700 hover:bg-teal-800 text-white font-bold text-xs shadow-xs transition-colors">
                                Buat Tautan Unggah Mitra (14 Hari)
                            </button>
                        </form>
                    </div>
                    @endif
                </div>
                @endcan

                <div class="divide-y divide-slate-100">
                    @forelse($agreement->requirements as $req)
                        <div class="py-3.5 flex items-start justify-between gap-4">
                            <div class="flex items-start gap-3">
                                <form method="POST" action="{{ route('agreements.requirements.toggle', [$agreement, $req]) }}">
                                    @csrf
                                    <input type="checkbox" onchange="this.form.submit()" {{ $req->is_fulfilled ? 'checked' : '' }}
                                           class="mt-1 w-5 h-5 rounded-md text-teal-600 border-slate-300 focus:ring-teal-500 cursor-pointer">
                                </form>
                                <div>
                                    <p class="text-sm font-bold {{ $req->is_fulfilled ? 'text-slate-800 line-through opacity-75' : 'text-slate-900' }}">
                                        {{ $req->title }}
                                    </p>
                                    @if($req->notes)
                                        <p class="text-xs text-slate-400 mt-0.5">{{ $req->notes }}</p>
                                    @endif
                                    @if($req->is_fulfilled && $req->fulfilled_at)
                                        <p class="text-[11px] text-teal-700 font-semibold mt-1">
                                            ✓ Diverifikasi pada {{ $req->fulfilled_at->translatedFormat('d M Y H:i') }}
                                            @if($req->fulfilledBy) oleh {{ $req->fulfilledBy->name }} @endif
                                        </p>
                                    @endif
                                </div>
                            </div>

                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold shrink-0
                                {{ $req->is_mandatory ? 'bg-rose-50 text-rose-700 border border-rose-200' : 'bg-slate-100 text-slate-600' }}">
                                {{ $req->is_mandatory ? 'Wajib (Gate)' : 'Opsional' }}
                            </span>
                        </div>
                    @empty
                        <div class="py-8 text-center text-xs text-slate-400">Tidak ada item persyaratan untuk MoU ini.</div>
                    @endforelse
                </div>
            </div>

            <!-- Tab 3: Dokumen & Upload -->
            <div x-show="activeTab === 'documents'" class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/80 shadow-xs space-y-5 overflow-hidden">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-slate-100">
                    <div>
                        <h4 class="font-bold text-base text-slate-900">Penyimpanan Berkas Digital Terpusat</h4>
                        <p class="text-xs text-slate-500">Berkas disimpan secara aman di direktori privat terenkripsi RSD Sidawangi</p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 self-start sm:self-auto">
                        @can('uploadDocument', [$agreement, 'signed_mou'])
                            <button @click="signedUploadModalOpen = true" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-xs flex items-center gap-1.5 transition-colors cursor-pointer">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path></svg>
                                <span>Unggah Naskah Final Sah</span>
                            </button>
                        @endcan
                        <button @click="uploadModalOpen = true" class="px-4 py-2 rounded-xl bg-teal-700 hover:bg-teal-800 text-white font-bold text-xs shadow-xs flex items-center gap-1.5 transition-colors cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path></svg>
                            <span>Unggah Dokumen Lainnya</span>
                        </button>
                    </div>
                </div>

                <div class="divide-y divide-slate-100">
                    @forelse($agreement->documents as $doc)
                        <div class="py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4 min-w-0 group p-3 rounded-2xl transition-all {{ $doc->category === 'signed_mou' ? 'bg-emerald-50/50 border border-emerald-200/90 shadow-xs' : 'hover:bg-slate-50/50' }}">
                            <div class="flex items-start gap-3 min-w-0 flex-1">
                                @if($doc->isPdf())
                                    <div class="w-10 h-10 rounded-xl {{ $doc->category === 'signed_mou' ? 'bg-emerald-100 text-emerald-800 border border-emerald-300 font-black' : 'bg-rose-50 text-rose-700 border border-rose-100 font-extrabold' }} flex items-center justify-center text-[11px] shrink-0">
                                        {{ $doc->category === 'signed_mou' ? 'SAH' : 'PDF' }}
                                    </div>
                                @elseif($doc->isWord())
                                    <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-700 border border-blue-100 flex items-center justify-center font-extrabold text-[11px] shrink-0">
                                        DOC
                                    </div>
                                @else
                                    <div class="w-10 h-10 rounded-xl bg-slate-100 text-slate-600 flex items-center justify-center font-extrabold text-[11px] shrink-0">
                                        FILE
                                    </div>
                                @endif

                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <p class="text-sm font-bold text-slate-900 break-words">{{ $doc->title }}</p>
                                        <span class="px-2 py-0.5 rounded-md text-[10px] font-mono font-bold bg-slate-100 text-slate-700 border border-slate-200">
                                            v{{ $doc->version }}
                                        </span>
                                        @if($doc->category === 'signed_mou')
                                            <span class="px-2 py-0.5 rounded-md text-[10px] font-black uppercase tracking-wider bg-emerald-100 text-emerald-800 border border-emerald-300 flex items-center gap-1">
                                                <svg class="w-3 h-3 text-emerald-700" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path></svg>
                                                <span>Naskah Resmi Final Sah</span>
                                            </span>
                                        @endif
                                        @php
                                            $catColors = [
                                                'persyaratan' => 'bg-amber-50 text-amber-700 border-amber-200',
                                                'draft_awal' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
                                                'draft_akhir' => 'bg-purple-50 text-purple-700 border-purple-200',
                                                'signed_mou' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                                'lainnya' => 'bg-slate-100 text-slate-600 border-slate-200',
                                            ];
                                        @endphp
                                        <span class="px-2 py-0.5 rounded-md text-[10px] font-semibold border {{ $catColors[$doc->category] ?? 'bg-slate-100 text-slate-600' }}">
                                            {{ $doc->category_name }}
                                        </span>
                                    </div>
                                    <div class="flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-slate-400 mt-1">
                                        <span class="font-medium text-slate-600 break-all" title="{{ $doc->file_name }}">{{ $doc->file_name }}</span>
                                        <span>•</span>
                                        <span>{{ $doc->formattedFileSize() }}</span>
                                        <span>•</span>
                                        <span>Diunggah {{ $doc->created_at->translatedFormat('d M Y H:i') }} ({{ $doc->created_at->diffForHumans() }})</span>
                                        @if($doc->uploader)
                                            <span>•</span>
                                            <span>oleh <strong class="text-slate-600">{{ $doc->uploader->name }}</strong></span>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-2 shrink-0 self-end sm:self-center">
                                @if($doc->isPdf())
                                    <button type="button" 
                                            @click="openPdfViewer('{{ addslashes($doc->title) }}', '{{ $doc->version }}', '{{ addslashes($doc->category_name) }}', '{{ $doc->formattedFileSize() }}', '{{ route('agreements.documents.preview', [$agreement, $doc]) }}', '{{ route('agreements.documents.download', [$agreement, $doc]) }}')"
                                            class="px-3 py-1.5 rounded-xl bg-teal-50 hover:bg-teal-100 text-teal-700 font-bold text-xs flex items-center gap-1.5 transition-colors border border-teal-200/80 whitespace-nowrap cursor-pointer">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                                        <span>Pratinjau PDF</span>
                                    </button>
                                @endif

                                <a href="{{ route('agreements.documents.download', [$agreement, $doc]) }}" 
                                   class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs flex items-center gap-1.5 transition-colors border border-slate-200 whitespace-nowrap"
                                   title="Unduh berkas ke perangkat">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                                    <span>Unduh</span>
                                </a>

                                @can('deleteDocument', [$agreement, $doc])
                                    <form method="POST" action="{{ route('agreements.documents.destroy', [$agreement, $doc]) }}"
                                          onsubmit="return confirm('Apakah Anda yakin ingin menghapus berkas \'{{ addslashes($doc->title) }}\' (v{{ $doc->version }})?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="p-1.5 rounded-xl text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition-colors cursor-pointer" title="Hapus berkas">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                        </button>
                                    </form>
                                @endcan
                            </div>
                        </div>
                    @empty
                        <div class="py-12 text-center text-xs text-slate-400">Belum ada dokumen yang diunggah ke MoU ini. Klik "Unggah Dokumen Baru" untuk menambahkan berkas.</div>
                    @endforelse
                </div>
            </div>

            <!-- Tab: PKS Turunan (Fase 2) -->
            <div x-show="activeTab === 'pks'" class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/80 shadow-xs space-y-6">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-slate-100">
                    <div>
                        <h4 class="font-bold text-base text-slate-900">Perjanjian Kerja Sama (PKS) Teknis Turunan</h4>
                        <p class="text-xs text-slate-500">PKS operasional teknis turunan dari MoU induk {{ $agreement->reference_no }}</p>
                    </div>

                    <button @click="pksModalOpen = true" class="px-4 py-2 rounded-xl bg-teal-700 hover:bg-teal-800 text-white font-bold text-xs shadow-xs flex items-center gap-1.5 transition-colors self-start sm:self-auto">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                        <span>Tambah PKS Baru</span>
                    </button>
                </div>

                <div class="space-y-3">
                    @forelse($agreement->pks as $pksItem)
                        <div class="p-4 rounded-2xl bg-slate-50/70 border border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-4 min-w-0 hover:border-slate-300 transition-colors">
                            <div class="space-y-1 min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-mono text-xs font-bold text-teal-800 bg-teal-50 border border-teal-200 px-2 py-0.5 rounded-md">
                                        {{ $pksItem->pks_number }}
                                    </span>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold border {{ $pksItem->status_badge_class }}">
                                        {{ $pksItem->status_label }}
                                    </span>
                                </div>
                                <h5 class="text-sm font-bold text-slate-900 break-words">{{ $pksItem->title }}</h5>
                                <div class="flex flex-wrap items-center gap-2 text-xs text-slate-500">
                                    <span>Unit: <strong>{{ $pksItem->department ? $pksItem->department->name : '-' }}</strong></span>
                                    <span>•</span>
                                    <span>Masa: {{ $pksItem->start_date->format('d/m/Y') }} s/d {{ $pksItem->end_date->format('d/m/Y') }}</span>
                                    @if($pksItem->contract_value)
                                        <span>•</span>
                                        <span class="font-semibold text-slate-700 font-mono">{{ $pksItem->formattedContractValue() }}</span>
                                    @endif
                                </div>
                            </div>

                            <div class="flex items-center gap-2 shrink-0 self-end sm:self-center">
                                @if($pksItem->hasFile())
                                    <a href="{{ route('pks.download', $pksItem) }}" class="px-3 py-1.5 rounded-xl bg-teal-50 text-teal-700 hover:bg-teal-100 font-bold text-xs border border-teal-200 flex items-center gap-1" title="Unduh Berkas PKS">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                                        <span>Unduh Berkas</span>
                                    </a>
                                @endif

                                <form method="POST" action="{{ route('pks.destroy', $pksItem) }}" onsubmit="return confirm('Hapus PKS {{ addslashes($pksItem->pks_number) }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="p-1.5 rounded-xl text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition" title="Hapus PKS">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                    </button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <div class="py-10 text-center text-xs text-slate-400">Belum ada Perjanjian Kerja Sama (PKS) teknis turunan untuk MoU ini. Klik "Tambah PKS Baru" untuk menambahkan.</div>
                    @endforelse
                </div>
            </div>

            <!-- Tab: Evaluasi Kinerja (Fase 2) -->
            <div x-show="activeTab === 'evaluations'" class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/80 shadow-xs space-y-6">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-slate-100">
                    <div>
                        <h4 class="font-bold text-base text-slate-900">Evaluasi Kepuasan & Kinerja Kerja Sama</h4>
                        <p class="text-xs text-slate-500">Penilaian kepatuhan, mutu layanan, dan rekomendasi perpanjangan berkala</p>
                    </div>

                    <button @click="evalModalOpen = true" class="px-4 py-2 rounded-xl bg-teal-700 hover:bg-teal-800 text-white font-bold text-xs shadow-xs flex items-center gap-1.5 transition-colors self-start sm:self-auto">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                        <span>Input Evaluasi Baru</span>
                    </button>
                </div>

                <!-- Latest Evaluation Score Summary (if exists) -->
                @if($latestEval = $agreement->latestEvaluation)
                    <div class="p-5 rounded-2xl bg-gradient-to-r from-slate-900 to-teal-950 text-white flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-md">
                        <div>
                            <span class="text-[11px] font-bold uppercase tracking-wider text-teal-300">Hasil Evaluasi Terakhir ({{ $latestEval->period }})</span>
                            <div class="flex items-center gap-3 mt-1">
                                <span class="text-3xl font-extrabold text-white">{{ number_format($latestEval->average_score, 2) }}</span>
                                <span class="text-xs text-slate-300">/ 5.00 Skala Mutu</span>
                                <span class="px-3 py-1 rounded-full text-xs font-bold {{ $latestEval->recommendation_badge_class }}">
                                    {{ $latestEval->recommendation_label }}
                                </span>
                            </div>
                            <p class="text-xs text-slate-300 mt-2 line-clamp-2">"{{ $latestEval->notes }}"</p>
                        </div>
                        <div class="text-right text-xs text-slate-400 shrink-0">
                            <span>Dievaluasi oleh: <strong class="text-white">{{ $latestEval->evaluator ? $latestEval->evaluator->name : 'Tim Evaluasi' }}</strong></span>
                            <span class="block mt-0.5">{{ $latestEval->evaluation_date->format('d F Y') }}</span>
                        </div>
                    </div>
                @endif

                <!-- Evaluations Timeline / List -->
                <div class="space-y-4">
                    @forelse($agreement->evaluations as $ev)
                        <div class="p-5 rounded-2xl bg-slate-50 border border-slate-200 space-y-3">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-slate-200/60 pb-3">
                                <div class="flex items-center gap-2">
                                    <span class="font-bold text-sm text-slate-900">Periode: {{ $ev->period }}</span>
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border {{ $ev->recommendation_badge_class }}">
                                        {{ $ev->recommendation_label }}
                                    </span>
                                </div>
                                <div class="flex items-center gap-3">
                                    <span class="text-xs font-bold text-teal-800 bg-teal-50 border border-teal-200 px-2 py-0.5 rounded-md">
                                        Skor Rata-Rata: {{ number_format($ev->average_score, 2) }} / 5.00
                                    </span>
                                    <form method="POST" action="{{ route('agreements.evaluations.destroy', [$agreement, $ev]) }}" onsubmit="return confirm('Hapus data evaluasi periode {{ addslashes($ev->period) }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-slate-400 hover:text-rose-600 transition" title="Hapus Evaluasi">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                        </button>
                                    </form>
                                </div>
                            </div>

                            <!-- 5 Skor Aspek Kinerja -->
                            <div class="grid grid-cols-2 sm:grid-cols-5 gap-2 text-center text-xs">
                                <div class="bg-white p-2 rounded-xl border border-slate-100">
                                    <span class="text-[10px] text-slate-400 block">Hak & Kewajiban</span>
                                    <strong class="text-slate-800 text-sm">{{ $ev->score_rights_obligations }} / 5</strong>
                                </div>
                                <div class="bg-white p-2 rounded-xl border border-slate-100">
                                    <span class="text-[10px] text-slate-400 block">Ketepatan Waktu</span>
                                    <strong class="text-slate-800 text-sm">{{ $ev->score_timeliness }} / 5</strong>
                                </div>
                                <div class="bg-white p-2 rounded-xl border border-slate-100">
                                    <span class="text-[10px] text-slate-400 block">Komunikasi</span>
                                    <strong class="text-slate-800 text-sm">{{ $ev->score_communication }} / 5</strong>
                                </div>
                                <div class="bg-white p-2 rounded-xl border border-slate-100">
                                    <span class="text-[10px] text-slate-400 block">Kepatuhan RS</span>
                                    <strong class="text-slate-800 text-sm">{{ $ev->score_compliance }} / 5</strong>
                                </div>
                                <div class="bg-white p-2 rounded-xl border border-slate-100 col-span-2 sm:col-span-1">
                                    <span class="text-[10px] text-slate-400 block">Dampak Mutu</span>
                                    <strong class="text-slate-800 text-sm">{{ $ev->score_service_impact }} / 5</strong>
                                </div>
                            </div>

                            <div class="text-xs text-slate-700 bg-white p-3 rounded-xl border border-slate-100 space-y-1">
                                <p><strong>Catatan Hasil Evaluasi:</strong> {{ $ev->notes }}</p>
                                @if($ev->action_plan)
                                    <p class="text-teal-800"><strong>Rencana Tindak Lanjut:</strong> {{ $ev->action_plan }}</p>
                                @endif
                            </div>

                            <div class="text-[11px] text-slate-400">
                                Evaluator: {{ $ev->evaluator ? $ev->evaluator->name : '-' }} · Tanggal: {{ $ev->evaluation_date->format('d/m/Y') }}
                            </div>
                        </div>
                    @empty
                        <div class="py-10 text-center text-xs text-slate-400">Belum ada catatan evaluasi berkala untuk MoU ini. Lakukan evaluasi sebelum mengajukan perpanjangan kerja sama.</div>
                    @endforelse
                </div>
            </div>

            <!-- Tab 4: Diskusi Internal -->
            <div x-show="activeTab === 'comments'" class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/80 shadow-xs space-y-5">
                <h4 class="font-bold text-base text-slate-900 pb-3 border-b border-slate-100">Diskusi Internal RSD</h4>

                <!-- Comments List -->
                <div class="space-y-4 max-h-96 overflow-y-auto pr-1">
                    @forelse($agreement->comments as $c)
                        <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100 text-xs space-y-1.5">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-slate-800">{{ $c->user ? $c->user->name : 'Staf' }} ({{ $c->user ? ucfirst($c->user->role) : '' }})</span>
                                <span class="text-slate-400 text-[11px]">{{ $c->created_at->diffForHumans() }}</span>
                            </div>
                            <p class="text-slate-700 leading-relaxed">{{ $c->comment_text }}</p>
                        </div>
                    @empty
                        <div class="py-8 text-center text-xs text-slate-400">Belum ada diskusi internal untuk MoU ini.</div>
                    @endforelse
                </div>

                <!-- Comment Input -->
                <form method="POST" action="{{ route('agreements.comments.store', $agreement) }}" class="pt-4 border-t border-slate-100 space-y-3">
                    @csrf
                    <textarea name="comment_text" rows="2" required placeholder="Tulis catatan atau pesan koordinasi antar peran..."
                              class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-teal-600 focus:outline-hidden"></textarea>
                    <div class="flex justify-end">
                        <button type="submit" class="px-5 py-2 rounded-xl bg-teal-700 hover:bg-teal-800 text-white text-xs font-bold transition-colors">
                            Kirim Catatan
                        </button>
                    </div>
                </form>
            </div>

            <!-- Tab 5: Riwayat Tahap -->
            <div x-show="activeTab === 'logs'" class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/80 shadow-xs space-y-4">
                <h4 class="font-bold text-base text-slate-900 pb-3 border-b border-slate-100">Linimasa Perubahan Tahapan</h4>

                <div class="relative pl-6 space-y-6 before:absolute before:left-2 before:top-2 before:bottom-2 before:w-0.5 before:bg-slate-200">
                    @foreach($agreement->stageLogs as $log)
                        <div class="relative">
                            <div class="absolute -left-6 top-1 w-3 h-3 rounded-full bg-teal-600 ring-4 ring-white"></div>
                            <div class="text-xs">
                                <div class="flex items-center gap-2">
                                    <span class="font-bold text-slate-900">
                                        {{ ucfirst($log->action) }}: Tahap {{ $log->from_stage }} &rarr; Tahap {{ $log->to_stage }}
                                    </span>
                                    <span class="text-slate-400">• {{ $log->created_at->translatedFormat('d M Y H:i') }}</span>
                                </div>
                                <p class="text-slate-500 mt-0.5">Pelaku: <strong class="text-slate-700">{{ $log->actor ? $log->actor->name : 'Sistem' }}</strong></p>
                                @if($log->notes)
                                    <p class="mt-1 p-2 rounded-lg bg-slate-50 border border-slate-100 text-slate-600 text-[11px] italic">
                                        "{{ $log->notes }}"
                                    </p>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- RIGHT 1 COL: GATE ACTIONS PANEL -->
        <div class="min-w-0 space-y-6">
            <!-- Stage Status & Gate Card -->
            <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-xs space-y-5">
                <div>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Tahap Berjalan Saat Ini</span>
                    <h4 class="text-lg font-extrabold text-teal-800 mt-0.5">
                        {{ $agreement->stage_name }}
                    </h4>
                    <p class="text-xs text-slate-500 mt-1">
                        Telah berjalan selama <strong class="text-slate-800">{{ $agreement->daysInCurrentStage() }} hari</strong> di tahap ini.
                    </p>
                </div>

                <!-- Gate Status Evaluation -->
                <div class="p-4 rounded-2xl border {{ $gate['can_advance'] ? 'bg-emerald-50 border-emerald-200 text-emerald-900' : 'bg-rose-50 border-rose-200 text-rose-900' }}">
                    <div class="flex items-center gap-2 font-bold text-xs">
                        @if($gate['can_advance'])
                            <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                            <span>Syarat Lolos Gate Terpenuhi</span>
                        @else
                            <svg class="w-4 h-4 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                            <span>Hambatan Gate Terdeteksi</span>
                        @endif
                    </div>

                    @if(!$gate['can_advance'])
                        <ul class="mt-2 space-y-1 text-xs text-rose-800 list-disc list-inside">
                            @foreach($gate['blockers'] as $blocker)
                                <li>{{ $blocker }}</li>
                            @endforeach
                        </ul>
                    @else
                        <p class="text-xs text-emerald-700 mt-1">Seluruh persyaratan wajib untuk melangkah ke tahap berikutnya telah lengkap.</p>
                    @endif
                </div>

                <!-- Action Buttons Depending on Stage -->
                @if($agreement->status !== 'batal')
                    <div class="space-y-3 pt-2">
                        <!-- Advance Button (Tahap 1..4) -->
                        @if((int) $agreement->stage < 5)
                            <form method="POST" action="{{ route('agreements.advance', $agreement) }}">
                                @csrf
                                <button type="submit" 
                                        {{ !$gate['can_advance'] ? 'disabled' : '' }}
                                        class="w-full py-3 px-4 rounded-xl font-bold text-xs flex items-center justify-center gap-2 shadow-xs transition-all
                                               {{ $gate['can_advance'] ? 'bg-teal-700 hover:bg-teal-800 text-white cursor-pointer active:scale-98' : 'bg-slate-200 text-slate-400 cursor-not-allowed' }}">
                                    <span>Lanjut ke Tahap Berikutnya</span>
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
                                </button>
                            </form>
                        @elseif($agreement->stage === '5')
                            <!-- Stage 5: Selesaikan Tanda Tangan -->
                            <button @click="completeModalOpen = true" 
                                     class="w-full py-3 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs flex items-center justify-center gap-2 shadow-xs transition-colors cursor-pointer">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                <span>Input Penyelesaian Tanda Tangan</span>
                            </button>
                        @elseif($agreement->stage === '6' || in_array($agreement->status, ['aktif', 'kedaluwarsa', 'proses']))
                            @if($agreement->hasActiveRenewal())
                                @php $activeRen = $agreement->activeRenewal(); @endphp
                                <div class="p-4 rounded-2xl bg-amber-50/80 border border-amber-200/90 text-xs space-y-2.5">
                                    <div class="flex items-center gap-1.5 text-amber-950 font-bold">
                                        <span class="w-2 h-2 rounded-full bg-amber-500 animate-pulse"></span>
                                        <span>Sedang Dalam Proses Perpanjangan</span>
                                    </div>
                                    <p class="text-[11px] text-amber-800 leading-relaxed">
                                        MoU ini sedang dalam proses perpanjangan resmi dengan nomor registrasi 
                                        <a href="{{ route('agreements.show', $activeRen) }}" class="font-bold underline text-amber-950 hover:text-amber-700 font-mono">{{ $activeRen->reference_no }}</a> 
                                        ({{ $activeRen->stage_name }}). Status MoU ini adalah Sedang Diproses dan tidak dapat diajukan perpanjangan ganda.
                                    </p>
                                    <a href="{{ route('agreements.show', $activeRen) }}" 
                                       class="w-full py-2.5 px-3 rounded-xl bg-amber-600 hover:bg-amber-700 text-white font-bold text-xs flex items-center justify-center gap-2 shadow-xs transition-colors">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path></svg>
                                        <span>Buka Usulan Perpanjangan (Tahap {{ $activeRen->stage }})</span>
                                    </a>
                                </div>
                            @else
                                <!-- Stage 6: Selesai / Aktif -> Perpanjangan -->
                                <div class="p-3.5 rounded-2xl bg-emerald-50/70 border border-emerald-200/80 text-xs space-y-1">
                                    <p class="font-bold text-emerald-950 flex items-center gap-1.5">
                                        <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                                        <span>MoU Resmi Aktif & Berjalan</span>
                                    </p>
                                    <p class="text-[11px] text-emerald-700">Dokumen telah sah berkekuatan hukum. Sistem otomatis memantau masa berlaku dan notifikasi.</p>
                                </div>

                                @can('create', App\Models\Agreement::class)
                                    <form method="POST" action="{{ route('agreements.renew', $agreement) }}"
                                          onsubmit="return confirm('Ajukan proses perpanjangan kerja sama untuk MoU ini? Sistem akan membuat draf kerja sama baru yang tertaut dan langsung memulai di Tahap 2.')">
                                        @csrf
                                        <button type="submit" 
                                                class="w-full py-3 px-4 rounded-xl bg-purple-700 hover:bg-purple-800 text-white font-bold text-xs flex items-center justify-center gap-2 shadow-xs transition-colors cursor-pointer">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path></svg>
                                            <span>Ajukan Perpanjangan Kerja Sama</span>
                                        </button>
                                    </form>
                                @endcan
                            @endif
                        @endif

                        <!-- Rollback Button (Tahap 2..5) -->
                        @if((int) $agreement->stage > 1 && (int) $agreement->stage <= 5)
                            <button @click="rollbackModalOpen = true" 
                                    class="w-full py-2.5 px-4 rounded-xl border border-slate-200 hover:bg-slate-50 text-slate-700 font-bold text-xs flex items-center justify-center gap-2 transition-colors">
                                <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                                <span>Kembalikan ke Tahap Sebelumnya</span>
                            </button>
                        @endif

                        <!-- Cancel MoU Button -->
                        <button @click="cancelModalOpen = true" 
                                class="w-full py-2 px-4 rounded-xl text-rose-600 hover:bg-rose-50 font-bold text-xs transition-colors">
                            Batalkan Usulan MoU Ini
                        </button>
                    </div>
                @else
                    <!-- Reopen Button if Cancelled -->
                    <form method="POST" action="{{ route('agreements.reopen', $agreement) }}">
                        @csrf
                        <button type="submit" class="w-full py-3 px-4 rounded-xl bg-teal-700 hover:bg-teal-800 text-white font-bold text-xs flex items-center justify-center gap-2 transition-colors">
                            <span>Buka Kembali MoU</span>
                        </button>
                    </form>
                @endif
            </div>

            <!-- Dedicated Legal Document Status Card -->
            <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-xs space-y-3">
                <div class="flex items-center justify-between">
                    <h5 class="text-xs font-bold uppercase tracking-wider text-slate-400">Legalitas Naskah Final</h5>
                    @if($finalDoc)
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 flex items-center gap-1">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                            <span>Sah (PDF Ada)</span>
                        </span>
                    @else
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200 flex items-center gap-1">
                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                            <span>Belum Ada PDF</span>
                        </span>
                    @endif
                </div>

                @if($finalDoc)
                    <div class="p-3 rounded-2xl bg-slate-50 border border-slate-100 space-y-2">
                        <div class="flex items-center gap-2 text-xs min-w-0">
                            <div class="w-6 h-6 rounded-lg bg-emerald-100 text-emerald-800 border border-emerald-200 flex items-center justify-center font-black text-[9px] shrink-0">
                                PDF
                            </div>
                            <span class="font-bold text-slate-800 truncate min-w-0" title="{{ $finalDoc->file_name }}">{{ $finalDoc->file_name }}</span>
                        </div>
                        <div class="flex items-center justify-between text-[11px] text-slate-400">
                            <span>v{{ $finalDoc->version }} · {{ $finalDoc->formattedFileSize() }}</span>
                            <div class="flex items-center gap-2">
                                <button type="button" 
                                        @click="openPdfViewer('{{ addslashes($finalDoc->title) }}', '{{ $finalDoc->version }}', '{{ addslashes($finalDoc->category_name) }}', '{{ $finalDoc->formattedFileSize() }}', '{{ route('agreements.documents.preview', [$agreement, $finalDoc]) }}', '{{ route('agreements.documents.download', [$agreement, $finalDoc]) }}')"
                                        class="text-teal-700 hover:text-teal-800 font-bold cursor-pointer">
                                    Pratinjau
                                </button>
                                <span>•</span>
                                <a href="{{ route('agreements.documents.download', [$agreement, $finalDoc]) }}" 
                                   class="text-slate-600 hover:text-slate-900 font-bold">
                                    Unduh
                                </a>
                            </div>
                        </div>
                    </div>
                @else
                    <p class="text-xs text-slate-500">Pindaian naskah asli bertanda tangan belum tersimpan di arsip digital.</p>
                @endif

                @can('uploadDocument', [$agreement, 'signed_mou'])
                    <button type="button" @click="signedUploadModalOpen = true" 
                            class="w-full py-2.5 px-3 rounded-xl border border-slate-200 hover:border-teal-500 hover:bg-teal-50/50 text-teal-800 font-bold text-xs flex items-center justify-center gap-1.5 transition-colors cursor-pointer">
                        <svg class="w-4 h-4 text-teal-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path>
                        </svg>
                        <span>{{ $finalDoc ? 'Unggah Pembaruan Naskah' : 'Unggah Naskah Final (PDF)' }}</span>
                    </button>
                @endcan
            </div>

            <!-- PIC & Hospital Contacts -->
            <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-xs space-y-3">
                <h5 class="text-xs font-bold uppercase tracking-wider text-slate-400">Penanggung Jawab (PIC)</h5>
                <p class="text-sm font-bold text-slate-800">{{ $agreement->pic?->name ?? ($agreement->creator?->name ?? 'Humas RSD') }}</p>
                <p class="text-xs text-slate-500">{{ $agreement->pic ? 'Penanggung Jawab (PIC)' : 'Inisiator Berkas Kerja Sama' }}</p>
            </div>

            @if($agreement->official_no || $agreement->partner_official_no)
            <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-xs space-y-3">
                <h5 class="text-xs font-bold uppercase tracking-wider text-slate-400">Nomor Resmi Dokumen</h5>
                <div class="space-y-2">
                    @if($agreement->official_no)
                        <div class="p-2.5 rounded-xl bg-teal-50/60 border border-teal-100">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-teal-700 block">No. Resmi RSD Sidawangi</span>
                            <span class="text-xs font-mono font-bold text-teal-900 mt-0.5 block">{{ $agreement->official_no }}</span>
                        </div>
                    @endif
                    @if($agreement->partner_official_no)
                        <div class="p-2.5 rounded-xl bg-indigo-50/60 border border-indigo-100">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-indigo-700 block">No. Resmi MoU Mitra</span>
                            <span class="text-xs font-mono font-bold text-indigo-900 mt-0.5 block">{{ $agreement->partner_official_no }}</span>
                        </div>
                    @endif
                </div>
            </div>
            @endif
        </div>
    </div>

    <!-- MODAL: KEMBALIKAN TAHAP (ROLLBACK DENGAN CATATAN WAJIB) -->
    <div x-show="rollbackModalOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
        <div @click.outside="rollbackModalOpen = false" class="bg-white rounded-3xl shadow-2xl border border-slate-100 max-w-md w-full p-6 space-y-4">
            <h4 class="font-bold text-base text-slate-900">Kembalikan ke Tahap Sebelumnya</h4>
            <p class="text-xs text-slate-500">Sesuai SOP rumah sakit, Anda wajib mencantumkan catatan alasan revisi/pengembalian tahap.</p>

            <form method="POST" action="{{ route('agreements.rollback', $agreement) }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">Catatan Alasan Pengembalian <span class="text-rose-500">*</span></label>
                    <textarea name="reason" rows="3" required placeholder="Contoh: Berkas akreditasi perlu diperbarui dengan versi terbaru dari dekanat..."
                              class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-teal-600 focus:outline-hidden"></textarea>
                </div>

                <div class="flex items-center justify-end gap-3 pt-2">
                    <button type="button" @click="rollbackModalOpen = false" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 text-xs font-bold hover:bg-slate-50">
                        Batal
                    </button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold shadow-xs">
                        Konfirmasi Pengembalian
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL: BATALKAN MOU (DENGAN ALASAN) -->
    <div x-show="cancelModalOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
        <div @click.outside="cancelModalOpen = false" class="bg-white rounded-3xl shadow-2xl border border-slate-100 max-w-md w-full p-6 space-y-4">
            <h4 class="font-bold text-base text-rose-700">Batalkan Usulan Kerja Sama</h4>
            <p class="text-xs text-slate-500">Tindakan ini akan menghentikan proses kerja sama. Berikan alasan pembatalan resmi:</p>

            <form method="POST" action="{{ route('agreements.cancel', $agreement) }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">Alasan Pembatalan <span class="text-rose-500">*</span></label>
                    <textarea name="cancel_reason" rows="3" required placeholder="Contoh: Pihak mitra membatalkan pengajuan stase karena keterbatasan kuota..."
                              class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-teal-600 focus:outline-hidden"></textarea>
                </div>

                <div class="flex items-center justify-end gap-3 pt-2">
                    <button type="button" @click="cancelModalOpen = false" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 text-xs font-bold hover:bg-slate-50">
                        Kembali
                    </button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold shadow-xs">
                        Batalkan MoU
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL: FORM PENYELESAIAN TANDA TANGAN (TAHAP 5 -> 6) -->
    <div x-show="completeModalOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
        <div @click.outside="completeModalOpen = false" class="bg-white rounded-3xl shadow-2xl border border-slate-100 max-w-lg w-full p-6 space-y-4">
            <div class="border-b border-slate-100 pb-3">
                <h4 class="font-bold text-base text-slate-900">Formulir Penyelesaian Tanda Tangan (MoU Aktif)</h4>
                <p class="text-xs text-slate-500">Lengkapi nomor resmi, masa berlaku, dan unggah scan asli dokumen bertanda tangan.</p>
            </div>

            <form method="POST" action="{{ route('agreements.complete', $agreement) }}" enctype="multipart/form-data" class="space-y-4">
                @csrf

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">No. Resmi RSD Sidawangi <span class="text-rose-500">*</span></label>
                        <input type="text" name="official_no" required placeholder="Contoh: 045/MoU/RSD/2026"
                               value="{{ old('official_no', $agreement->official_no) }}"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-teal-600 focus:outline-hidden">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">No. Resmi MoU Mitra <span class="text-slate-400 font-normal text-[11px]">(Pihak Ke-2)</span></label>
                        <input type="text" name="partner_official_no" placeholder="Contoh: 112/DIR/MITRA/2026"
                               value="{{ old('partner_official_no', $agreement->partner_official_no) }}"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-teal-600 focus:outline-hidden">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">Tanggal Tanda Tangan <span class="text-rose-500">*</span></label>
                        <input type="date" name="signed_date" value="{{ date('Y-m-d') }}" required
                               class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-sm focus:border-teal-600 focus:outline-hidden">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">Tanggal Mulai Berlaku <span class="text-rose-500">*</span></label>
                        <input type="date" name="start_date" value="{{ date('Y-m-d') }}" required
                               class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-sm focus:border-teal-600 focus:outline-hidden">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        @php $selectedDuration = (int) old('planned_duration_months', $agreement->planned_duration_months ?: 24); @endphp
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">Durasi Kerja Sama</label>
                        <select name="planned_duration_months" class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-sm focus:border-teal-600 focus:outline-hidden">
                            <option value="12" @selected($selectedDuration === 12)>12 Bulan (1 Tahun)</option>
                            <option value="24" @selected($selectedDuration === 24)>24 Bulan (2 Tahun)</option>
                            <option value="36" @selected($selectedDuration === 36)>36 Bulan (3 Tahun)</option>
                            <option value="48" @selected($selectedDuration === 48)>48 Bulan (4 Tahun)</option>
                            <option value="60" @selected($selectedDuration === 60)>60 Bulan (5 Tahun)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">Tanggal Berakhir Pasti</label>
                        <input type="date" name="end_date"
                               class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-sm focus:border-teal-600 focus:outline-hidden">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">Pindaian Dokumen Asli Bertanda Tangan (PDF) <span class="text-rose-500">*</span></label>
                    <input type="file" name="signed_file" accept=".pdf" required
                           class="w-full text-xs text-slate-500 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-teal-50 file:text-teal-700 hover:file:bg-teal-100">
                    <span class="text-[11px] text-slate-400 mt-1 block">Wajib format PDF asli (maksimal 10 MB).</span>
                </div>

                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="is_auto_renewal" value="1" class="w-4 h-4 rounded-sm text-teal-600 border-slate-300">
                        <span class="text-xs font-bold text-slate-800">MoU Memiliki Klausul Perpanjangan Otomatis (Auto-Renewal)</span>
                    </label>
                    <p class="text-[11px] text-slate-500">Jika aktif, pengingat akan bergeser memantau masa sanggah (*Notice Period* 30 hari).</p>
                </div>

                <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-100">
                    <button type="button" @click="completeModalOpen = false" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 text-xs font-bold hover:bg-slate-50">
                        Batal
                    </button>
                    <button type="submit" class="px-6 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs">
                        Aktifkan MoU Resmi
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL: UNGGAH DOKUMEN BERKATEGORI -->
    <div x-show="uploadModalOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
        <div @click.outside="uploadModalOpen = false" class="bg-white rounded-3xl shadow-2xl border border-slate-100 max-w-md w-full p-6 space-y-4">
            <h4 class="font-bold text-base text-slate-900">Unggah Dokumen Perjanjian</h4>

            <form method="POST" action="{{ route('agreements.documents.upload', $agreement) }}" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">Kategori Dokumen</label>
                    <select name="category" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-teal-600 focus:outline-hidden">
                        <option value="persyaratan">Dokumen Persyaratan Mitra</option>
                        <option value="draft_awal" {{ $agreement->stage === '3' ? 'selected' : '' }}>Draf Awal (Hasil Telaah Hukum)</option>
                        <option value="draft_akhir" {{ $agreement->stage === '4' ? 'selected' : '' }}>Draf Akhir (Siap Tanda Tangan)</option>
                        <option value="signed_mou">Dokumen TTD Resmi</option>
                        <option value="lainnya">Dokumen Pendukung Lainnya</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">Nama / Judul Dokumen</label>
                    <input type="text" name="title" required placeholder="Contoh: Draf Perjanjian Klinis Versi Bagian Hukum.pdf"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-teal-600 focus:outline-hidden">
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">Pilih Berkas (PDF / DOCX)</label>
                    <input type="file" name="file" accept=".pdf,.docx" required
                           class="w-full text-xs text-slate-500 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-teal-50 file:text-teal-700 hover:file:bg-teal-100">
                </div>

                <div class="flex items-center justify-end gap-3 pt-2">
                    <button type="button" @click="uploadModalOpen = false" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 text-xs font-bold hover:bg-slate-50">
                        Batal
                    </button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-teal-700 hover:bg-teal-800 text-white text-xs font-bold shadow-xs">
                        Unggah Berkas
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL: UNGGAH NASKAH RESMI FINAL BERTANDA TANGAN (SAH BERKEKUATAN HUKUM) -->
    <div x-show="signedUploadModalOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
        <div @click.outside="signedUploadModalOpen = false" class="bg-white rounded-3xl shadow-2xl border border-slate-100 max-w-lg w-full p-6 sm:p-7 space-y-5">
            <div class="flex items-center justify-between border-b border-slate-100 pb-4">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-2xl bg-emerald-50 text-emerald-700 border border-emerald-200 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path>
                        </svg>
                    </div>
                    <div>
                        <h4 class="font-black text-base text-slate-900">Unggah Naskah MoU Final Sah</h4>
                        <p class="text-xs text-slate-500">Pindaian asli bertanda tangan & stempel kedua belah pihak</p>
                    </div>
                </div>
                <button type="button" @click="signedUploadModalOpen = false" class="text-slate-400 hover:text-slate-600 p-1.5 rounded-xl hover:bg-slate-100 transition-colors">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>

            <form method="POST" action="{{ route('agreements.signed-document.upload', $agreement) }}" enctype="multipart/form-data" class="space-y-4">
                @csrf

                <!-- Berkas File Input -->
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                        Berkas Naskah Scan PDF Asli <span class="text-rose-500">*</span>
                    </label>
                    <div class="p-4 rounded-2xl border-2 border-dashed border-emerald-300 bg-emerald-50/40 text-center hover:bg-emerald-50 transition-colors">
                        <input type="file" name="signed_file" accept=".pdf" required
                               class="w-full text-xs text-slate-500 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-emerald-600 file:text-white hover:file:bg-emerald-700 cursor-pointer">
                        <p class="text-[11px] text-emerald-800/90 mt-2 font-medium">Hanya format PDF resmi (maksimal 20 MB). Pastikan seluruh halaman dan lembar pengesahan terbaca jelas.</p>
                    </div>
                </div>

                <!-- Judul Dokumen -->
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
                        Judul Dokumen / Keterangan Berkas
                    </label>
                    <input type="text" name="title" 
                           placeholder="Contoh: Naskah Resmi MoU Final Bertanda Tangan (Kedua Belah Pihak).pdf"
                           value="{{ old('title', 'Naskah Resmi MoU Final Bertanda Tangan (Kedua Belah Pihak)') }}"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-teal-600 focus:outline-hidden">
                </div>

                <!-- Nomor Resmi & Tanggal TTD -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
                            No. Resmi RSD Sidawangi
                        </label>
                        <input type="text" name="official_no" 
                               placeholder="Contoh: 045/MoU/RSD/2026"
                               value="{{ old('official_no', $agreement->official_no) }}"
                               class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-sm focus:border-teal-600 focus:outline-hidden">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
                            No. Resmi MoU Mitra
                        </label>
                        <input type="text" name="partner_official_no" 
                               placeholder="Contoh: 112/DIR/MITRA/2026"
                               value="{{ old('partner_official_no', $agreement->partner_official_no) }}"
                               class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-sm focus:border-teal-600 focus:outline-hidden">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
                        Tanggal Penandatanganan
                    </label>
                    <input type="date" name="signed_date" 
                           value="{{ old('signed_date', $agreement->signed_date ? $agreement->signed_date->format('Y-m-d') : date('Y-m-d')) }}"
                           class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-sm focus:border-teal-600 focus:outline-hidden">
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
                        Catatan Pengesahan / Lemari Arsip <span class="text-slate-400 font-normal text-[11px]">(Opsional)</span>
                    </label>
                    <textarea name="notes" rows="2" placeholder="Contoh: Dokumen asli fisik rangkap 2 tersimpan di lemari arsip Bagian Hukum RSD Sidawangi..."
                              class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-sm focus:border-teal-600 focus:outline-hidden"></textarea>
                </div>

                <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-100">
                    <button type="button" @click="signedUploadModalOpen = false" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 text-xs font-bold hover:bg-slate-50 cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" class="px-6 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs flex items-center gap-1.5 transition-colors cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                        <span>Simpan & Verifikasi Berkas Final</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL: TAMBAH PKS BARU (FASE 2) -->
    <div x-show="pksModalOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
        <div @click.outside="pksModalOpen = false" class="bg-white rounded-3xl max-w-xl w-full p-6 sm:p-8 space-y-5 border border-slate-200 shadow-xl max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <h4 class="font-extrabold text-base text-slate-900 flex items-center gap-2">
                    <svg class="w-5 h-5 text-teal-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                    <span>Tambah PKS Teknis Baru</span>
                </h4>
                <button type="button" @click="pksModalOpen = false" class="text-slate-400 hover:text-slate-600 text-lg font-bold">✕</button>
            </div>

            <form method="POST" action="{{ route('agreements.pks.store', $agreement) }}" enctype="multipart/form-data" class="space-y-4">
                @csrf

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">Nomor Resmi PKS <span class="text-rose-500">*</span></label>
                        <input type="text" name="pks_number" required placeholder="Contoh: PKS/RSD-SDW/2026/001"
                               class="w-full text-xs rounded-xl border border-slate-300 focus:border-teal-500 focus:ring-teal-500 p-2.5">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">Status PKS <span class="text-rose-500">*</span></label>
                        <select name="status" required class="w-full text-xs rounded-xl border border-slate-300 focus:border-teal-500 focus:ring-teal-500 p-2.5 bg-white">
                            <option value="aktif" selected>Aktif Berjalan</option>
                            <option value="draft">Draft</option>
                            <option value="selesai">Selesai</option>
                            <option value="batal">Dibatalkan</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">Judul Perjanjian Teknis <span class="text-rose-500">*</span></label>
                    <input type="text" name="title" required placeholder="Contoh: Perjanjian Kerja Sama Teknis Pelaksanaan Magang Profesi Dokter"
                           class="w-full text-xs rounded-xl border border-slate-300 focus:border-teal-500 focus:ring-teal-500 p-2.5">
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">Ruang Lingkup Teknis</label>
                    <textarea name="scope_of_work" rows="2" placeholder="Uraian ringkas ruang lingkup teknis kerja sama..."
                              class="w-full text-xs rounded-xl border border-slate-300 focus:border-teal-500 focus:ring-teal-500 p-2.5"></textarea>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">Unit Pelaksana Teknis</label>
                        <select name="department_id" class="w-full text-xs rounded-xl border border-slate-300 focus:border-teal-500 focus:ring-teal-500 p-2.5 bg-white">
                            @foreach($departments as $dept)
                                <option value="{{ $dept->id }}" {{ $dept->id === $agreement->department_id ? 'selected' : '' }}>{{ $dept->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">Nilai Kontrak (Rp)</label>
                        <input type="number" name="contract_value" step="0.01" min="0" placeholder="Contoh: 50000000"
                               class="w-full text-xs rounded-xl border border-slate-300 focus:border-teal-500 focus:ring-teal-500 p-2.5">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">Nama PIC Teknis</label>
                        <input type="text" name="pic_name" placeholder="Nama narahubung teknis..."
                               class="w-full text-xs rounded-xl border border-slate-300 focus:border-teal-500 focus:ring-teal-500 p-2.5">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">Kontak PIC / WhatsApp</label>
                        <input type="text" name="pic_phone" placeholder="08xxxxxxxxxx"
                               class="w-full text-xs rounded-xl border border-slate-300 focus:border-teal-500 focus:ring-teal-500 p-2.5">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">Tanggal Mulai <span class="text-rose-500">*</span></label>
                        <input type="date" name="start_date" required value="{{ date('Y-m-d') }}"
                               class="w-full text-xs rounded-xl border border-slate-300 focus:border-teal-500 focus:ring-teal-500 p-2.5">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">Tanggal Berakhir <span class="text-rose-500">*</span></label>
                        <input type="date" name="end_date" required value="{{ date('Y-m-d', strtotime('+1 year')) }}"
                               class="w-full text-xs rounded-xl border border-slate-300 focus:border-teal-500 focus:ring-teal-500 p-2.5">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">Berkas Naskah PKS (PDF / DOCX, maks 10 MB)</label>
                    <input type="file" name="file" accept=".pdf,.docx"
                           class="w-full text-xs text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-teal-50 file:text-teal-700 hover:file:bg-teal-100">
                </div>

                <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-100">
                    <button type="button" @click="pksModalOpen = false" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 text-xs font-bold hover:bg-slate-50">
                        Batal
                    </button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-teal-700 hover:bg-teal-800 text-white text-xs font-bold shadow-xs">
                        Simpan PKS
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL: INPUT EVALUASI KINERJA KEMITRAAN (FASE 2) -->
    <div x-show="evalModalOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
        <div @click.outside="evalModalOpen = false" class="bg-white rounded-3xl max-w-2xl w-full p-6 sm:p-8 space-y-5 border border-slate-200 shadow-xl max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <h4 class="font-extrabold text-base text-slate-900 flex items-center gap-2">
                    <svg class="w-5 h-5 text-teal-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                    <span>Formulir Evaluasi Kepuasan & Kinerja Kemitraan</span>
                </h4>
                <button type="button" @click="evalModalOpen = false" class="text-slate-400 hover:text-slate-600 text-lg font-bold">✕</button>
            </div>

            <form method="POST" action="{{ route('agreements.evaluations.store', $agreement) }}" class="space-y-4">
                @csrf

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">Tanggal Evaluasi <span class="text-rose-500">*</span></label>
                        <input type="date" name="evaluation_date" required value="{{ date('Y-m-d') }}"
                               class="w-full text-xs rounded-xl border border-slate-300 focus:border-teal-500 focus:ring-teal-500 p-2.5">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">Periode Evaluasi <span class="text-rose-500">*</span></label>
                        <input type="text" name="period" required value="Tahunan {{ date('Y') }}" placeholder="Contoh: Tahunan 2026 atau Pra-Perpanjangan"
                               class="w-full text-xs rounded-xl border border-slate-300 focus:border-teal-500 focus:ring-teal-500 p-2.5">
                    </div>
                </div>

                <!-- 5 Aspek Penilaian Skala 1 - 5 -->
                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 space-y-3.5">
                    <p class="text-xs font-bold text-slate-800 uppercase tracking-wider">Skala Penilaian Kinerja Kemitraan (1: Sangat Buruk s/d 5: Sangat Baik)</p>
                    
                    @php
                        $aspects = [
                            ['field' => 'score_rights_obligations', 'label' => '1. Pemenuhan Hak & Kewajiban Perjanjian'],
                            ['field' => 'score_timeliness', 'label' => '2. Ketepatan Waktu Pelaksanaan / Layanan'],
                            ['field' => 'score_communication', 'label' => '3. Kualitas Komunikasi & Responsivitas Koordinasi'],
                            ['field' => 'score_compliance', 'label' => '4. Kepatuhan Standar RSD Sidawangi & Regulasi'],
                            ['field' => 'score_service_impact', 'label' => '5. Manfaat / Dampak Mutu bagi Pasien & RSD'],
                        ];
                    @endphp

                    @foreach($aspects as $asp)
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-white p-2.5 rounded-xl border border-slate-100">
                            <span class="text-xs font-semibold text-slate-700">{{ $asp['label'] }}</span>
                            <div class="flex items-center gap-3 shrink-0">
                                @for($i = 1; $i <= 5; $i++)
                                    <label class="inline-flex items-center gap-1 cursor-pointer">
                                        <input type="radio" name="{{ $asp['field'] }}" value="{{ $i }}" {{ $i === 5 ? 'checked' : '' }}
                                               class="w-4 h-4 text-teal-600 focus:ring-teal-500 border-slate-300">
                                        <span class="text-xs font-bold {{ $i >= 4 ? 'text-emerald-700' : 'text-slate-600' }}">{{ $i }}</span>
                                    </label>
                                @endfor
                            </div>
                        </div>
                    @endforeach
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">Rekomendasi Tindak Lanjut <span class="text-rose-500">*</span></label>
                    <select name="recommendation" required class="w-full text-xs rounded-xl border border-slate-300 focus:border-teal-500 focus:ring-teal-500 p-2.5 bg-white">
                        <option value="perpanjang_tanpa_catatan" selected>Sangat Direkomendasikan Perpanjang</option>
                        <option value="perpanjang_dengan_addendum">Direkomendasikan dengan Addendum / Perbaikan</option>
                        <option value="tinjau_ulang">Perlu Tinjauan Ulang Direksi</option>
                        <option value="tidak_diperpanjang">Tidak Direkomendasikan Perpanjang</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">Catatan Telaah Evaluasi & Kendala <span class="text-rose-500">*</span></label>
                    <textarea name="notes" rows="3" required placeholder="Tuliskan temuan, kinerja positif, kendala yang dihadapi selama kerja sama..."
                              class="w-full text-xs rounded-xl border border-slate-300 focus:border-teal-500 focus:ring-teal-500 p-2.5"></textarea>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">Rencana Tindak Lanjut / Perbaikan Klausul</label>
                    <textarea name="action_plan" rows="2" placeholder="Langkah perbaikan atau usulan penyesuaian klausul addendum jika ada..."
                              class="w-full text-xs rounded-xl border border-slate-300 focus:border-teal-500 focus:ring-teal-500 p-2.5"></textarea>
                </div>

                <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-100">
                    <button type="button" @click="evalModalOpen = false" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 text-xs font-bold hover:bg-slate-50">
                        Batal
                    </button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-teal-700 hover:bg-teal-800 text-white text-xs font-bold shadow-xs">
                        Simpan Evaluasi Kemitraan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL: IN-APP PDF VIEWER (TAHAP 5) -->
    <div x-show="pdfViewerOpen" x-cloak 
         @keydown.escape.window="pdfViewerOpen = false"
         class="fixed inset-0 z-50 overflow-hidden bg-slate-950/85 backdrop-blur-md flex flex-col p-2 sm:p-4 md:p-6 transition-all">
        
        <!-- Viewer Container -->
        <div @click.outside="pdfViewerOpen = false" class="bg-slate-900 rounded-3xl border border-slate-700/80 shadow-2xl flex flex-col w-full h-full overflow-hidden">
            <!-- Viewer Topbar -->
            <div class="px-5 py-3.5 bg-slate-900 border-b border-slate-800 flex items-center justify-between gap-4 shrink-0">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-9 h-9 rounded-xl bg-rose-500/20 text-rose-400 border border-rose-500/30 flex items-center justify-center font-black text-xs shrink-0">
                        PDF
                    </div>
                    <div class="min-w-0">
                        <div class="flex items-center gap-2">
                            <h3 class="text-sm font-bold text-white truncate" x-text="pdfTitle"></h3>
                            <span class="px-2 py-0.5 rounded-md text-[10px] font-mono font-bold bg-slate-800 text-slate-300 border border-slate-700" x-text="'v' + pdfVersion"></span>
                            <span class="px-2 py-0.5 rounded-md text-[10px] font-semibold bg-teal-500/20 text-teal-300 border border-teal-500/30 hidden sm:inline-block" x-text="pdfCategory"></span>
                        </div>
                        <p class="text-xs text-slate-400 truncate mt-0.5">
                            <span>RSD Sidawangi Secure Document Stream</span>
                            <span>•</span>
                            <span x-text="pdfSize"></span>
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    <!-- Buka Tab Baru -->
                    <a :href="pdfUrl" target="_blank" rel="noopener noreferrer"
                       class="px-3 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-bold flex items-center gap-1.5 transition-colors border border-slate-700"
                       title="Buka pada jendela peramban penuh">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path></svg>
                        <span class="hidden md:inline">Jendela Baru</span>
                    </a>

                    <!-- Unduh Dokumen -->
                    <a :href="pdfDownloadUrl"
                       class="px-3 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-bold flex items-center gap-1.5 transition-colors border border-slate-700"
                       title="Unduh salinan berkas asli">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                        <span class="hidden md:inline">Unduh</span>
                    </a>

                    <!-- Tombol Tutup -->
                    <button type="button" @click="pdfViewerOpen = false" 
                            class="p-2 rounded-xl bg-slate-800 hover:bg-rose-900/60 hover:text-rose-200 text-slate-400 transition-colors border border-slate-700 cursor-pointer"
                            title="Tutup penampil dokumen (Esc)">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>
            </div>

            <!-- Sub-bar bantuan cepat jika browser memblokir stream -->
            <div class="px-5 py-1.5 bg-slate-950/80 border-b border-slate-800/80 flex items-center justify-between text-[11px] text-slate-400 shrink-0">
                <span class="flex items-center gap-1.5">
                    <svg class="w-3.5 h-3.5 text-teal-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    <span>Pratinjau langsung aman (Secure PDF Stream). Tekan <strong>Esc</strong> untuk keluar.</span>
                </span>
                <span class="hidden sm:inline text-slate-500">
                    Kendala tampilan? <a :href="pdfUrl" target="_blank" rel="noopener noreferrer" class="text-teal-400 hover:underline">Buka di Tab Baru</a> atau <a :href="pdfDownloadUrl" class="text-slate-300 hover:underline">Unduh Berkas</a>
                </span>
            </div>

            <!-- PDF Viewer Content (Object + Iframe Fallback) -->
            <div class="flex-1 w-full bg-slate-950 relative overflow-hidden">
                <template x-if="pdfViewerOpen">
                    <object :data="pdfUrl + '#toolbar=1&navpanes=0&scrollbar=1'" 
                            type="application/pdf" 
                            class="w-full h-full border-0 rounded-b-3xl bg-slate-950">
                        <iframe :src="pdfUrl" 
                                class="w-full h-full border-0 rounded-b-3xl bg-slate-950" 
                                title="PDF Document Viewer">
                            <div class="p-8 text-center text-slate-300 flex flex-col items-center justify-center h-full space-y-4">
                                <div class="w-12 h-12 rounded-2xl bg-slate-800 text-teal-400 flex items-center justify-center">
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                                </div>
                                <div>
                                    <p class="font-bold text-white text-sm">Pratinjau PDF Tidak Dapat Dimuat di Dalam Bingkai</p>
                                    <p class="text-xs text-slate-400 mt-1 max-w-md">Peramban Anda mungkin membatasi penampil PDF tertanam atau ekstensi unduhan sedang aktif.</p>
                                </div>
                                <div class="flex items-center gap-3 pt-2">
                                    <a :href="pdfUrl" target="_blank" rel="noopener noreferrer" class="px-4 py-2 rounded-xl bg-teal-600 hover:bg-teal-700 text-white font-bold text-xs shadow-xs transition-colors">
                                        Buka di Tab Baru
                                    </a>
                                    <a :href="pdfDownloadUrl" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 font-bold text-xs border border-slate-700 transition-colors">
                                        Unduh Berkas Asli
                                    </a>
                                </div>
                            </div>
                        </iframe>
                    </object>
                </template>
            </div>
        </div>
    </div>
</div>
@endsection
