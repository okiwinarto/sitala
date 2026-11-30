@extends('layouts.app')

@section('title', 'MoU Berproses')
@section('page-title', 'Alur Proses Kerja Sama (MoU)')
@section('page-subtitle', 'Pantau siklus 6 tahap kerja sama dari inisiasi awal hingga penandatanganan resmi')

@section('content')
<div class="space-y-6">
    <!-- Top Action & Filter Header -->
    <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-xs flex flex-col md:flex-row items-center justify-between gap-4">
        <!-- Search and Department Filter -->
        <form method="GET" action="{{ route('agreements.process') }}" class="w-full md:w-auto flex-1 flex flex-wrap items-center gap-3">
            <input type="hidden" name="view" value="{{ $viewMode }}">

            <div class="relative w-full sm:w-72">
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                </div>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari judul, mitra, atau no reg..." 
                       class="w-full pl-10 pr-4 py-2 rounded-xl border border-slate-200 text-xs text-slate-800 focus:outline-hidden focus:border-teal-600 focus:ring-3 focus:ring-teal-500/20">
            </div>

            <select name="department_id" onchange="this.form.submit()" class="w-full sm:w-48 px-3 py-2 rounded-xl border border-slate-200 text-xs text-slate-700 focus:outline-hidden focus:border-teal-600">
                <option value="">Semua Unit Kerja</option>
                @foreach($departments as $dept)
                    <option value="{{ $dept->id }}" {{ request('department_id') == $dept->id ? 'selected' : '' }}>{{ $dept->name }}</option>
                @endforeach
            </select>

            @if(request('search') || request('department_id'))
                <a href="{{ route('agreements.process', ['view' => $viewMode]) }}" class="text-xs font-semibold text-rose-600 hover:text-rose-800">Reset</a>
            @endif
        </form>

        <!-- Right Side: View Mode Switcher & New MoU Button -->
        <div class="flex items-center gap-3 w-full md:w-auto justify-end">
            <!-- View Mode Switcher -->
            <div class="bg-slate-100 p-1 rounded-xl flex items-center gap-1 border border-slate-200">
                <a href="{{ route('agreements.process', array_merge(request()->query(), ['view' => 'kanban'])) }}" 
                   class="px-3 py-1.5 rounded-lg text-xs font-bold transition-all flex items-center gap-1.5 {{ $viewMode === 'kanban' ? 'bg-white text-teal-800 shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17V7m0 10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2h2a2 2 0 012 2m0 10a2 2 0 002 2h2a2 2 0 002-2M9 7a2 2 0 012-2h2a2 2 0 012 2m0 10V7m0 10a2 2 0 002 2h2a2 2 0 002-2V7a2 2 0 00-2-2h-2a2 2 0 00-2 2"></path></svg>
                    <span>Papan Kanban</span>
                </a>
                <a href="{{ route('agreements.process', array_merge(request()->query(), ['view' => 'table'])) }}" 
                   class="px-3 py-1.5 rounded-lg text-xs font-bold transition-all flex items-center gap-1.5 {{ $viewMode === 'table' ? 'bg-white text-teal-800 shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"></path></svg>
                    <span>Tabel</span>
                </a>
            </div>

            @if(auth()->user()->isHumas() || auth()->user()->isAdmin())
            <a href="{{ route('agreements.create') }}" class="px-4 py-2.5 rounded-xl bg-teal-700 hover:bg-teal-800 text-white font-bold text-xs shadow-sm flex items-center gap-2 transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                <span>Inisiasi MoU Baru</span>
            </a>
            @endif
        </div>
    </div>

    <!-- Stalled Alert (FR-28: Penanda MoU Tertahan) -->
    @if($stalledCount > 0)
    <div class="p-4 rounded-2xl bg-amber-50 border border-amber-200 text-amber-900 flex items-start gap-3 shadow-xs">
        <div class="p-2 rounded-xl bg-amber-100 text-amber-700 shrink-0">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
        </div>
        <div>
            <h4 class="font-bold text-sm text-amber-950">Perhatian: Terdapat {{ $stalledCount }} Dokumen Usulan MoU Tertahan (>{{ $stalledThreshold }} Hari)</h4>
            <p class="text-xs text-amber-800 mt-0.5">Dokumen dengan penanda garis batas merah telah berhenti di tahapannya melebihi batas toleransi rumah sakit. Segera koordinasikan tindak lanjut pada pihak penanggung jawab.</p>
        </div>
    </div>
    @endif

    <!-- View Mode 1: KANBAN BOARD -->
    @if($viewMode === 'kanban')
    <div class="flex overflow-x-auto pb-4 gap-4 items-start xl:grid xl:grid-cols-5">
        @php
            $stagesConfig = [
                '1' => ['title' => '1. Penjajakan Awal', 'pic' => 'Humas / Unit', 'color' => 'teal', 'border' => 'border-teal-500'],
                '2' => ['title' => '2. Pengumpulan Persyaratan', 'pic' => 'Humas', 'color' => 'sky', 'border' => 'border-sky-500'],
                '3' => ['title' => '3. Drafting Awal', 'pic' => 'Legal', 'color' => 'indigo', 'border' => 'border-indigo-500'],
                '4' => ['title' => '4. Drafting Akhir', 'pic' => 'Legal', 'color' => 'purple', 'border' => 'border-purple-500'],
                '5' => ['title' => '5. Pengajuan Tanda Tangan', 'pic' => 'Pimpinan & Humas', 'color' => 'amber', 'border' => 'border-amber-500'],
            ];
        @endphp

        @foreach($stagesConfig as $sKey => $sConf)
            @php $columnItems = $kanbanColumns[$sKey] ?? collect(); @endphp
            <div class="bg-slate-100/80 rounded-2xl p-3 border border-slate-200/80 flex flex-col w-[300px] shrink-0 xl:w-auto xl:min-w-0">
                <!-- Column Header -->
                <div class="p-2 border-b border-slate-200/80 flex items-center justify-between mb-3">
                    <div>
                        <h4 class="font-bold text-xs text-slate-800 tracking-tight">{{ $sConf['title'] }}</h4>
                        <span class="text-[10px] text-slate-400 font-medium">PIC: {{ $sConf['pic'] }}</span>
                    </div>
                    <span class="px-2 py-0.5 rounded-full text-xs font-bold bg-white text-slate-700 shadow-xs border border-slate-200">
                        {{ $columnItems->count() }}
                    </span>
                </div>

                <!-- Column Items -->
                <div class="space-y-3 flex-1 overflow-y-auto max-h-[calc(100vh-320px)] p-1">
                    @forelse($columnItems as $item)
                        @php 
                            $isStalled = $item->isStalled($stalledThreshold); 
                            $daysInStage = $item->daysInCurrentStage();
                        @endphp
                        <a href="{{ route('agreements.show', $item) }}" 
                           class="block bg-white rounded-xl p-4 border transition-all hover:shadow-md hover:-translate-y-0.5 relative group
                                  {{ $isStalled ? 'border-rose-400 ring-2 ring-rose-200/50' : 'border-slate-200/80 hover:border-teal-400' }}">
                            
                            @if($isStalled)
                                <div class="absolute -top-2 -right-2 px-2 py-0.5 rounded-full bg-rose-600 text-white font-bold text-[9px] uppercase tracking-wider flex items-center gap-1 shadow-sm">
                                    <span>Tertahan</span>
                                    <span>{{ $daysInStage }}h</span>
                                </div>
                            @endif

                            <div class="flex items-center justify-between text-[11px] text-slate-400 mb-1.5">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <span class="font-mono font-bold text-teal-700">{{ $item->reference_no }}</span>
                                    @if($item->official_no)
                                        <span class="text-[9px] font-mono font-bold px-1 py-0.2 rounded bg-teal-50 text-teal-700 border border-teal-200" title="No. Resmi RSD">RS: {{ $item->official_no }}</span>
                                    @endif
                                    @if($item->partner_official_no)
                                        <span class="text-[9px] font-mono font-bold px-1 py-0.2 rounded bg-indigo-50 text-indigo-700 border border-indigo-200" title="No. Resmi Mitra">Mitra: {{ $item->partner_official_no }}</span>
                                    @endif
                                    @if($item->renewal_of_id)
                                        <span class="text-[9px] font-bold px-1.5 py-0.2 rounded bg-purple-50 text-purple-700 border border-purple-200" title="Usulan Perpanjangan dari MoU sebelumnya">Perpanjangan</span>
                                    @endif
                                </div>
                                <span class="text-[10px] shrink-0 {{ $isStalled ? 'text-rose-600 font-bold' : 'text-slate-400' }}">
                                    {{ $daysInStage }}h
                                </span>
                            </div>

                            <h5 class="font-bold text-xs text-slate-900 leading-snug line-clamp-2 group-hover:text-teal-700 transition-colors">
                                {{ $item->title }}
                            </h5>

                            <p class="text-[11px] font-semibold text-slate-600 mt-2 truncate">
                                {{ $item->partner ? $item->partner->name : '-' }}
                            </p>

                            <div class="mt-3 pt-2.5 border-t border-slate-100 flex items-center justify-between text-[10px] text-slate-400">
                                <span class="truncate max-w-[140px]">{{ $item->department ? $item->department->name : '-' }}</span>
                                <span>Durasi: {{ $item->planned_duration_months }} Bln</span>
                            </div>
                        </a>
                    @empty
                        <div class="py-8 text-center text-[11px] text-slate-400 border border-dashed border-slate-200 rounded-xl bg-white/50">
                            Tidak ada dokumen di tahap ini.
                        </div>
                    @endforelse
                </div>
            </div>
        @endforeach
    </div>

    <!-- Collapsible Cancelled Agreements Row -->
    @if(isset($kanbanColumns['batal']) && $kanbanColumns['batal']->isNotEmpty())
    <div class="mt-4 bg-slate-100/80 rounded-2xl p-4 border border-slate-200/80" x-data="{ openCancelled: false }">
        <button @click="openCancelled = !openCancelled" class="w-full flex items-center justify-between text-xs font-bold text-slate-700">
            <span class="flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-rose-500"></span>
                <span>MoU Dibatalkan ({{ $kanbanColumns['batal']->count() }})</span>
            </span>
            <span x-text="openCancelled ? 'Tutup ▲' : 'Buka ▼'" class="text-teal-700"></span>
        </button>

        <div x-show="openCancelled" x-cloak class="grid grid-cols-1 sm:grid-cols-3 gap-3 mt-3">
            @foreach($kanbanColumns['batal'] as $cancelled)
                <a href="{{ route('agreements.show', $cancelled) }}" class="bg-white p-3 rounded-xl border border-slate-200 hover:border-teal-400 block text-xs">
                    <div class="flex items-center gap-1.5 flex-wrap">
                        <span class="font-mono font-bold text-slate-400">{{ $cancelled->reference_no }}</span>
                        @if($cancelled->official_no)
                            <span class="text-[9px] font-mono px-1 py-0.2 rounded bg-slate-100 text-slate-600">RS: {{ $cancelled->official_no }}</span>
                        @endif
                        @if($cancelled->partner_official_no)
                            <span class="text-[9px] font-mono px-1 py-0.2 rounded bg-indigo-50 text-indigo-700">Mitra: {{ $cancelled->partner_official_no }}</span>
                        @endif
                    </div>
                    <p class="font-bold text-slate-800 line-clamp-1 mt-0.5">{{ $cancelled->title }}</p>
                    <p class="text-[11px] text-rose-600 mt-1 italic line-clamp-1">Alasan: {{ $cancelled->cancellation_reason ?: '-' }}</p>
                </a>
            @endforeach
        </div>
    </div>
    @endif

    <!-- View Mode 2: TABLE VIEW -->
    @else
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-slate-700">
                <thead class="bg-slate-50/80 border-b border-slate-200/80 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-6 py-4">Nomor Referensi & Judul MoU</th>
                        <th class="px-6 py-4">Mitra Kerja Sama</th>
                        <th class="px-6 py-4">Unit Pengusung</th>
                        <th class="px-6 py-4">Tahapan Saat Ini</th>
                        <th class="px-6 py-4 text-center">Lama di Tahap</th>
                        <th class="px-6 py-4 text-center">Status</th>
                        <th class="px-6 py-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($agreements as $item)
                    @php 
                        $isStalled = $item->isStalled($stalledThreshold); 
                        $daysInStage = $item->daysInCurrentStage();
                    @endphp
                    <tr class="hover:bg-slate-50/50 transition-colors {{ $isStalled ? 'bg-amber-50/40' : '' }}">
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <span class="font-mono text-xs font-bold text-teal-700">{{ $item->reference_no }}</span>
                                @if($item->official_no)
                                    <span class="text-[10px] font-mono font-bold px-1.5 py-0.5 rounded bg-teal-50 text-teal-700 border border-teal-200">
                                        RSD: {{ $item->official_no }}
                                    </span>
                                @endif
                                @if($item->partner_official_no)
                                    <span class="text-[10px] font-mono font-bold px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700 border border-indigo-200">
                                        Mitra: {{ $item->partner_official_no }}
                                    </span>
                                @endif
                                @if($item->renewal_of_id)
                                    <span class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-purple-50 text-purple-700 border border-purple-200" title="Usulan Perpanjangan dari MoU sebelumnya">
                                        Perpanjangan
                                    </span>
                                @endif
                            </div>
                            <a href="{{ route('agreements.show', $item) }}" class="font-bold text-slate-900 hover:text-teal-700 block transition-colors mt-0.5">
                                {{ $item->title }}
                            </a>
                        </td>
                        <td class="px-6 py-4 text-xs font-semibold text-slate-800">
                            {{ $item->partner ? $item->partner->name : '-' }}
                        </td>
                        <td class="px-6 py-4 text-xs text-slate-600">
                            {{ $item->department ? $item->department->name : '-' }}
                        </td>
                        <td class="px-6 py-4">
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-teal-100 text-teal-800 border border-teal-200">
                                {{ $item->stage_name }}
                            </span>
                        </td>
                        <td class="px-6 py-4 text-center text-xs">
                            @if($isStalled)
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-rose-100 text-rose-800 border border-rose-300 animate-pulse">
                                    Tertahan ({{ $daysInStage }}h)
                                </span>
                            @else
                                <span class="text-slate-500 font-medium">{{ $daysInStage }} hari</span>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-center">
                            @if($item->status === 'proses')
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800">Berproses</span>
                            @else
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-rose-100 text-rose-800">Dibatalkan</span>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-right">
                            <a href="{{ route('agreements.show', $item) }}" class="px-3 py-1.5 rounded-xl bg-teal-50 hover:bg-teal-100 text-teal-800 text-xs font-bold transition-colors">
                                Detail & Proses &rarr;
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="px-6 py-8 text-center text-xs text-slate-400">Tidak ada data MoU yang sedang diproses.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($agreements && $agreements->hasPages())
            <div class="px-6 py-4 border-t border-slate-100">
                {{ $agreements->links() }}
            </div>
        @endif
    </div>
    @endif
</div>
@endsection
