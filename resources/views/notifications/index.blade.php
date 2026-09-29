@extends('layouts.app')

@section('title', 'Notifikasi & Pengingat Masuk - SI TALA')
@section('page-title', 'Pusat Notifikasi & Pengingat')
@section('page-subtitle', 'Pemberitahuan resmi tindak lanjut berkas kerja sama dan peringatan masa berlaku RSUD Sidawangi')

@section('content')
<div class="space-y-6 max-w-4xl">
    <!-- Header Actions -->
    <div class="flex items-center justify-between">
        <div>
            <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Kotak Masuk Internal</span>
            <h3 class="text-lg font-extrabold text-slate-900 mt-0.5">
                Notifikasi Anda 
                @if($unreadCount > 0)
                    <span class="ml-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-teal-100 text-teal-800">
                        {{ $unreadCount }} belum dibaca
                    </span>
                @endif
            </h3>
        </div>

        @if($unreadCount > 0)
            <form method="POST" action="{{ route('notifications.read-all') }}">
                @csrf
                <button type="submit" class="px-4 py-2 rounded-2xl bg-white hover:bg-slate-50 text-slate-700 border border-slate-200/90 font-bold text-xs shadow-xs transition-colors flex items-center gap-1.5 cursor-pointer">
                    <svg class="w-4 h-4 text-teal-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                    <span>Tandai Semua Sudah Dibaca</span>
                </button>
            </form>
        @endif
    </div>

    <!-- Notifications List -->
    <div class="bg-white rounded-3xl p-4 sm:p-6 border border-slate-200/80 shadow-xs divide-y divide-slate-100">
        @forelse($notifications as $notif)
            @php
                $isUnread = empty($notif->read_at);
            @endphp
            <div class="py-4 px-3 sm:px-4 rounded-2xl transition-colors {{ $isUnread ? 'bg-teal-50/40 border border-teal-100/60 my-1' : 'hover:bg-slate-50/60' }}">
                <div class="flex items-start justify-between gap-4">
                    <div class="flex items-start gap-3.5">
                        <div class="w-9 h-9 rounded-2xl {{ $isUnread ? 'bg-teal-600 text-white shadow-xs' : 'bg-slate-100 text-slate-500' }} flex items-center justify-center shrink-0 mt-0.5 font-bold">
                            @if(str_contains(strtolower($notif->subject), 'eskalasi'))
                                🚨
                            @elseif(str_contains(strtolower($notif->subject), 'kedaluwarsa'))
                                ⚠️
                            @else
                                🔔
                            @endif
                        </div>

                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <h4 class="text-sm font-bold text-slate-900 leading-snug">{{ $notif->subject }}</h4>
                                @if($isUnread)
                                    <span class="px-2 py-0.2 rounded-full text-[10px] font-bold bg-teal-600 text-white">
                                        Baru
                                    </span>
                                @endif
                                <span class="text-[11px] text-slate-400">
                                    {{ $notif->created_at->diffForHumans() }} ({{ $notif->created_at->translatedFormat('d M Y H:i') }})
                                </span>
                            </div>

                            <p class="text-xs text-slate-600 leading-relaxed whitespace-pre-line">{{ $notif->message }}</p>

                            @if($notif->agreement)
                                <div class="pt-1.5 flex items-center gap-2 flex-wrap">
                                    <span class="text-[11px] text-slate-500 font-mono">
                                        Terkait: <strong>{{ $notif->agreement->reference_no }}</strong>
                                    </span>
                                    @if($notif->agreement->official_no)
                                        <span class="text-[10px] font-mono font-bold px-1.5 py-0.2 rounded bg-teal-50 text-teal-800 border border-teal-200">
                                            RSUD: {{ $notif->agreement->official_no }}
                                        </span>
                                    @endif
                                    @if($notif->agreement->partner_official_no)
                                        <span class="text-[10px] font-mono font-bold px-1.5 py-0.2 rounded bg-indigo-50 text-indigo-800 border border-indigo-200">
                                            Mitra: {{ $notif->agreement->partner_official_no }}
                                        </span>
                                    @endif
                                    <a href="{{ route('agreements.show', $notif->agreement) }}" class="text-xs font-bold text-teal-700 hover:text-teal-900 underline ml-auto">
                                        Buka Naskah MoU →
                                    </a>
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="shrink-0">
                        @if($isUnread)
                            <form method="POST" action="{{ route('notifications.read', $notif) }}">
                                @csrf
                                <button type="submit" class="px-3 py-1.5 rounded-xl bg-teal-50 hover:bg-teal-100 text-teal-800 text-xs font-bold transition-colors cursor-pointer" title="Tandai telah dibaca">
                                    Tandai Dibaca
                                </button>
                            </form>
                        @else
                            <span class="text-[11px] text-slate-400 font-medium">Dibaca {{ $notif->read_at->diffForHumans() }}</span>
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <div class="py-16 text-center text-xs text-slate-400">
                <svg class="w-10 h-10 mx-auto text-slate-300 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path></svg>
                Belum ada notifikasi yang masuk untuk akun Anda.
            </div>
        @endforelse
    </div>

    <!-- Pagination -->
    <div>
        {{ $notifications->links() }}
    </div>
</div>
@endsection
