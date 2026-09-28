@extends('layouts.app')

@section('title', 'Ubah Akun Pengguna')
@section('page-title', 'Ubah Akun Pengguna')
@section('page-subtitle', 'Perbarui data identitas, peran sistem (RBAC), atau unit penugasan')

@section('content')
<div class="max-w-3xl mx-auto">
    <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/80 shadow-xs">
        <form method="POST" action="{{ route('users.update', $user) }}" class="space-y-6">
            @csrf
            @method('PUT')

            <div class="space-y-4">
                <h3 class="text-base font-bold text-slate-900 border-b border-slate-100 pb-3">Informasi Akun & Akses</h3>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Nama Lengkap & Gelar <span class="text-rose-500">*</span></label>
                        <input type="text" name="name" value="{{ old('name', $user->name) }}" required
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm text-slate-900 focus:outline-hidden focus:border-teal-600 focus:ring-3 focus:ring-teal-500/20">
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Alamat Email Resmi <span class="text-rose-500">*</span></label>
                        <input type="email" name="email" value="{{ old('email', $user->email) }}" required
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm text-slate-900 focus:outline-hidden focus:border-teal-600 focus:ring-3 focus:ring-teal-500/20">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Peran Sistem (Role) <span class="text-rose-500">*</span></label>
                        <select name="role" required class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm text-slate-900 focus:outline-hidden focus:border-teal-600">
                            <option value="admin" {{ old('role', $user->role) === 'admin' ? 'selected' : '' }}>Admin TI (Kelola Pengguna & Sistem)</option>
                            <option value="humas" {{ old('role', $user->role) === 'humas' ? 'selected' : '' }}>Humas (Inisiator & Koordinator MoU)</option>
                            <option value="legal" {{ old('role', $user->role) === 'legal' ? 'selected' : '' }}>Legal / Hukum (Telaah & Drafting Perjanjian)</option>
                            <option value="pimpinan" {{ old('role', $user->role) === 'pimpinan' ? 'selected' : '' }}>Pimpinan (Direktur / Wadir Penandatangan)</option>
                            <option value="unit" {{ old('role', $user->role) === 'unit' ? 'selected' : '' }}>Unit Pengusung (Pemilik Kebutuhan Teknis)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Unit Kerja / Departemen</label>
                        <select name="department_id" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm text-slate-900 focus:outline-hidden focus:border-teal-600">
                            <option value="">-- Non-Departemen / Struktural --</option>
                            @foreach($departments as $dept)
                                <option value="{{ $dept->id }}" {{ old('department_id', $user->department_id) == $dept->id ? 'selected' : '' }}>
                                    [{{ $dept->code }}] {{ $dept->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Jabatan / Posisi</label>
                        <input type="text" name="position" value="{{ old('position', $user->position) }}"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm text-slate-900 focus:outline-hidden focus:border-teal-600">
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Ubah Kata Sandi (Opsional)</label>
                        <input type="password" name="password" placeholder="Kosongkan jika tidak diubah"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm text-slate-900 focus:outline-hidden focus:border-teal-600">
                    </div>
                </div>
            </div>

            <!-- Contacts Info -->
            <div class="space-y-4 pt-4 border-t border-slate-100">
                <h3 class="text-base font-bold text-slate-900 border-b border-slate-100 pb-3">Kontak Notifikasi Pengingat</h3>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Nomor WhatsApp</label>
                        <input type="text" name="phone_wa" value="{{ old('phone_wa', $user->phone_wa) }}"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm text-slate-900 focus:outline-hidden focus:border-teal-600">
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">ID Chat Telegram</label>
                        <input type="text" name="telegram_chat_id" value="{{ old('telegram_chat_id', $user->telegram_chat_id) }}"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm text-slate-900 focus:outline-hidden focus:border-teal-600">
                    </div>
                </div>

                <div class="pt-2">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="is_active" value="1" {{ old('is_active', $user->is_active) ? 'checked' : '' }} class="w-4 h-4 rounded-sm text-teal-600 border-slate-300">
                        <span class="text-xs font-bold text-slate-800">Status Akun Aktif</span>
                    </label>
                </div>
            </div>

            <div class="pt-6 border-t border-slate-100 flex items-center justify-end gap-3">
                <a href="{{ route('users.index') }}" class="px-5 py-2.5 rounded-xl border border-slate-200 text-slate-600 text-xs font-bold hover:bg-slate-50 transition-colors">
                    Batal
                </a>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-teal-700 hover:bg-teal-800 text-white text-xs font-bold shadow-sm transition-colors">
                    Simpan Perubahan Akun
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
