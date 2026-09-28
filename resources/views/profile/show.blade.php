@extends('layouts.app')

@section('title', 'Profil & Saluran Notifikasi')
@section('page-title', 'Profil Pengguna')
@section('page-subtitle', 'Kelola informasi identitas, kata sandi, dan preferensi saluran pengingat')

@section('content')
<div class="max-w-4xl mx-auto space-y-6" x-data="{ activeTab: 'profile' }">
    <!-- Header Card -->
    <div class="bg-white rounded-2xl p-6 border border-slate-200/80 shadow-xs flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div class="flex items-center gap-4">
            <div class="w-16 h-16 rounded-2xl bg-gradient-to-tr from-teal-700 to-teal-500 text-white font-extrabold text-2xl flex items-center justify-center shadow-md shadow-teal-900/20">
                {{ strtoupper(substr($user->name, 0, 2)) }}
            </div>
            <div>
                <h2 class="text-xl font-bold text-slate-900">{{ $user->name }}</h2>
                <div class="flex flex-wrap items-center gap-2 mt-1">
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold uppercase tracking-wider bg-teal-100 text-teal-800 border border-teal-200/80">
                        {{ $user->role }}
                    </span>
                    <span class="text-xs text-slate-500 font-medium">
                        {{ $user->department ? $user->department->name : 'Non-Departemen / Struktural RSUD' }}
                    </span>
                </div>
            </div>
        </div>
        <div class="text-right text-xs text-slate-400">
            Terdaftar sejak: {{ $user->created_at ? $user->created_at->translatedFormat('d F Y') : '-' }}
        </div>
    </div>

    <!-- Navigation Tabs -->
    <div class="flex items-center gap-2 border-b border-slate-200 pb-1 overflow-x-auto">
        <button @click="activeTab = 'profile'" 
                :class="activeTab === 'profile' ? 'border-teal-600 text-teal-700 font-bold' : 'border-transparent text-slate-500 hover:text-slate-700 font-medium'"
                class="px-4 py-2.5 border-b-2 text-sm transition-colors whitespace-nowrap">
            Data Pribadi
        </button>
        <button @click="activeTab = 'channels'" 
                :class="activeTab === 'channels' ? 'border-teal-600 text-teal-700 font-bold' : 'border-transparent text-slate-500 hover:text-slate-700 font-medium'"
                class="px-4 py-2.5 border-b-2 text-sm transition-colors whitespace-nowrap">
            Saluran Pengingat (Notifikasi)
        </button>
        <button @click="activeTab = 'security'" 
                :class="activeTab === 'security' ? 'border-teal-600 text-teal-700 font-bold' : 'border-transparent text-slate-500 hover:text-slate-700 font-medium'"
                class="px-4 py-2.5 border-b-2 text-sm transition-colors whitespace-nowrap">
            Keamanan & Sandi
        </button>
        <button @click="activeTab = 'history'" 
                :class="activeTab === 'history' ? 'border-teal-600 text-teal-700 font-bold' : 'border-transparent text-slate-500 hover:text-slate-700 font-medium'"
                class="px-4 py-2.5 border-b-2 text-sm transition-colors whitespace-nowrap">
            Riwayat Notifikasi
        </button>
    </div>

    <!-- Tab 1: Profile Form -->
    <div x-show="activeTab === 'profile'" class="bg-white rounded-2xl p-6 border border-slate-200/80 shadow-xs">
        <form method="POST" action="{{ route('profile.update') }}" class="space-y-5">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Nama Lengkap</label>
                    <input type="text" name="name" value="{{ old('name', $user->name) }}" required
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm text-slate-800 focus:outline-hidden focus:border-teal-600 focus:ring-3 focus:ring-teal-500/20">
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Alamat Email (Login)</label>
                    <input type="email" value="{{ $user->email }}" disabled
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-500 cursor-not-allowed">
                    <span class="text-[11px] text-slate-400 mt-1 block">Email hanya dapat diubah oleh Administrator TI.</span>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Jabatan / Posisi</label>
                    <input type="text" name="position" value="{{ old('position', $user->position) }}"
                           placeholder="Contoh: Analis Hukum Ahli Pertama"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm text-slate-800 focus:outline-hidden focus:border-teal-600 focus:ring-3 focus:ring-teal-500/20">
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Unit Kerja / Pengusung</label>
                    <input type="text" value="{{ $user->department ? $user->department->name : 'Seluruh Rumah Sakit' }}" disabled
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-500 cursor-not-allowed">
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Nomor WhatsApp</label>
                    <input type="text" name="phone_wa" value="{{ old('phone_wa', $user->phone_wa) }}"
                           placeholder="Contoh: 08123456789"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm text-slate-800 focus:outline-hidden focus:border-teal-600 focus:ring-3 focus:ring-teal-500/20">
                    <span class="text-[11px] text-slate-400 mt-1 block">Digunakan untuk menerima notifikasi pengingat via WhatsApp.</span>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">ID Chat Telegram</label>
                    <input type="text" name="telegram_chat_id" value="{{ old('telegram_chat_id', $user->telegram_chat_id) }}"
                           placeholder="Contoh: 123456789"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm text-slate-800 focus:outline-hidden focus:border-teal-600 focus:ring-3 focus:ring-teal-500/20">
                    <span class="text-[11px] text-slate-400 mt-1 block">Dapatkan dari bot @userinfobot di aplikasi Telegram.</span>
                </div>
            </div>

            <div class="pt-4 flex justify-end">
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-teal-700 hover:bg-teal-800 text-white font-bold text-sm shadow-sm transition-colors">
                    Simpan Perubahan Profil
                </button>
            </div>
        </form>
    </div>

    <!-- Tab 2: Channels Config & Test Pings -->
    <div x-show="activeTab === 'channels'" class="space-y-6">
        <div class="bg-white rounded-2xl p-6 border border-slate-200/80 shadow-xs">
            <h3 class="font-bold text-base text-slate-900 mb-1">Pengaturan Preferensi Saluran Notifikasi</h3>
            <p class="text-xs text-slate-500 mb-6">Pilih kanal media yang aktif untuk menerima pengingat masa berlaku dan perpindahan tahap kerja sama.</p>

            <form method="POST" action="{{ route('profile.channels') }}" class="space-y-4">
                @csrf
                @method('PUT')

                @php
                    $cfg = $user->channels_config ?? ['internal' => true, 'email' => true, 'whatsapp' => true, 'telegram' => false];
                @endphp

                <!-- Channel 1: In-App (Locked) -->
                <div class="flex items-center justify-between p-4 rounded-xl bg-slate-50 border border-slate-200/80">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-teal-100 text-teal-800 flex items-center justify-center font-bold">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path></svg>
                        </div>
                        <div>
                            <p class="text-sm font-bold text-slate-800">Notifikasi Internal Sistem (Web Bell)</p>
                            <p class="text-xs text-slate-500">Selalu aktif sebagai kanal komunikasi utama dalam aplikasi SI TALA.</p>
                        </div>
                    </div>
                    <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-teal-100 text-teal-800">Wajib Aktif</span>
                </div>

                <!-- Channel 2: Email -->
                <div class="flex items-center justify-between p-4 rounded-xl border border-slate-200/80">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-sky-100 text-sky-800 flex items-center justify-center font-bold">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>
                        </div>
                        <div>
                            <p class="text-sm font-bold text-slate-800">Email Resmi RSUD</p>
                            <p class="text-xs text-slate-500">Kirim pemberitahuan ke alamat: <code class="text-sky-700 font-semibold">{{ $user->email }}</code></p>
                        </div>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="checkbox" name="channel_email" value="1" {{ !empty($cfg['email']) ? 'checked' : '' }} class="sr-only peer">
                        <div class="w-11 h-6 bg-slate-200 peer-focus:outline-hidden rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-teal-600"></div>
                    </label>
                </div>

                <!-- Channel 3: WhatsApp -->
                <div class="flex items-center justify-between p-4 rounded-xl border border-slate-200/80">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-emerald-100 text-emerald-800 flex items-center justify-center font-bold">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"></path></svg>
                        </div>
                        <div>
                            <p class="text-sm font-bold text-slate-800">WhatsApp Gateway</p>
                            <p class="text-xs text-slate-500">Nomor terdaftar: <span class="font-semibold text-slate-700">{{ $user->phone_wa ?: 'Belum diisi di profil' }}</span></p>
                        </div>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="checkbox" name="channel_whatsapp" value="1" {{ !empty($cfg['whatsapp']) ? 'checked' : '' }} class="sr-only peer">
                        <div class="w-11 h-6 bg-slate-200 peer-focus:outline-hidden rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-teal-600"></div>
                    </label>
                </div>

                <!-- Channel 4: Telegram -->
                <div class="flex items-center justify-between p-4 rounded-xl border border-slate-200/80">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-indigo-100 text-indigo-800 flex items-center justify-center font-bold">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"></path></svg>
                        </div>
                        <div>
                            <p class="text-sm font-bold text-slate-800">Telegram Bot API</p>
                            <p class="text-xs text-slate-500">ID Chat terdaftar: <span class="font-semibold text-slate-700">{{ $user->telegram_chat_id ?: 'Belum diisi di profil' }}</span></p>
                        </div>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="checkbox" name="channel_telegram" value="1" {{ !empty($cfg['telegram']) ? 'checked' : '' }} class="sr-only peer">
                        <div class="w-11 h-6 bg-slate-200 peer-focus:outline-hidden rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-teal-600"></div>
                    </label>
                </div>

                <div class="pt-4 flex justify-end">
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-teal-700 hover:bg-teal-800 text-white font-bold text-sm shadow-sm transition-colors">
                        Simpan Preferensi Kanal
                    </button>
                </div>
            </form>
        </div>

        <!-- Channel Test Ping Triggers -->
        <div class="bg-white rounded-2xl p-6 border border-slate-200/80 shadow-xs">
            <h3 class="font-bold text-base text-slate-900 mb-1">Uji Coba Pengiriman Notifikasi (Test Ping)</h3>
            <p class="text-xs text-slate-500 mb-4">Pastikan notifikasi dapat sampai dengan menekan tombol uji coba di bawah ini:</p>

            <div class="flex flex-wrap gap-3">
                <form method="POST" action="{{ route('profile.test-channel') }}">
                    @csrf
                    <input type="hidden" name="channel" value="email">
                    <button type="submit" class="px-4 py-2 rounded-xl bg-sky-50 hover:bg-sky-100 text-sky-800 border border-sky-200 text-xs font-bold transition-colors">
                        ✉️ Tes Kirim Email
                    </button>
                </form>

                <form method="POST" action="{{ route('profile.test-channel') }}">
                    @csrf
                    <input type="hidden" name="channel" value="whatsapp">
                    <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 text-xs font-bold transition-colors">
                        💬 Tes Kirim WhatsApp
                    </button>
                </form>

                <form method="POST" action="{{ route('profile.test-channel') }}">
                    @csrf
                    <input type="hidden" name="channel" value="telegram">
                    <button type="submit" class="px-4 py-2 rounded-xl bg-indigo-50 hover:bg-indigo-100 text-indigo-800 border border-indigo-200 text-xs font-bold transition-colors">
                        ✈️ Tes Kirim Telegram
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Tab 3: Security & Password -->
    <div x-show="activeTab === 'security'" class="bg-white rounded-2xl p-6 border border-slate-200/80 shadow-xs">
        <form method="POST" action="{{ route('profile.password') }}" class="space-y-4 max-w-md">
            @csrf
            @method('PUT')

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Kata Sandi Saat Ini</label>
                <input type="password" name="current_password" required
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm text-slate-800 focus:outline-hidden focus:border-teal-600 focus:ring-3 focus:ring-teal-500/20">
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Kata Sandi Baru</label>
                <input type="password" name="password" required
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm text-slate-800 focus:outline-hidden focus:border-teal-600 focus:ring-3 focus:ring-teal-500/20">
                <span class="text-[11px] text-slate-400 mt-1 block">Minimal 8 karakter kombinasi huruf dan angka.</span>
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Konfirmasi Kata Sandi Baru</label>
                <input type="password" name="password_confirmation" required
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm text-slate-800 focus:outline-hidden focus:border-teal-600 focus:ring-3 focus:ring-teal-500/20">
            </div>

            <div class="pt-2">
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-teal-700 hover:bg-teal-800 text-white font-bold text-sm shadow-sm transition-colors">
                    Perbarui Kata Sandi
                </button>
            </div>
        </form>
    </div>

    <!-- Tab 4: History -->
    <div x-show="activeTab === 'history'" class="bg-white rounded-2xl p-6 border border-slate-200/80 shadow-xs">
        <h3 class="font-bold text-base text-slate-900 mb-1">Riwayat Pengiriman Notifikasi ke Akun Anda</h3>
        <p class="text-xs text-slate-500 mb-4">5 notifikasi terakhir yang dikirimkan sistem ke media Anda</p>

        @if($recentNotifications->isEmpty())
            <div class="py-8 text-center text-xs text-slate-400">Belum ada riwayat notifikasi yang tercatat.</div>
        @else
            <div class="divide-y divide-slate-100">
                @foreach($recentNotifications as $notif)
                    <div class="py-3 flex items-start justify-between gap-4">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="px-2 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wider 
                                    {{ $notif->channel === 'email' ? 'bg-sky-100 text-sky-800' : ($notif->channel === 'whatsapp' ? 'bg-emerald-100 text-emerald-800' : 'bg-indigo-100 text-indigo-800') }}">
                                    {{ $notif->channel }}
                                </span>
                                <span class="text-xs font-semibold text-slate-800">{{ $notif->subject }}</span>
                            </div>
                            <p class="text-xs text-slate-500 mt-1 line-clamp-1">{{ $notif->message }}</p>
                        </div>
                        <div class="text-right text-[11px] text-slate-400 shrink-0">
                            {{ $notif->sent_at ? $notif->sent_at->diffForHumans() : '-' }}
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endsection
