@extends('layouts.app')

@section('title', 'Template Checklist Persyaratan')
@section('page-title', 'Master Template Persyaratan Mitra')
@section('page-subtitle', 'Daftar berkas kelengkapan yang otomatis dibuat saat Humas mengajukan MoU berdasarkan kategori mitra')

@section('content')
<div class="space-y-6" x-data="{ 
    modalOpen: false, 
    editMode: false, 
    formAction: '{{ route('templates.store') }}',
    formData: { id: '', partner_category: @js($selectedCategory), document_name: '', is_mandatory: true, description: '', order_index: 0 },
    openCreate() {
        this.editMode = false;
        this.formAction = '{{ route('templates.store') }}';
        this.formData = { id: '', partner_category: @js($selectedCategory), document_name: '', is_mandatory: true, description: '', order_index: {{ $templates->count() + 1 }} };
        this.modalOpen = true;
    },
    openEdit(item) {
        this.editMode = true;
        this.formAction = '/templates/' + item.id;
        this.formData = { ...item };
        this.modalOpen = true;
    }
}">
    <!-- Category Tabs Navigation -->
    <div class="bg-white rounded-2xl p-2 border border-slate-200/80 shadow-xs flex flex-wrap gap-2">
        <a href="{{ route('templates.index', ['category' => 'pendidikan']) }}" 
           class="px-4 py-2.5 rounded-xl text-xs font-bold transition-all flex items-center gap-2 {{ $selectedCategory === 'pendidikan' ? 'bg-teal-700 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100' }}">
            <span>Institusi Pendidikan</span>
            <span class="px-2 py-0.5 rounded-full text-[10px] {{ $selectedCategory === 'pendidikan' ? 'bg-teal-800 text-teal-100' : 'bg-slate-200 text-slate-700' }}">
                {{ $categoryCounts['pendidikan'] }}
            </span>
        </a>

        <a href="{{ route('templates.index', ['category' => 'faskes']) }}" 
           class="px-4 py-2.5 rounded-xl text-xs font-bold transition-all flex items-center gap-2 {{ $selectedCategory === 'faskes' ? 'bg-teal-700 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100' }}">
            <span>Faskes / Rujukan / Asuransi</span>
            <span class="px-2 py-0.5 rounded-full text-[10px] {{ $selectedCategory === 'faskes' ? 'bg-teal-800 text-teal-100' : 'bg-slate-200 text-slate-700' }}">
                {{ $categoryCounts['faskes'] }}
            </span>
        </a>

        <a href="{{ route('templates.index', ['category' => 'vendor']) }}" 
           class="px-4 py-2.5 rounded-xl text-xs font-bold transition-all flex items-center gap-2 {{ $selectedCategory === 'vendor' ? 'bg-teal-700 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100' }}">
            <span>Penyedia / Vendor Alkes / Obat</span>
            <span class="px-2 py-0.5 rounded-full text-[10px] {{ $selectedCategory === 'vendor' ? 'bg-teal-800 text-teal-100' : 'bg-slate-200 text-slate-700' }}">
                {{ $categoryCounts['vendor'] }}
            </span>
        </a>

        <a href="{{ route('templates.index', ['category' => 'pemerintah']) }}" 
           class="px-4 py-2.5 rounded-xl text-xs font-bold transition-all flex items-center gap-2 {{ $selectedCategory === 'pemerintah' ? 'bg-teal-700 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100' }}">
            <span>Instansi Pemerintah</span>
            <span class="px-2 py-0.5 rounded-full text-[10px] {{ $selectedCategory === 'pemerintah' ? 'bg-teal-800 text-teal-100' : 'bg-slate-200 text-slate-700' }}">
                {{ $categoryCounts['pemerintah'] }}
            </span>
        </a>

        <a href="{{ route('templates.index', ['category' => 'lainnya']) }}" 
           class="px-4 py-2.5 rounded-xl text-xs font-bold transition-all flex items-center gap-2 {{ $selectedCategory === 'lainnya' ? 'bg-teal-700 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100' }}">
            <span>Lainnya / Umum</span>
            <span class="px-2 py-0.5 rounded-full text-[10px] {{ $selectedCategory === 'lainnya' ? 'bg-teal-800 text-teal-100' : 'bg-slate-200 text-slate-700' }}">
                {{ $categoryCounts['lainnya'] ?? 0 }}
            </span>
        </a>
    </div>

    <!-- Header & Action -->
    <div class="flex items-center justify-between">
        <div>
            <h3 class="text-base font-bold text-slate-900 capitalize">Persyaratan Standar Mitra {{ $selectedCategory }}</h3>
            <p class="text-xs text-slate-500">Berkas bertanda <span class="text-rose-600 font-bold">Wajib</span> menjadi syarat mutlak (*Gate*) sebelum MoU diizinkan lanjut ke Tahap 3 (Drafting Hukum).</p>
        </div>

        @if(auth()->user()->isAdmin())
        <button @click="openCreate()" class="px-4 py-2.5 rounded-xl bg-teal-700 hover:bg-teal-800 text-white font-bold text-xs shadow-sm flex items-center gap-2 transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
            <span>Tambah Dokumen Standar</span>
        </button>
        @endif
    </div>

    <!-- Template Table -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-slate-700">
                <thead class="bg-slate-50/80 border-b border-slate-200/80 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-6 py-4 w-16 text-center">Urutan</th>
                        <th class="px-6 py-4">Nama Dokumen Persyaratan</th>
                        <th class="px-6 py-4">Keterangan / Panduan</th>
                        <th class="px-6 py-4 text-center">Sifat Berkas</th>
                        <th class="px-6 py-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($templates as $item)
                    <tr class="hover:bg-slate-50/50 transition-colors">
                        <td class="px-6 py-4 text-center font-mono font-bold text-slate-400 text-xs">
                            #{{ $item->order_index }}
                        </td>
                        <td class="px-6 py-4">
                            <p class="font-bold text-slate-900">{{ $item->document_name }}</p>
                        </td>
                        <td class="px-6 py-4 text-xs text-slate-500">
                            {{ $item->description ?: '-' }}
                        </td>
                        <td class="px-6 py-4 text-center">
                            @if($item->is_mandatory)
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                    Wajib (Gate)
                                </span>
                            @else
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-slate-100 text-slate-600">
                                    Opsional
                                </span>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-right">
                            <div class="flex items-center justify-end gap-2">
                                @if(auth()->user()->isAdmin())
                                <button @click="openEdit({{ $item->toJson() }})" class="p-1.5 rounded-lg text-slate-500 hover:text-teal-700 hover:bg-teal-50 transition-colors" title="Ubah Item">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                                </button>

                                <form method="POST" action="{{ route('templates.destroy', $item) }}" onsubmit="return confirm('Hapus persyaratan standar ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition-colors" title="Hapus Item">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                    </button>
                                </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="px-6 py-8 text-center text-xs text-slate-400">Belum ada template persyaratan untuk kategori ini.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal Create / Edit Template -->
    <div x-show="modalOpen" 
         x-cloak 
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
        <div @click.outside="modalOpen = false" class="bg-white rounded-3xl shadow-2xl border border-slate-100 max-w-lg w-full overflow-hidden">
            <div class="px-6 py-5 border-b border-slate-100 flex items-center justify-between">
                <h3 class="font-bold text-base text-slate-900" x-text="editMode ? 'Ubah Template Persyaratan' : 'Tambah Template Persyaratan'"></h3>
                <button @click="modalOpen = false" class="text-slate-400 hover:text-slate-600">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>

            <form :action="formAction" method="POST" class="p-6 space-y-4">
                @csrf
                <template x-if="editMode">
                    <input type="hidden" name="_method" value="PUT">
                </template>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">Kategori Mitra</label>
                    <select name="partner_category" x-model="formData.partner_category" required
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-teal-600 focus:outline-hidden">
                        <option value="pendidikan">Institusi Pendidikan</option>
                        <option value="faskes">Faskes / Rujukan / Asuransi</option>
                        <option value="vendor">Penyedia / Vendor Alkes / Obat</option>
                        <option value="pemerintah">Instansi Pemerintah</option>
                        <option value="lainnya">Lain-Lain</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">Nama Dokumen Persyaratan</label>
                    <input type="text" name="document_name" x-model="formData.document_name" required placeholder="Contoh: Salinan Akreditasi Program Studi"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-teal-600 focus:outline-hidden">
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">Keterangan / Panduan Pemenuhan</label>
                    <textarea name="description" x-model="formData.description" rows="2" placeholder="Penjelasan berkas atau format yang dapat diterima"
                              class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-teal-600 focus:outline-hidden"></textarea>
                </div>

                <div class="grid grid-cols-2 gap-3 items-center pt-1">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">Nomor Urut</label>
                        <input type="number" name="order_index" x-model="formData.order_index" min="0"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-teal-600 focus:outline-hidden">
                    </div>
                    <div class="pt-5">
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="is_mandatory" value="1" x-model="formData.is_mandatory" class="w-4 h-4 rounded-sm text-teal-600 border-slate-300">
                            <span class="text-xs font-bold text-slate-800">Wajib Dipenuhi (Gate)</span>
                        </label>
                    </div>
                </div>

                <div class="pt-4 flex items-center justify-end gap-3 border-t border-slate-100">
                    <button type="button" @click="modalOpen = false" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 text-xs font-bold hover:bg-slate-50">
                        Batal
                    </button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-teal-700 hover:bg-teal-800 text-white text-xs font-bold shadow-xs">
                        Simpan Template
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
