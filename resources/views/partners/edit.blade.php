@extends('layouts.app')

@section('title', 'Ubah Data Mitra')
@section('page-title', 'Ubah Data Mitra')
@section('page-subtitle', 'Perbarui informasi instansi atau narahubung mitra kerja sama')

@section('content')
<div class="max-w-3xl mx-auto">
    <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/80 shadow-xs">
        <form method="POST" action="{{ route('partners.update', $partner) }}" class="space-y-6">
            @csrf
            @method('PUT')

            <!-- Form Header & Category -->
            <div class="space-y-4">
                <h3 class="text-base font-bold text-slate-900 border-b border-slate-100 pb-3">Informasi Instansi Mitra</h3>
                
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Nama Resmi Instansi / Perusahaan <span class="text-rose-500">*</span></label>
                    <input type="text" name="name" value="{{ old('name', $partner->name) }}" required
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm text-slate-900 focus:outline-hidden focus:border-teal-600 focus:ring-3 focus:ring-teal-500/20">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Kategori Mitra <span class="text-rose-500">*</span></label>
                        <select name="category" required class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm text-slate-900 focus:outline-hidden focus:border-teal-600">
                            <option value="pendidikan" {{ old('category', $partner->category) === 'pendidikan' ? 'selected' : '' }}>Pendidikan (Universitas / Poltekkes / Stikes)</option>
                            <option value="faskes" {{ old('category', $partner->category) === 'faskes' ? 'selected' : '' }}>Faskes / Rujukan / Asuransi (RS / BPJS)</option>
                            <option value="vendor" {{ old('category', $partner->category) === 'vendor' ? 'selected' : '' }}>Penyedia / Vendor (Alkes / Obat / Reagen)</option>
                            <option value="pemerintah" {{ old('category', $partner->category) === 'pemerintah' ? 'selected' : '' }}>Instansi Pemerintah (Kemenkes / Dinkes)</option>
                            <option value="lainnya" {{ old('category', $partner->category) === 'lainnya' ? 'selected' : '' }}>Lain-Lain</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Kota / Kabupaten <span class="text-rose-500">*</span></label>
                        <input type="text" name="city" value="{{ old('city', $partner->city) }}" required
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm text-slate-900 focus:outline-hidden focus:border-teal-600 focus:ring-3 focus:ring-teal-500/20">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Alamat Lengkap Kantor</label>
                    <textarea name="address" rows="2" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm text-slate-900 focus:outline-hidden focus:border-teal-600">{{ old('address', $partner->address) }}</textarea>
                </div>
            </div>

            <!-- PIC Info -->
            <div class="space-y-4 pt-4 border-t border-slate-100">
                <h3 class="text-base font-bold text-slate-900 border-b border-slate-100 pb-3">Narahubung Mitra (PIC Resmi)</h3>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Nama Narahubung</label>
                        <input type="text" name="pic_name" value="{{ old('pic_name', $partner->pic_name) }}"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm text-slate-900 focus:outline-hidden focus:border-teal-600">
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Nomor Telepon / WhatsApp</label>
                        <input type="text" name="pic_phone" value="{{ old('pic_phone', $partner->pic_phone) }}"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm text-slate-900 focus:outline-hidden focus:border-teal-600">
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Alamat Email PIC</label>
                        <input type="email" name="pic_email" value="{{ old('pic_email', $partner->pic_email) }}"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm text-slate-900 focus:outline-hidden focus:border-teal-600">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Catatan Tambahan / Profil Singkat</label>
                    <textarea name="notes" rows="2" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm text-slate-900 focus:outline-hidden focus:border-teal-600">{{ old('notes', $partner->notes) }}</textarea>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Status Kemitraan</label>
                    <select name="status" class="w-full sm:w-48 px-4 py-2.5 rounded-xl border border-slate-200 text-sm text-slate-900 focus:outline-hidden focus:border-teal-600">
                        <option value="aktif" {{ old('status', $partner->status) === 'aktif' ? 'selected' : '' }}>Aktif</option>
                        <option value="nonaktif" {{ old('status', $partner->status) === 'nonaktif' ? 'selected' : '' }}>Nonaktif</option>
                    </select>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="pt-6 border-t border-slate-100 flex items-center justify-end gap-3">
                <a href="{{ route('partners.show', $partner) }}" class="px-5 py-2.5 rounded-xl border border-slate-200 text-slate-600 text-xs font-bold hover:bg-slate-50 transition-colors">
                    Batal
                </a>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-teal-700 hover:bg-teal-800 text-white text-xs font-bold shadow-sm transition-colors">
                    Simpan Perubahan Mitra
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
