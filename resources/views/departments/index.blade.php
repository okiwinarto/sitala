@extends('layouts.app')

@section('title', 'Unit Pengusung RSD')
@section('page-title', 'Unit Pengusung (Departemen)')
@section('page-subtitle', 'Daftar bidang, bagian, dan instalasi pemilik inisiatif kerja sama di RSD Sidawangi')

@section('content')
<div class="space-y-6" x-data="{ 
    modalOpen: false, 
    editMode: false, 
    formAction: '{{ route('departments.store') }}',
    formData: { id: '', name: '', code: '', head_name: '', head_nip: '', phone: '', description: '', is_active: true },
    openCreate() {
        this.editMode = false;
        this.formAction = '{{ route('departments.store') }}';
        this.formData = { id: '', name: '', code: '', head_name: '', head_nip: '', phone: '', description: '', is_active: true };
        this.modalOpen = true;
    },
    openEdit(dept) {
        this.editMode = true;
        this.formAction = '/departments/' + dept.id;
        this.formData = { ...dept };
        this.modalOpen = true;
    }
}">
    <!-- Top Action Bar -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-purple-100 text-purple-700 flex items-center justify-center font-bold">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path></svg>
            </div>
            <div>
                <h3 class="text-base font-bold text-slate-900">Daftar Unit Kerja Pengusung</h3>
                <p class="text-xs text-slate-500">Total {{ $departments->count() }} unit kerja terdaftar</p>
            </div>
        </div>

        @if(auth()->user()->isAdmin())
        <button @click="openCreate()" class="px-4 py-2.5 rounded-xl bg-teal-700 hover:bg-teal-800 text-white font-bold text-xs shadow-sm flex items-center gap-2 transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
            <span>Tambah Unit Kerja Baru</span>
        </button>
        @endif
    </div>

    <!-- Departments Table -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-slate-700">
                <thead class="bg-slate-50/80 border-b border-slate-200/80 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-6 py-4">Kode & Nama Unit</th>
                        <th class="px-6 py-4">Kepala Unit & NIP</th>
                        <th class="px-6 py-4">Kontak / Telepon</th>
                        <th class="px-6 py-4 text-center">Staf Terkait</th>
                        <th class="px-6 py-4 text-center">MoU Aktif</th>
                        <th class="px-6 py-4 text-center">Status</th>
                        <th class="px-6 py-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($departments as $dept)
                    <tr class="hover:bg-slate-50/50 transition-colors">
                        <td class="px-6 py-4 font-semibold text-slate-900">
                            <div class="flex items-center gap-2.5">
                                <span class="px-2 py-0.5 rounded-md text-[10px] font-extrabold uppercase bg-purple-100 text-purple-800 border border-purple-200">
                                    {{ $dept->code }}
                                </span>
                                <div>
                                    <p class="font-bold text-slate-900">{{ $dept->name }}</p>
                                    @if($dept->description)
                                        <p class="text-xs text-slate-400 font-normal line-clamp-1">{{ $dept->description }}</p>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4 text-xs">
                            <p class="font-semibold text-slate-800">{{ $dept->head_name ?: '-' }}</p>
                            @if($dept->head_nip)
                                <p class="text-[11px] text-slate-400">NIP: {{ $dept->head_nip }}</p>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-xs text-slate-600">
                            {{ $dept->phone ?: '-' }}
                        </td>
                        <td class="px-6 py-4 text-center text-xs font-semibold text-slate-700">
                            {{ $dept->users_count }}
                        </td>
                        <td class="px-6 py-4 text-center">
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold {{ $dept->agreements_count > 0 ? 'bg-teal-100 text-teal-800' : 'bg-slate-100 text-slate-500' }}">
                                {{ $dept->agreements_count }} MoU
                            </span>
                        </td>
                        <td class="px-6 py-4 text-center">
                            @if($dept->is_active)
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">Aktif</span>
                            @else
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-rose-50 text-rose-700 border border-rose-200">Nonaktif</span>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-right">
                            <div class="flex items-center justify-end gap-2">
                                @if(auth()->user()->isAdmin())
                                <button @click="openEdit({{ $dept->toJson() }})" class="p-1.5 rounded-lg text-slate-500 hover:text-teal-700 hover:bg-teal-50 transition-colors" title="Ubah Unit">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                                </button>
                                
                                @if($dept->agreements_count === 0)
                                <form method="POST" action="{{ route('departments.destroy', $dept) }}" data-confirm-name="{{ $dept->name }}" onsubmit="return confirm('Hapus unit kerja ' + this.dataset.confirmName + '?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition-colors" title="Hapus Unit">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                    </button>
                                </form>
                                @endif
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="px-6 py-8 text-center text-xs text-slate-400">Belum ada data unit kerja.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal Create / Edit Unit -->
    <div x-show="modalOpen" 
         x-cloak 
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
        <div @click.outside="modalOpen = false" class="bg-white rounded-3xl shadow-2xl border border-slate-100 max-w-lg w-full overflow-hidden">
            <div class="px-6 py-5 border-b border-slate-100 flex items-center justify-between">
                <h3 class="font-bold text-base text-slate-900" x-text="editMode ? 'Ubah Data Unit Kerja' : 'Tambah Unit Kerja Baru'"></h3>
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
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">Nama Unit Kerja</label>
                    <input type="text" name="name" x-model="formData.name" required placeholder="Contoh: Bagian Diklat & Penelitian"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-teal-600 focus:outline-hidden">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">Kode Unit</label>
                        <input type="text" name="code" x-model="formData.code" required placeholder="DIKLAT"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm uppercase focus:border-teal-600 focus:outline-hidden">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">Telepon / Ext</label>
                        <input type="text" name="phone" x-model="formData.phone" placeholder="0231-888..."
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-teal-600 focus:outline-hidden">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">Nama Kepala Unit</label>
                        <input type="text" name="head_name" x-model="formData.head_name" placeholder="Nama & Gelar"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-teal-600 focus:outline-hidden">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">NIP Kepala Unit</label>
                        <input type="text" name="head_nip" x-model="formData.head_nip" placeholder="1980..."
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-teal-600 focus:outline-hidden">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">Deskripsi / Ruang Lingkup</label>
                    <textarea name="description" x-model="formData.description" rows="2" placeholder="Fungsi dan tanggung jawab unit terkait kemitraan"
                              class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-teal-600 focus:outline-hidden"></textarea>
                </div>

                <template x-if="editMode">
                    <div class="flex items-center gap-2 pt-1">
                        <input type="checkbox" name="is_active" value="1" x-model="formData.is_active" id="dept_active" class="w-4 h-4 rounded-sm text-teal-600 border-slate-300">
                        <label for="dept_active" class="text-xs font-bold text-slate-700 cursor-pointer">Unit Kerja Masih Aktif Beroperasi</label>
                    </div>
                </template>

                <div class="pt-4 flex items-center justify-end gap-3 border-t border-slate-100">
                    <button type="button" @click="modalOpen = false" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 text-xs font-bold hover:bg-slate-50">
                        Batal
                    </button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-teal-700 hover:bg-teal-800 text-white text-xs font-bold shadow-xs">
                        Simpan Data Unit
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
