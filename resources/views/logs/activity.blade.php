@extends('layouts.app')

@section('title', 'Pusat Audit Trail & Log Aktivitas - SI TALA')
@section('page-title', 'Pusat Audit Trail & Log Sistem')
@section('page-subtitle', 'Rekam jejak forensik tak terhapuskan atas seluruh aktivitas pengguna, otentikasi, dan perubahan naskah kerja sama')

@section('content')
<div class="space-y-6" x-data="{ payloadModal: false, activePayload: null, activeAction: '', activeActor: '' }">
    <!-- 1. Top Statistics Metric Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-xs">
            <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Total Log Tercatat</span>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-2xl sm:text-3xl font-extrabold text-slate-900">{{ number_format($totalLogs) }}</span>
                <span class="text-xs text-slate-500 font-medium">catatan audit</span>
            </div>
            <div class="mt-2 text-[11px] text-slate-500">Immutable forensic audit trail</div>
        </div>

        <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-xs">
            <span class="text-xs font-bold uppercase tracking-wider text-teal-600">Aktivitas Hari Ini</span>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-2xl sm:text-3xl font-extrabold text-teal-700">{{ number_format($todayLogs) }}</span>
                <span class="text-xs text-teal-600 font-medium">kejadian</span>
            </div>
            <div class="mt-2 text-[11px] text-slate-500">{{ now()->translatedFormat('d F Y') }}</div>
        </div>

        <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-xs">
            <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Pengguna Aktif Hari Ini</span>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-2xl sm:text-3xl font-extrabold text-slate-900">{{ $uniqueUsersToday }}</span>
                <span class="text-xs text-slate-500 font-medium">aktor</span>
            </div>
            <div class="mt-2 text-[11px] text-slate-500">Melakukan aktivitas resmi</div>
        </div>

        <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-xs">
            <span class="text-xs font-bold uppercase tracking-wider text-rose-600">Aksi Kritis & Sensitif</span>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-2xl sm:text-3xl font-extrabold text-rose-700">{{ $sensitiveActionsCount }}</span>
                <span class="text-xs text-rose-600 font-medium">peristiwa</span>
            </div>
            <div class="mt-2 text-[11px] text-rose-600/80">Pembatalan, hapus berkas & toggle</div>
        </div>
    </div>

    <!-- 2. Filter Bar -->
    <div class="bg-white rounded-3xl p-5 sm:p-6 border border-slate-200/80 shadow-xs">
        <form method="GET" action="{{ route('logs.activity') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3.5">
            <!-- Filter Pengguna -->
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Aktor / Pengguna</label>
                <select name="user_id" class="w-full text-xs rounded-xl border border-slate-200 px-3 py-2 text-slate-700 focus:outline-hidden focus:ring-2 focus:ring-teal-500">
                    <option value="">Semua Pengguna</option>
                    @foreach($users as $u)
                        <option value="{{ $u->id }}" {{ $userId == $u->id ? 'selected' : '' }}>
                            {{ $u->name }} ({{ ucfirst($u->role) }})
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Filter Jenis Aksi -->
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Jenis Aksi / Event</label>
                <select name="action" class="w-full text-xs rounded-xl border border-slate-200 px-3 py-2 text-slate-700 focus:outline-hidden focus:ring-2 focus:ring-teal-500 font-mono">
                    <option value="">Semua Jenis Aksi</option>
                    @foreach($distinctActions as $act)
                        <option value="{{ $act }}" {{ $action === $act ? 'selected' : '' }}>
                            {{ $act }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Filter Tanggal Mulai -->
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Mulai Tanggal</label>
                <input type="date" name="start_date" value="{{ $startDate }}" class="w-full text-xs rounded-xl border border-slate-200 px-3 py-2 text-slate-700 focus:outline-hidden focus:ring-2 focus:ring-teal-500">
            </div>

            <!-- Filter Tanggal Selesai -->
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Sampai Tanggal</label>
                <input type="date" name="end_date" value="{{ $endDate }}" class="w-full text-xs rounded-xl border border-slate-200 px-3 py-2 text-slate-700 focus:outline-hidden focus:ring-2 focus:ring-teal-500">
            </div>

            <!-- Tombol Aksi -->
            <div class="flex items-end gap-2">
                <button type="submit" class="flex-1 px-4 py-2 rounded-xl bg-teal-700 hover:bg-teal-800 text-white font-bold text-xs transition-colors shadow-xs flex items-center justify-center gap-1.5 cursor-pointer">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"></path></svg>
                    <span>Filter</span>
                </button>
                @if($userId || $action || $startDate || $endDate || $search)
                    <a href="{{ route('logs.activity') }}" class="px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition-colors" title="Reset Filter">
                        ✕
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- 3. Audit Trail Table -->
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead class="bg-slate-50/75 border-b border-slate-200 text-slate-500 font-bold uppercase tracking-wider">
                    <tr>
                        <th class="py-3.5 px-4 sm:px-6">Waktu Kejadian</th>
                        <th class="py-3.5 px-4">Aktor Pengguna</th>
                        <th class="py-3.5 px-4">Jenis Aksi</th>
                        <th class="py-3.5 px-4">Subjek / Target</th>
                        <th class="py-3.5 px-4">Alamat IP & Klien</th>
                        <th class="py-3.5 px-4 sm:px-6 text-right">Rincian Data</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($logs as $log)
                        @php
                            $actionClass = 'bg-slate-100 text-slate-700';
                            if (str_starts_with($log->action, 'auth.')) {
                                $actionClass = 'bg-sky-50 text-sky-800 border border-sky-200/60';
                            } elseif (str_contains($log->action, 'advanced') || str_contains($log->action, 'active')) {
                                $actionClass = 'bg-emerald-50 text-emerald-800 border border-emerald-200/60';
                            } elseif (str_contains($log->action, 'cancelled') || str_contains($log->action, 'deleted')) {
                                $actionClass = 'bg-rose-50 text-rose-800 border border-rose-200/60';
                            } elseif (str_contains($log->action, 'rollbacked') || str_contains($log->action, 'warning')) {
                                $actionClass = 'bg-amber-50 text-amber-800 border border-amber-200/60';
                            } elseif (str_contains($log->action, 'document.')) {
                                $actionClass = 'bg-indigo-50 text-indigo-800 border border-indigo-200/60';
                            }
                        @endphp
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <!-- Waktu -->
                            <td class="py-3 px-4 sm:px-6 font-medium text-slate-800 whitespace-nowrap">
                                <div>{{ $log->created_at->translatedFormat('d M Y') }}</div>
                                <div class="text-[11px] text-slate-400 font-mono">{{ $log->created_at->format('H:i:s') }} WIB</div>
                            </td>

                            <!-- Aktor -->
                            <td class="py-3 px-4">
                                @if($log->user)
                                    <div class="flex items-center gap-2">
                                        <div class="w-6 h-6 rounded-full bg-teal-700 text-white font-bold text-[10px] flex items-center justify-center shrink-0">
                                            {{ strtoupper(substr($log->user->name, 0, 2)) }}
                                        </div>
                                        <div>
                                            <div class="font-bold text-slate-800 leading-tight">{{ $log->user->name }}</div>
                                            <div class="text-[10px] text-slate-400 capitalize">{{ $log->user->role }}</div>
                                        </div>
                                    </div>
                                @else
                                    <span class="text-slate-400 italic">Sistem Otomatis / Scheduler</span>
                                @endif
                            </td>

                            <!-- Aksi -->
                            <td class="py-3 px-4 whitespace-nowrap">
                                <span class="px-2.5 py-1 rounded-lg text-[11px] font-mono font-bold {{ $actionClass }}">
                                    {{ $log->action }}
                                </span>
                            </td>

                            <!-- Subjek / Target -->
                            <td class="py-3 px-4 text-slate-600 font-mono text-[11px]">
                                @if($log->subject_type)
                                    <div>{{ class_basename($log->subject_type) }} #{{ $log->subject_id }}</div>
                                @else
                                    <span class="text-slate-400">-</span>
                                @endif
                            </td>

                            <!-- IP & Klien -->
                            <td class="py-3 px-4 text-slate-500 text-[11px] whitespace-nowrap">
                                <div class="font-mono">{{ $log->ip_address ?: '127.0.0.1' }}</div>
                                <div class="text-[10px] text-slate-400 truncate max-w-[140px]" title="{{ $log->user_agent }}">
                                    {{ $log->user_agent ? substr($log->user_agent, 0, 20) . '...' : 'Internal CLI' }}
                                </div>
                            </td>

                            <!-- Rincian Modal -->
                            <td class="py-3 px-4 sm:px-6 text-right whitespace-nowrap">
                                @if(!empty($log->details))
                                    <button @click="activePayload = {{ json_encode($log->details) }}; activeAction = '{{ $log->action }}'; activeActor = '{{ $log->user?->name ?? 'Sistem' }}'; payloadModal = true;"
                                            class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-teal-50 text-slate-700 hover:text-teal-800 font-bold text-[11px] transition-colors cursor-pointer">
                                        Lihat JSON
                                    </button>
                                @else
                                    <span class="text-slate-300">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-16 text-center text-xs text-slate-400">
                                Tidak ada log aktivitas yang cocok dengan kriteria pencarian.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <div class="p-4 border-t border-slate-100">
            {{ $logs->links() }}
        </div>
    </div>

    <!-- 4. Modal Payload JSON Viewer -->
    <div x-show="payloadModal" 
         x-cloak 
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
        <div @click.outside="payloadModal = false" 
             class="bg-white rounded-3xl max-w-xl w-full p-6 border border-slate-200 shadow-2xl space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div>
                    <h3 class="font-extrabold text-sm text-slate-900">Rincian Muatan Audit (Payload)</h3>
                    <p class="text-xs text-slate-500 mt-0.5" x-text="'Event: ' + activeAction + ' | Aktor: ' + activeActor"></p>
                </div>
                <button @click="payloadModal = false" class="text-slate-400 hover:text-slate-600 p-1 rounded-lg">✕</button>
            </div>

            <div class="bg-slate-900 rounded-2xl p-4 text-emerald-400 font-mono text-xs overflow-x-auto max-h-96">
                <pre x-text="JSON.stringify(activePayload, null, 2)"></pre>
            </div>

            <div class="text-right">
                <button @click="payloadModal = false" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition-colors">
                    Tutup
                </button>
            </div>
        </div>
    </div>
</div>
@endsection
