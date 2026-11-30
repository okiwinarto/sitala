@extends('layouts.app')

@section('title', 'Pengaturan Sistem SI TALA - RSD Sidawangi')
@section('page-title', 'Pengaturan Sistem')
@section('page-subtitle', 'Konfigurasi parameter operasional rumah sakit, ambang batas pengingat, dan gateway notifikasi multi-kanal')

@section('content')
<div class="space-y-6 max-w-4xl">
    <form method="POST" action="{{ route('settings.update') }}" class="space-y-6">
        @csrf
        @method('PUT')

        <!-- Card 1: Identitas Rumah Sakit -->
        <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/80 shadow-xs space-y-5">
            <div class="border-b border-slate-100 pb-4">
                <span class="text-xs font-bold text-teal-600 uppercase tracking-wider">Parameter Instansi</span>
                <h3 class="text-base font-extrabold text-slate-900 mt-0.5">Identitas Faskes & Kontak Resmi</h3>
                <p class="text-xs text-slate-500 mt-1">Digunakan sebagai kepala surat resmi (*letterhead*) dan identitas pengirim notifikasi email.</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <div class="sm:col-span-2">
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Nama Instansi Rumah Sakit <span class="text-rose-500">*</span></label>
                    <input type="text" name="institution_name" value="{{ old('institution_name', $settings['institution_name']) }}" required
                           class="w-full text-xs rounded-xl border border-slate-200 px-3.5 py-2.5 text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-teal-500">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Kode Registrasi RS (Kemenkes)</label>
                    <input type="text" name="hospital_code" value="{{ old('hospital_code', $settings['hospital_code']) }}"
                           class="w-full text-xs rounded-xl border border-slate-200 px-3.5 py-2.5 text-slate-800 font-mono focus:outline-hidden focus:ring-2 focus:ring-teal-500">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Email Resmi Pengirim Notifikasi <span class="text-rose-500">*</span></label>
                    <input type="email" name="official_notification_email" value="{{ old('official_notification_email', $settings['official_notification_email']) }}" required
                           class="w-full text-xs rounded-xl border border-slate-200 px-3.5 py-2.5 text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-teal-500">
                </div>
            </div>
        </div>

        <!-- Card 2: Pengaturan Waktu & Ambang Batas Pengingat -->
        <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/80 shadow-xs space-y-5">
            <div class="border-b border-slate-100 pb-4">
                <span class="text-xs font-bold text-teal-600 uppercase tracking-wider">Konfigurasi Pengingat & Eskalasi</span>
                <h3 class="text-base font-extrabold text-slate-900 mt-0.5">Ambang Batas Waktu Otomatis</h3>
                <p class="text-xs text-slate-500 mt-1">Menentukan interval pemicu scheduler `tala:check-expiry` untuk peringatan dan eskalasi pimpinan.</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Default Batas Sanggah (Hari)</label>
                    <div class="relative">
                        <input type="number" name="default_notice_period_days" value="{{ old('default_notice_period_days', $settings['default_notice_period_days']) }}" required min="1" max="365"
                               class="w-full text-xs rounded-xl border border-slate-200 px-3.5 py-2.5 text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-teal-500">
                        <span class="absolute right-3 top-2.5 text-xs text-slate-400">hari</span>
                    </div>
                    <span class="text-[10px] text-slate-400 mt-1 block">Notice period klausul auto-renewal</span>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Peringatan Berkas Macet</label>
                    <div class="relative">
                        <input type="number" name="stalled_warning_threshold_days" value="{{ old('stalled_warning_threshold_days', $settings['stalled_warning_threshold_days']) }}" required min="1" max="60"
                               class="w-full text-xs rounded-xl border border-slate-200 px-3.5 py-2.5 text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-teal-500">
                        <span class="absolute right-3 top-2.5 text-xs text-slate-400">hari</span>
                    </div>
                    <span class="text-[10px] text-slate-400 mt-1 block">Notifikasi ke PIC & Humas</span>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Eskalasi Pimpinan Direksi</label>
                    <div class="relative">
                        <input type="number" name="stalled_escalation_threshold_days" value="{{ old('stalled_escalation_threshold_days', $settings['stalled_escalation_threshold_days']) }}" required min="1" max="100"
                               class="w-full text-xs rounded-xl border border-slate-200 px-3.5 py-2.5 text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-teal-500">
                        <span class="absolute right-3 top-2.5 text-xs text-slate-400">hari</span>
                    </div>
                    <span class="text-[10px] text-slate-400 mt-1 block">Notifikasi langsung ke Direktur</span>
                </div>

                <div class="sm:col-span-3">
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Daftar Ambang Pengingat Masa Berlaku (H-X) <span class="text-rose-500">*</span></label>
                    <input type="text" name="reminder_thresholds" value="{{ old('reminder_thresholds', $settings['reminder_thresholds']) }}" required
                           class="w-full text-xs rounded-xl border border-slate-200 px-3.5 py-2.5 text-slate-800 font-mono focus:outline-hidden focus:ring-2 focus:ring-teal-500">
                    <span class="text-[11px] text-slate-400 mt-1 block">Pisahkan dengan koma. Standar SI TALA: 180, 90, 60, 30, 14, 7, 0.</span>
                </div>
            </div>
        </div>

        <!-- Card 3: Konfigurasi Gateway Multi-Kanal -->
        <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/80 shadow-xs space-y-5">
            <div class="border-b border-slate-100 pb-4">
                <span class="text-xs font-bold text-teal-600 uppercase tracking-wider">Integrasi Pesan Instan</span>
                <h3 class="text-base font-extrabold text-slate-900 mt-0.5">Gateway Telegram & WhatsApp</h3>
                <p class="text-xs text-slate-500 mt-1">Kredensial API untuk mengaktifkan saluran pengiriman pesan instan ke ponsel pimpinan dan staf.</p>
            </div>

            <div class="space-y-4">
                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="block text-xs font-bold text-slate-700">Telegram Bot Token (BotFather)</label>
                        @if(!empty($settings['has_telegram_bot_token']))
                            <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200">Tersimpan Terenkripsi</span>
                        @endif
                    </div>
                    <input type="password" name="telegram_bot_token" value="" autocomplete="new-password"
                           placeholder="{{ !empty($settings['has_telegram_bot_token']) ? '•••••••• (biarkan kosong untuk mempertahankan token saat ini)' : 'Contoh: 123456789:ABCdefGhIJKlmNoPQRsTUVwxyZ' }}"
                           class="w-full text-xs rounded-xl border border-slate-200 px-3.5 py-2.5 text-slate-800 font-mono focus:outline-hidden focus:ring-2 focus:ring-teal-500">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">WhatsApp Gateway URL</label>
                        <input type="url" name="whatsapp_gateway_url" value="{{ old('whatsapp_gateway_url', $settings['whatsapp_gateway_url']) }}"
                               placeholder="https://api.fonnte.com/send"
                               class="w-full text-xs rounded-xl border border-slate-200 px-3.5 py-2.5 text-slate-800 font-mono focus:outline-hidden focus:ring-2 focus:ring-teal-500">
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label class="block text-xs font-bold text-slate-700">WhatsApp API Token</label>
                            @if(!empty($settings['has_whatsapp_api_token']))
                                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200">Tersimpan Terenkripsi</span>
                            @endif
                        </div>
                        <input type="password" name="whatsapp_api_token" value="" autocomplete="new-password"
                               placeholder="{{ !empty($settings['has_whatsapp_api_token']) ? '•••••••• (biarkan kosong untuk mempertahankan token)' : 'Token otorisasi gateway' }}"
                               class="w-full text-xs rounded-xl border border-slate-200 px-3.5 py-2.5 text-slate-800 font-mono focus:outline-hidden focus:ring-2 focus:ring-teal-500">
                    </div>
                </div>
            </div>
        </div>

        <!-- Tombol Simpan -->
        <div class="flex items-center justify-end gap-3 pt-2">
            <button type="submit" class="px-6 py-3 rounded-2xl bg-teal-700 hover:bg-teal-800 text-white font-bold text-xs shadow-md shadow-teal-950/20 transition-colors flex items-center gap-2 cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                <span>Simpan Seluruh Pengaturan</span>
            </button>
        </div>
    </form>
</div>
@endsection
