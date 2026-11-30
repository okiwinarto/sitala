@extends('layouts.app')

@section('title', 'Inisiasi Usulan MoU Baru')
@section('page-title', 'Inisiasi Usulan Kerja Sama (Tahap 1)')
@section('page-subtitle', 'Daftarkan draf usulan MoU baru. Checklist berkas persyaratan akan dibuat otomatis berdasarkan kategori mitra.')

@section('content')
<div class="max-w-3xl mx-auto" x-data="{
    partnerId: @js(old('partner_id', '')),
    title: @js(old('title', '')),
    duplicateWarning: null,
    async checkDuplicate() {
        if (!this.partnerId) {
            this.duplicateWarning = null;
            return;
        }
        try {
            const res = await fetch(`{{ route('agreements.check-duplicate') }}?partner_id=${this.partnerId}&title=${encodeURIComponent(this.title)}`);
            const data = await res.json();
            if (data.has_duplicate) {
                this.duplicateWarning = data.agreement;
            } else {
                this.duplicateWarning = null;
            }
        } catch (e) {
            this.duplicateWarning = null;
        }
    }
}">
    <!-- Anti-Duplication Warning Banner -->
    <div x-show="duplicateWarning" x-cloak class="mb-6 p-4 rounded-2xl bg-amber-50 border border-amber-300 text-amber-900 shadow-sm transition-all">
        <div class="flex items-start gap-3">
            <div class="p-2 rounded-xl bg-amber-100 text-amber-700 shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
            </div>
            <div>
                <h4 class="font-bold text-sm text-amber-950">Peringatan: Potensi Duplikasi Kerja Sama</h4>
                <p class="text-xs text-amber-800 mt-1">
                    Mitra yang Anda pilih saat ini telah memiliki dokumen MoU <strong x-text="duplicateWarning ? duplicateWarning.reference_no : ''"></strong>
                    <template x-if="duplicateWarning && (duplicateWarning.official_no || duplicateWarning.partner_official_no)">
                        <span class="font-mono font-bold">
                            (<template x-if="duplicateWarning.official_no"><span class="text-teal-950">RSD: <span x-text="duplicateWarning.official_no"></span></span></template><template x-if="duplicateWarning.official_no && duplicateWarning.partner_official_no"><span> | </span></template><template x-if="duplicateWarning.partner_official_no"><span class="text-indigo-950">Mitra: <span x-text="duplicateWarning.partner_official_no"></span></span></template>)
                        </span>
                    </template>: 
                    "<span x-text="duplicateWarning ? duplicateWarning.title : ''"></span>" 
                    dengan status <strong x-text="duplicateWarning ? duplicateWarning.status.toUpperCase() : ''"></strong> 
                    (Tahap: <span x-text="duplicateWarning ? duplicateWarning.stage : ''"></span>).
                </p>
                <p class="text-xs text-amber-700 mt-1">
                    Pastikan usulan ini memiliki ruang lingkup berbeda, atau pertimbangkan untuk melakukan perpanjangan/adendum daripada membuat MoU baru.
                </p>
            </div>
        </div>
    </div>

    <!-- Form Container -->
    <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/80 shadow-xs">
        <form method="POST" action="{{ route('agreements.store') }}" class="space-y-6">
            @csrf

            <!-- Header Info -->
            <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Formulir Penjajakan Awal</h3>
                    <p class="text-xs text-slate-500">Nomor Registrasi Sistem Otomatis</p>
                </div>
                <div class="px-3.5 py-1.5 rounded-xl bg-teal-50 border border-teal-200 text-teal-800 font-mono font-bold text-xs">
                    {{ $nextRefNo }}
                </div>
            </div>

            <!-- Main Fields -->
            <div class="space-y-4">
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Judul Usulan Kerja Sama (MoU) <span class="text-rose-500">*</span></label>
                    <input type="text" name="title" x-model="title" @input.debounce.500ms="checkDuplicate()" value="{{ old('title') }}" required 
                           placeholder="Contoh: Kerja Sama Penyelenggaraan Pendidikan Klinis Mahasiswa Kedokteran"
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm text-slate-900 focus:outline-hidden focus:border-teal-600 focus:ring-3 focus:ring-teal-500/20">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Mitra Kerja Sama <span class="text-rose-500">*</span></label>
                        <select name="partner_id" x-model="partnerId" @change="checkDuplicate()" required 
                                class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm text-slate-900 focus:outline-hidden focus:border-teal-600">
                            <option value="">-- Pilih Mitra Instansi --</option>
                            @foreach($partners as $p)
                                <option value="{{ $p->id }}" {{ old('partner_id') == $p->id ? 'selected' : '' }}>
                                    [{{ ucfirst($p->category) }}] {{ $p->name }}
                                </option>
                            @endforeach
                        </select>
                        <span class="text-[11px] text-slate-400 mt-1 block">Template checklist akan disesuaikan dengan kategori mitra ini.</span>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Unit Pengusung Internal RSD <span class="text-rose-500">*</span></label>
                        <select name="department_id" required 
                                class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm text-slate-900 focus:outline-hidden focus:border-teal-600">
                            <option value="">-- Pilih Bagian / Bidang Pengusung --</option>
                            @foreach($departments as $d)
                                <option value="{{ $d->id }}" {{ old('department_id') == $d->id ? 'selected' : '' }}>
                                    [{{ $d->code }}] {{ $d->name }}
                                </option>
                            @endforeach
                        </select>
                        <span class="text-[11px] text-slate-400 mt-1 block">Unit pemilik kebutuhan operasional kerja sama.</span>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Kategori Kerja Sama <span class="text-rose-500">*</span></label>
                        <select name="category" required class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm text-slate-900 focus:outline-hidden focus:border-teal-600">
                            <option value="Pendidikan & Penelitian" {{ old('category') === 'Pendidikan & Penelitian' ? 'selected' : '' }}>Pendidikan & Riset</option>
                            <option value="Pelayanan Rujukan Medis" {{ old('category') === 'Pelayanan Rujukan Medis' ? 'selected' : '' }}>Pelayanan & Rujukan</option>
                            <option value="Pengadaan Farmasi & Alkes" {{ old('category') === 'Pengadaan Farmasi & Alkes' ? 'selected' : '' }}>Pengadaan Alkes/Obat</option>
                            <option value="Tata Kelola & Manajemen" {{ old('category') === 'Tata Kelola & Manajemen' ? 'selected' : '' }}>Tata Kelola & IT</option>
                            <option value="Lainnya" {{ old('category') === 'Lainnya' ? 'selected' : '' }}>Lainnya</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Rencana Durasi</label>
                        <select name="planned_duration_months" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm text-slate-900 focus:outline-hidden focus:border-teal-600">
                            <option value="12" {{ old('planned_duration_months') == 12 ? 'selected' : '' }}>1 Tahun (12 Bulan)</option>
                            <option value="24" {{ old('planned_duration_months') == 24 ? 'selected' : '' }}>2 Tahun (24 Bulan)</option>
                            <option value="36" {{ old('planned_duration_months') == 36 ? 'selected' : '' }}>3 Tahun (36 Bulan)</option>
                            <option value="60" {{ old('planned_duration_months') == 60 ? 'selected' : '' }}>5 Tahun (60 Bulan)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Target Penyelesaian</label>
                        <input type="date" name="target_completion_date" value="{{ old('target_completion_date') }}"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm text-slate-900 focus:outline-hidden focus:border-teal-600">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Ruang Lingkup Awal Kerja Sama <span class="text-rose-500">*</span></label>
                    <textarea name="scope" rows="3" required placeholder="Jelaskan maksud, tujuan, hak, dan kewajiban garis besar yang disepakati kedua belah pihak..."
                              class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm text-slate-900 focus:outline-hidden focus:border-teal-600">{{ old('scope') }}</textarea>
                    <span class="text-[11px] text-slate-400 mt-1 block">Syarat mutlak (*Gate Tahap 1*) untuk melangkah ke tahap pengumpulan berkas persyaratan.</span>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Tagging Akreditasi STARKES (Opsional)</label>
                    <input type="text" name="accreditation_tag" value="{{ old('accreditation_tag') }}" placeholder="Contoh: STARKES-KPS / TKRS"
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm text-slate-900 focus:outline-hidden focus:border-teal-600">
                    <span class="text-[11px] text-slate-400 mt-1 block">Membantu pengelompokan bukti telusur saat visitasi akreditasi RS.</span>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="pt-6 border-t border-slate-100 flex items-center justify-end gap-3">
                <a href="{{ route('agreements.process') }}" class="px-5 py-2.5 rounded-xl border border-slate-200 text-slate-600 text-xs font-bold hover:bg-slate-50 transition-colors">
                    Batal
                </a>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-teal-700 hover:bg-teal-800 text-white text-xs font-bold shadow-sm transition-colors">
                    Inisiasi Usulan MoU
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
