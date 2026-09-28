@extends('layouts.app')

@section('title', 'Daftarkan Mitra Baru')
@section('page-title', 'Pendaftaran Mitra Baru')
@section('page-subtitle', 'Masukkan data instansi luar yang akan menjalin kerja sama dengan RSUD Sidawangi')

@section('content')
<div class="max-w-3xl mx-auto">
    <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/80 shadow-xs">
        <form method="POST" action="{{ route('partners.store') }}" class="space-y-6">
            @csrf

            <!-- Form Header & Category -->
            <div class="space-y-4">
                <h3 class="text-base font-bold text-slate-900 border-b border-slate-100 pb-3">Informasi Instansi Mitra</h3>
                
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Nama Resmi Instansi / Perusahaan <span class="text-rose-500">*</span></label>
                    <input type="text" name="name" value="{{ old('name') }}" required placeholder="Contoh: Fakultas Kedokteran Universitas Swadaya Gunung Jati"
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm text-slate-900 focus:outline-hidden focus:border-teal-600 focus:ring-3 focus:ring-teal-500/20">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Kategori Mitra <span class="text-rose-500">*</span></label>
                        <select name="category" required class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm text-slate-900 focus:outline-hidden focus:border-teal-600">
                            <option value="">-- Pilih Kategori --</option>
                            <option value="pendidikan" {{ old('category') === 'pendidikan' ? 'selected' : '' }}>Pendidikan (Universitas / Poltekkes / Stikes)</option>
                            <option value="faskes" {{ old('category') === 'faskes' ? 'selected' : '' }}>Faskes / Rujukan / Asuransi (RS / BPJS)</option>
                            <option value="vendor" {{ old('category') === 'vendor' ? 'selected' : '' }}>Penyedia / Vendor (Alkes / Obat / Reagen)</option>
                            <option value="pemerintah" {{ old('category') === 'pemerintah' ? 'selected' : '' }}>Instansi Pemerintah (Kemenkes / Dinkes)</option>
                            <option value="lainnya" {{ old('category') === 'lainnya' ? 'selected' : '' }}>Lain-Lain</option>
                        </select>
                        <span class="text-[11px] text-slate-400 mt-1 block">Kategori menentukan template checklist berkas otomatis saat pengajuan MoU.</span>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Kota / Kabupaten <span class="text-rose-500">*</span></label>
                        <input type="text" name="city" value="{{ old('city') }}" placeholder="Contoh: Kota Cirebon"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm text-slate-900 focus:outline-hidden focus:border-teal-600 focus:ring-3 focus:ring-teal-500/20">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Alamat Lengkap Kantor</label>
                    <textarea name="address" rows="2" placeholder="Nama jalan, nomor gedung, kecamatan..."
                              class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm text-slate-900 focus:outline-hidden focus:border-teal-600">{{ old('address') }}</textarea>
                </div>
            </div>

            <!-- PIC Info -->
            <div class="space-y-4 pt-4 border-t border-slate-100">
                <h3 class="text-base font-bold text-slate-900 border-b border-slate-100 pb-3">Narahubung Mitra (PIC Resmi)</h3>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Nama Narahubung</label>
                        <input type="text" name="pic_name" value="{{ old('pic_name') }}" placeholder="Nama & Gelar"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm text-slate-900 focus:outline-hidden focus:border-teal-600">
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Nomor Telepon / WhatsApp</label>
                        <input type="text" name="pic_phone" value="{{ old('pic_phone') }}" placeholder="08..."
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm text-slate-900 focus:outline-hidden focus:border-teal-600">
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Alamat Email PIC</label>
                        <input type="email" name="pic_email" value="{{ old('pic_email') }}" placeholder="pic@mitra.co.id"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm text-slate-900 focus:outline-hidden focus:border-teal-600">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Catatan Tambahan / Profil Singkat</label>
                    <textarea name="notes" rows="2" placeholder="Catatan rekam jejak kerja sama, spesialisasi, atau keterangan penting lainnya"
                              class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm text-slate-900 focus:outline-hidden focus:border-teal-600">{{ old('notes') }}</textarea>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Status Kemitraan</label>
                    <select name="status" class="w-full sm:w-48 px-4 py-2.5 rounded-xl border border-slate-200 text-sm text-slate-900 focus:outline-hidden focus:border-teal-600">
                        <option value="aktif" selected>Aktif</option>
                        <option value="nonaktif">Nonaktif</option>
                    </select>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="pt-6 border-t border-slate-100 flex items-center justify-end gap-3">
                <a href="{{ route('partners.index') }}" class="px-5 py-2.5 rounded-xl border border-slate-200 text-slate-600 text-xs font-bold hover:bg-slate-50 transition-colors">
                    Kembali
                </a>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-teal-700 hover:bg-teal-800 text-white text-xs font-bold shadow-sm transition-colors">
                    Simpan Data Mitra
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
