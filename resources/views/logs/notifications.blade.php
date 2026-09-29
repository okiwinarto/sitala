@extends('layouts.app')

@section('title', 'Log Notifikasi Sistem - SI TALA')
@section('page-title', 'Log Notifikasi Sistem')
@section('page-subtitle', 'Pusat pemantauan lalu lintas pengiriman pengingat 4 kanal (In-App, Email, WhatsApp, Telegram)')

@section('content')
<div class="space-y-6">
    <!-- Stat Cards 4 Kanal & Status -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
        <div class="p-4 rounded-3xl bg-white border border-slate-200/80 shadow-xs">
            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Total Berhasil</span>
            <div class="mt-2 text-2xl font-black text-emerald-600">{{ $totalSent }}</div>
            <p class="text-[10px] text-slate-400 mt-0.5">Notifikasi tersampaikan</p>
        </div>

        <div class="p-4 rounded-3xl bg-white border border-slate-200/80 shadow-xs">
            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Total Gagal</span>
            <div class="mt-2 text-2xl font-black text-rose-600">{{ $totalFailed }}</div>
            <p class="text-[10px] text-slate-400 mt-0.5">Memerlukan tinjauan</p>
        </div>

        <div class="p-4 rounded-3xl bg-white border border-slate-200/80 shadow-xs">
            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Web In-App</span>
            <div class="mt-2 text-2xl font-black text-teal-700">{{ $countInternal }}</div>
            <p class="text-[10px] text-slate-400 mt-0.5">Kotak masuk web</p>
        </div>

        <div class="p-4 rounded-3xl bg-white border border-slate-200/80 shadow-xs">
            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Email Resmi</span>
            <div class="mt-2 text-2xl font-black text-sky-600">{{ $countEmail }}</div>
            <p class="text-[10px] text-slate-400 mt-0.5">SMTP RSUD</p>
        </div>

        <div class="p-4 rounded-3xl bg-white border border-slate-200/80 shadow-xs">
            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">WhatsApp</span>
            <div class="mt-2 text-2xl font-black text-emerald-700">{{ $countWa }}</div>
            <p class="text-[10px] text-slate-400 mt-0.5">Pesan instan WA</p>
        </div>

        <div class="p-4 rounded-3xl bg-white border border-slate-200/80 shadow-xs">
            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Telegram</span>
            <div class="mt-2 text-2xl font-black text-indigo-600">{{ $countTelegram }}</div>
            <p class="text-[10px] text-slate-400 mt-0.5">Bot notification</p>
        </div>
    </div>

    <!-- Filter & Table Card -->
    <div class="bg-white rounded-3xl p-5 sm:p-6 border border-slate-200/80 shadow-xs space-y-5">
        <!-- Filter Form -->
        <form method="GET" action="{{ route('logs.notifications') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <div>
                <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Cari Subjek / Penerima</label>
                <input type="text" name="search" value="{{ $search }}" placeholder="Ketik kata kunci..."
                       class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:border-teal-600 focus:outline-hidden">
            </div>

            <div>
                <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Kanal Pengiriman</label>
                <select name="channel" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:border-teal-600 focus:outline-hidden">
                    <option value="">Semua Kanal</option>
                    <option value="internal" {{ $channel === 'internal' ? 'selected' : '' }}>Web (In-App)</option>
                    <option value="email" {{ $channel === 'email' ? 'selected' : '' }}>Email</option>
                    <option value="whatsapp" {{ $channel === 'whatsapp' ? 'selected' : '' }}>WhatsApp</option>
                    <option value="telegram" {{ $channel === 'telegram' ? 'selected' : '' }}>Telegram</option>
                </select>
            </div>

            <div>
                <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Status Pengiriman</label>
                <select name="status" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:border-teal-600 focus:outline-hidden">
                    <option value="">Semua Status</option>
                    <option value="sent" {{ $status === 'sent' ? 'selected' : '' }}>Berhasil Terkirim (Sent)</option>
                    <option value="failed" {{ $status === 'failed' ? 'selected' : '' }}>Gagal (Failed)</option>
                    <option value="pending" {{ $status === 'pending' ? 'selected' : '' }}>Menunggu (Pending)</option>
                </select>
            </div>

            <div class="flex items-end gap-2">
                <button type="submit" class="flex-1 py-2 px-4 rounded-xl bg-teal-700 hover:bg-teal-800 text-white font-bold text-xs shadow-xs transition-colors">
                    Terapkan Filter
                </button>
                @if($search || $channel || $status)
                    <a href="{{ route('logs.notifications') }}" class="px-3 py-2 rounded-xl border border-slate-200 text-slate-500 hover:bg-slate-50 text-xs font-bold" title="Reset">
                        ✕
                    </a>
                @endif
            </div>
        </form>

        <!-- Logs Table -->
        <div class="overflow-x-auto rounded-2xl border border-slate-100">
            <table class="w-full text-left text-xs border-collapse">
                <thead>
                    <tr class="bg-slate-50 text-slate-500 font-bold uppercase text-[10px] border-b border-slate-100">
                        <th class="py-3 px-4">Waktu</th>
                        <th class="py-3 px-4">Kanal</th>
                        <th class="py-3 px-4">Penerima & Staf</th>
                        <th class="py-3 px-4">Subjek & Pesan</th>
                        <th class="py-3 px-4">Terkait MoU</th>
                        <th class="py-3 px-4">Status</th>
                        <th class="py-3 px-4 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($logs as $log)
                        @php
                            $channelBadges = [
                                'internal' => ['label' => 'Web App', 'class' => 'bg-teal-50 text-teal-700 border-teal-200'],
                                'email' => ['label' => 'Email', 'class' => 'bg-sky-50 text-sky-700 border-sky-200'],
                                'whatsapp' => ['label' => 'WhatsApp', 'class' => 'bg-emerald-50 text-emerald-800 border-emerald-200'],
                                'telegram' => ['label' => 'Telegram', 'class' => 'bg-indigo-50 text-indigo-700 border-indigo-200'],
                            ];
                            $cBadge = $channelBadges[$log->channel] ?? ['label' => $log->channel, 'class' => 'bg-slate-100 text-slate-600 border-slate-200'];
                        @endphp
                        <tr class="hover:bg-slate-50/50 transition-colors">
                            <!-- Waktu -->
                            <td class="py-3 px-4 text-slate-500 font-mono text-[11px] whitespace-nowrap">
                                {{ $log->created_at->translatedFormat('d M Y H:i:s') }}
                            </td>

                            <!-- Kanal -->
                            <td class="py-3 px-4">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border {{ $cBadge['class'] }}">
                                    {{ $cBadge['label'] }}
                                </span>
                            </td>

                            <!-- Penerima -->
                            <td class="py-3 px-4">
                                <p class="font-bold text-slate-800">{{ $log->recipient }}</p>
                                @if($log->user)
                                    <p class="text-[10px] text-slate-400">{{ $log->user->name }} ({{ ucfirst($log->user->role) }})</p>
                                @endif
                            </td>

                            <!-- Subjek & Pesan -->
                            <td class="py-3 px-4 max-w-xs">
                                <p class="font-bold text-slate-900 leading-snug">{{ $log->subject }}</p>
                                <p class="text-[11px] text-slate-500 mt-0.5 line-clamp-2">{{ $log->message }}</p>
                                @if($log->error_message)
                                    <p class="text-[10px] text-rose-600 mt-1 font-semibold">Galat: {{ $log->error_message }}</p>
                                @endif
                            </td>

                            <!-- Terkait MoU -->
                            <td class="py-3 px-4">
                                @if($log->agreement)
                                    <a href="{{ route('agreements.show', $log->agreement) }}" class="text-xs font-bold text-teal-700 hover:underline block font-mono">
                                        {{ $log->agreement->official_no ?: $log->agreement->reference_no }}
                                    </a>
                                    @if($log->agreement->partner_official_no)
                                        <span class="text-[10px] text-indigo-700 font-mono block">Mitra: {{ $log->agreement->partner_official_no }}</span>
                                    @endif
                                    <span class="text-[10px] text-slate-400 block line-clamp-1">{{ $log->agreement->title }}</span>
                                @else
                                    <span class="text-slate-400 text-[11px]">-</span>
                                @endif
                            </td>

                            <!-- Status -->
                            <td class="py-3 px-4 whitespace-nowrap">
                                @if($log->status === 'sent')
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        ✓ Terkirim
                                    </span>
                                @elseif($log->status === 'failed')
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                        ✕ Gagal
                                    </span>
                                @else
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                        ⏳ Menunggu
                                    </span>
                                @endif
                            </td>

                            <!-- Aksi -->
                            <td class="py-3 px-4 text-center whitespace-nowrap">
                                @if($log->status === 'failed')
                                    <form method="POST" action="{{ route('logs.notifications.resend', $log) }}">
                                        @csrf
                                        <button type="submit" class="px-2.5 py-1 rounded-xl bg-teal-50 hover:bg-teal-100 text-teal-800 text-[11px] font-bold transition-colors cursor-pointer" title="Coba kirim ulang">
                                            Kirim Ulang
                                        </button>
                                    </form>
                                @else
                                    <span class="text-[11px] text-slate-400">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-12 text-center text-slate-400 text-xs">
                                Tidak ada log notifikasi yang ditemukan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <div>
            {{ $logs->links() }}
        </div>
    </div>
</div>
@endsection
