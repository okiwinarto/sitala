@extends('layouts.app')

@section('title', $agreement->reference_no . ' - ' . $agreement->title)
@section('page-title', $agreement->reference_no)
@section('page-subtitle', $agreement->title)

@section('content')
<div class="space-y-6" x-data="{ 
    activeTab: 'summary', 
    rollbackModalOpen: false, 
    cancelModalOpen: false,
    completeModalOpen: false,
    uploadModalOpen: false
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
        <div class="lg:col-span-2 space-y-6">
            <!-- Navigation Tabs -->
            <div class="bg-white rounded-2xl p-1.5 border border-slate-200/80 shadow-xs flex items-center gap-1 overflow-x-auto">
                <button @click="activeTab = 'summary'" :class="activeTab === 'summary' ? 'bg-teal-700 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100'"
                        class="px-4 py-2 rounded-xl text-xs font-bold transition-all whitespace-nowrap">
                    Ringkasan MoU
                </button>
                <button @click="activeTab = 'requirements'" :class="activeTab === 'requirements' ? 'bg-teal-700 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100'"
                        class="px-4 py-2 rounded-xl text-xs font-bold transition-all whitespace-nowrap flex items-center gap-1.5">
                    <span>Persyaratan</span>
                    <span class="px-1.5 py-0.5 rounded-full text-[10px] {{ activeTab === 'requirements' ? 'bg-teal-800 text-teal-100' : 'bg-slate-200 text-slate-700' }}">
                        {{ $agreement->requirements->where('is_fulfilled', true)->count() }}/{{ $agreement->requirements->count() }}
                    </span>
                </button>
                <button @click="activeTab = 'documents'" :class="activeTab === 'documents' ? 'bg-teal-700 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100'"
                        class="px-4 py-2 rounded-xl text-xs font-bold transition-all whitespace-nowrap flex items-center gap-1.5">
                    <span>Dokumen</span>
                    <span class="px-1.5 py-0.5 rounded-full text-[10px] {{ activeTab === 'documents' ? 'bg-teal-800 text-teal-100' : 'bg-slate-200 text-slate-700' }}">
                        {{ $agreement->documents->count() }}
                    </span>
                </button>
                <button @click="activeTab = 'comments'" :class="activeTab === 'comments' ? 'bg-teal-700 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100'"
                        class="px-4 py-2 rounded-xl text-xs font-bold transition-all whitespace-nowrap flex items-center gap-1.5">
                    <span>Diskusi</span>
                    <span class="px-1.5 py-0.5 rounded-full text-[10px] {{ activeTab === 'comments' ? 'bg-teal-800 text-teal-100' : 'bg-slate-200 text-slate-700' }}">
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
                        <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Unit Pengusung Internal RSUD</span>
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

                    @if($agreement->official_no)
                    <div>
                        <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Nomor Resmi MoU</span>
                        <p class="text-sm font-mono font-bold text-teal-800 mt-1">{{ $agreement->official_no }}</p>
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
            <div x-show="activeTab === 'documents'" class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/80 shadow-xs space-y-5">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <div>
                        <h4 class="font-bold text-base text-slate-900">Penyimpanan Berkas Digital Terpusat</h4>
                        <p class="text-xs text-slate-500">Berkas disimpan secara aman di direktori privat RSUD Sidawangi</p>
                    </div>

                    <button @click="uploadModalOpen = true" class="px-4 py-2 rounded-xl bg-teal-700 hover:bg-teal-800 text-white font-bold text-xs shadow-xs flex items-center gap-1.5 transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path></svg>
                        <span>Unggah Berkas Baru</span>
                    </button>
                </div>

                <div class="divide-y divide-slate-100">
                    @forelse($agreement->documents as $doc)
                        <div class="py-3.5 flex items-center justify-between gap-4">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-xl bg-teal-50 text-teal-700 flex items-center justify-center font-bold text-xs">
                                    PDF
                                </div>
                                <div>
                                    <div class="flex items-center gap-2">
                                        <p class="text-sm font-bold text-slate-900">{{ $doc->title }}</p>
                                        <span class="px-2 py-0.2 rounded-md text-[10px] font-mono font-bold bg-slate-100 text-slate-600">
                                            v{{ $doc->version }}
                                        </span>
                                    </div>
                                    <div class="flex items-center gap-2 text-xs text-slate-400 mt-0.5">
                                        <span class="font-semibold text-teal-700">{{ $doc->category_name }}</span>
                                        <span>•</span>
                                        <span>{{ $doc->formattedFileSize() }}</span>
                                        <span>•</span>
                                        <span>Diunggah {{ $doc->created_at->diffForHumans() }} oleh {{ $doc->uploader ? $doc->uploader->name : '-' }}</span>
                                    </div>
                                </div>
                            </div>

                            <div class="flex items-center gap-2">
                                <span class="px-2.5 py-1 rounded-xl bg-slate-100 text-slate-600 text-xs font-semibold">Tersimpan Privat</span>
                            </div>
                        </div>
                    @empty
                        <div class="py-12 text-center text-xs text-slate-400">Belum ada dokumen yang diunggah ke MoU ini.</div>
                    @endforelse
                </div>
            </div>

            <!-- Tab 4: Diskusi Internal -->
            <div x-show="activeTab === 'comments'" class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/80 shadow-xs space-y-5">
                <h4 class="font-bold text-base text-slate-900 pb-3 border-b border-slate-100">Diskusi Internal RSUD</h4>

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
        <div class="space-y-6">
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
                                    class="w-full py-3 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs flex items-center justify-center gap-2 shadow-xs transition-colors">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                <span>Input Penyelesaian Tanda Tangan</span>
                            </button>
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

            <!-- PIC & Hospital Contacts -->
            <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-xs space-y-3">
                <h5 class="text-xs font-bold uppercase tracking-wider text-slate-400">Penanggung Jawab (PIC)</h5>
                <p class="text-sm font-bold text-slate-800">{{ $agreement->creator ? $agreement->creator->name : 'Humas RSUD' }}</p>
                <p class="text-xs text-slate-500">Inisiator Berkas Kerja Sama</p>
            </div>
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

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">Nomor Resmi MoU <span class="text-rose-500">*</span></label>
                    <input type="text" name="official_no" required placeholder="Contoh: 045/MoU/RSUD/2026"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-teal-600 focus:outline-hidden">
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
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">Durasi Kerja Sama</label>
                        <select name="planned_duration_months" class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-sm focus:border-teal-600 focus:outline-hidden">
                            <option value="12">12 Bulan (1 Tahun)</option>
                            <option value="24" selected>24 Bulan (2 Tahun)</option>
                            <option value="36">36 Bulan (3 Tahun)</option>
                            <option value="60">60 Bulan (5 Tahun)</option>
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
</div>
@endsection
