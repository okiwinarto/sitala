@extends('layouts.app')

@section('title', 'Impor Data Eksisting MoU - SI TALA')
@section('page-title', 'Impor Data Eksisting MoU')
@section('page-subtitle', 'Migrasi data ratusan kerja sama lama ke dalam SI TALA RSD Sidawangi secara instan')

@section('content')
<div class="space-y-6">
    <!-- Back Button & Header Bar -->
    <div class="flex items-center justify-between">
        <a href="{{ route('agreements.active') }}" 
           class="inline-flex items-center gap-2 text-xs font-bold text-slate-600 hover:text-teal-700 transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
            <span>Kembali ke Pemantauan MoU Aktif</span>
        </a>

        <a href="{{ route('agreements.import.template') }}" 
           class="px-4 py-2.5 rounded-2xl bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200/90 font-bold text-xs shadow-xs flex items-center gap-2 transition-all">
            <svg class="w-4 h-4 text-emerald-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
            <span>Unduh Template Resmi Excel (.xlsx)</span>
        </a>
    </div>

    <!-- Error / Invalid Rows Alert (If Any) -->
    @if(session('invalid_rows') && count(session('invalid_rows')) > 0)
        <div class="bg-amber-50 rounded-3xl p-6 border border-amber-200 shadow-xs space-y-3">
            <div class="flex items-center gap-2 text-amber-800">
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                <h4 class="font-extrabold text-sm">Terdapat {{ count(session('invalid_rows')) }} Baris Data yang Dilewati / Perlu Diperbaiki</h4>
            </div>
            <p class="text-xs text-amber-700">Baris data di bawah ini tidak dapat diimpor karena tidak memenuhi format validasi. Baris yang valid lainnya telah berhasil disimpan ke database.</p>

            <div class="divide-y divide-amber-200/60 max-h-60 overflow-y-auto pr-2">
                @foreach(session('invalid_rows') as $err)
                    <div class="py-2.5 text-xs">
                        <span class="font-bold text-amber-900">Baris ke-{{ $err['row'] }}: {{ $err['title'] }} ({{ $err['partner'] }})</span>
                        <ul class="list-disc list-inside text-[11px] text-amber-800 mt-1 pl-1">
                            @foreach($err['errors'] as $msg)
                                <li>{{ $msg }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- LEFT: Upload Card (1 Col) -->
        <div class="lg:col-span-1 bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/80 shadow-xs space-y-6">
            <div>
                <h4 class="font-extrabold text-base text-slate-900">Unggah File Spreadsheet</h4>
                <p class="text-xs text-slate-500 mt-1">Mendukung format Microsoft Excel (<strong>.xlsx</strong>, <strong>.xls</strong>) atau Comma Separated Values (<strong>.csv</strong>) hingga 10 MB.</p>
            </div>

            <!-- Download Template Banner -->
            <div class="p-4 rounded-2xl bg-teal-50/70 border border-teal-100 flex items-start gap-3">
                <div class="w-8 h-8 rounded-xl bg-teal-100 text-teal-800 flex items-center justify-center shrink-0 font-bold">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                </div>
                <div>
                    <h5 class="text-xs font-bold text-teal-900">Gunakan Format Resmi RSUD</h5>
                    <p class="text-[11px] text-teal-700 mt-0.5">Disarankan menggunakan berkas template resmi yang telah menyertakan contoh pengisian.</p>
                    <a href="{{ route('agreements.import.template') }}" class="text-xs font-extrabold text-teal-800 hover:text-teal-950 underline mt-1.5 inline-block">
                        Unduh Template (.xlsx) ↓
                    </a>
                </div>
            </div>

            <!-- Upload Form -->
            <form method="POST" action="{{ route('agreements.import.process') }}" enctype="multipart/form-data" class="space-y-4">
                @csrf

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                        Pilih Berkas Spreadsheet <span class="text-rose-500">*</span>
                    </label>
                    <input type="file" name="file" accept=".xlsx,.xls,.csv,.txt" required
                           class="w-full text-xs text-slate-500 file:mr-3 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-teal-50 file:text-teal-700 hover:file:bg-teal-100 cursor-pointer">
                    @error('file')
                        <p class="text-xs text-rose-600 mt-1 font-semibold">{{ $message }}</p>
                    @enderror
                </div>

                <div class="pt-3 border-t border-slate-100">
                    <button type="submit" class="w-full py-3 rounded-2xl bg-teal-700 hover:bg-teal-800 text-white font-extrabold text-xs shadow-xs transition-colors flex items-center justify-center gap-2 cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"></path></svg>
                        <span>Mulai Impor Data Massal</span>
                    </button>
                </div>
            </form>
        </div>

        <!-- RIGHT: Technical Guidance & Rules (2 Cols) -->
        <div class="lg:col-span-2 bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/80 shadow-xs space-y-6">
            <div>
                <h4 class="font-extrabold text-base text-slate-900">Petunjuk Format Kolom Spreadsheet</h4>
                <p class="text-xs text-slate-500 mt-1">Susunan kolom harus mengikuti urutan berikut agar sistem dapat memetakan data dengan benar:</p>
            </div>

            <div class="overflow-x-auto rounded-2xl border border-slate-100">
                <table class="w-full text-left text-xs border-collapse">
                    <thead>
                        <tr class="bg-slate-50 text-slate-600 font-bold uppercase text-[10px] border-b border-slate-100">
                            <th class="py-2.5 px-3">Kolom</th>
                            <th class="py-2.5 px-3">Nama Kolom</th>
                            <th class="py-2.5 px-3">Wajib?</th>
                            <th class="py-2.5 px-3">Format / Nilai yang Diterima</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr>
                            <td class="py-2.5 px-3 font-mono font-bold text-slate-500">A</td>
                            <td class="py-2.5 px-3 font-semibold text-slate-800">No</td>
                            <td class="py-2.5 px-3 text-slate-400">Opsional</td>
                            <td class="py-2.5 px-3 text-slate-600">Angka nomor urut (1, 2, 3...)</td>
                        </tr>
                        <tr>
                            <td class="py-2.5 px-3 font-mono font-bold text-slate-500">B</td>
                            <td class="py-2.5 px-3 font-semibold text-slate-800">Nama Mitra</td>
                            <td class="py-2.5 px-3 font-bold text-rose-600">Wajib</td>
                            <td class="py-2.5 px-3 text-slate-600">Nama lengkap instansi mitra. Jika belum terdaftar, sistem akan otomatis mendaftarkannya sebagai mitra baru.</td>
                        </tr>
                        <tr>
                            <td class="py-2.5 px-3 font-mono font-bold text-slate-500">C</td>
                            <td class="py-2.5 px-3 font-semibold text-slate-800">Kategori Mitra</td>
                            <td class="py-2.5 px-3 text-slate-400">Opsional</td>
                            <td class="py-2.5 px-3 text-slate-600"><code>faskes</code>, <code>pendidikan</code>, <code>vendor</code>, <code>pemerintah</code>, atau <code>lainnya</code> (bisa juga diisi <code>umum</code>/<code>pemerintahan</code>)</td>
                        </tr>
                        <tr>
                            <td class="py-2.5 px-3 font-mono font-bold text-slate-500">D</td>
                            <td class="py-2.5 px-3 font-semibold text-slate-800">Kode Unit Pengusung</td>
                            <td class="py-2.5 px-3 font-bold text-rose-600">Wajib</td>
                            <td class="py-2.5 px-3 text-slate-600">Kode unit kerja RSD Sidawangi (contoh: <code>DIKLAT</code>, <code>YANMED</code>, <code>FARMASI</code>, <code>HUMAS</code>)</td>
                        </tr>
                        <tr>
                            <td class="py-2.5 px-3 font-mono font-bold text-slate-500">E</td>
                            <td class="py-2.5 px-3 font-semibold text-slate-800">Judul Kerja Sama</td>
                            <td class="py-2.5 px-3 font-bold text-rose-600">Wajib</td>
                            <td class="py-2.5 px-3 text-slate-600">Judul resmi naskah perjanjian kerja sama</td>
                        </tr>
                        <tr>
                            <td class="py-2.5 px-3 font-mono font-bold text-slate-500">F</td>
                            <td class="py-2.5 px-3 font-semibold text-slate-800">Nomor Resmi MoU RSD Sidawangi</td>
                            <td class="py-2.5 px-3 font-bold text-rose-600">Wajib</td>
                            <td class="py-2.5 px-3 text-slate-600">Nomor naskah dinas resmi dari pihak RSD Sidawangi (contoh: <code>045/MoU/RSUD/2024</code>)</td>
                        </tr>
                        <tr>
                            <td class="py-2.5 px-3 font-mono font-bold text-slate-500">G</td>
                            <td class="py-2.5 px-3 font-semibold text-slate-800">Nomor Resmi MoU Mitra</td>
                            <td class="py-2.5 px-3 text-slate-400">Opsional</td>
                            <td class="py-2.5 px-3 text-slate-600">Nomor naskah resmi dari pihak mitra / instansi luar (contoh: <code>112/DIR/MITRA/2024</code>). Dapat dikosongkan.</td>
                        </tr>
                        <tr>
                            <td class="py-2.5 px-3 font-mono font-bold text-slate-500">H</td>
                            <td class="py-2.5 px-3 font-semibold text-slate-800">Tanggal Mulai</td>
                            <td class="py-2.5 px-3 font-bold text-rose-600">Wajib</td>
                            <td class="py-2.5 px-3 text-slate-600">Format tanggal <code>YYYY-MM-DD</code> (contoh: <code>2024-01-15</code>)</td>
                        </tr>
                        <tr>
                            <td class="py-2.5 px-3 font-mono font-bold text-slate-500">I</td>
                            <td class="py-2.5 px-3 font-semibold text-slate-800">Tanggal Berakhir</td>
                            <td class="py-2.5 px-3 font-bold text-rose-600">Wajib</td>
                            <td class="py-2.5 px-3 text-slate-600">Format tanggal <code>YYYY-MM-DD</code> (contoh: <code>2026-01-14</code>)</td>
                        </tr>
                        <tr>
                            <td class="py-2.5 px-3 font-mono font-bold text-slate-500">J</td>
                            <td class="py-2.5 px-3 font-semibold text-slate-800">Durasi (Bulan)</td>
                            <td class="py-2.5 px-3 text-slate-400">Opsional</td>
                            <td class="py-2.5 px-3 text-slate-600">Angka durasi dalam bulan (contoh: 12, 24, 36). Default: 12</td>
                        </tr>
                        <tr>
                            <td class="py-2.5 px-3 font-mono font-bold text-slate-500">K</td>
                            <td class="py-2.5 px-3 font-semibold text-slate-800">Auto Renewal</td>
                            <td class="py-2.5 px-3 text-slate-400">Opsional</td>
                            <td class="py-2.5 px-3 text-slate-600">Isi <code>YA</code> jika MoU memiliki klausul perpanjangan otomatis, atau <code>TIDAK</code></td>
                        </tr>
                        <tr>
                            <td class="py-2.5 px-3 font-mono font-bold text-slate-500">L</td>
                            <td class="py-2.5 px-3 font-semibold text-slate-800">Masa Sanggah Hari</td>
                            <td class="py-2.5 px-3 text-slate-400">Opsional</td>
                            <td class="py-2.5 px-3 text-slate-600">Jumlah hari sebelum berakhir untuk pemberitahuan (default: 30)</td>
                        </tr>
                        <tr>
                            <td class="py-2.5 px-3 font-mono font-bold text-slate-500">M</td>
                            <td class="py-2.5 px-3 font-semibold text-slate-800">Ruang Lingkup</td>
                            <td class="py-2.5 px-3 text-slate-400">Opsional</td>
                            <td class="py-2.5 px-3 text-slate-600">Ringkasan ruang lingkup atau deskripsi kesepakatan</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Notes & Rules -->
            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80 text-xs text-slate-600 space-y-1.5">
                <p class="font-bold text-slate-800">Aturan Pengimporan Otomatis Sistem:</p>
                <ul class="list-disc list-inside space-y-1 text-[11px] text-slate-500">
                    <li>Sistem mendukung dua jenis nomor resmi: <strong>Nomor Resmi RSD Sidawangi</strong> (Kolom F) dan <strong>Nomor Resmi MoU Mitra</strong> (Kolom G). Berkas template lama (12 kolom) tetap didukung secara otomatis (*backward-compatible*).</li>
                    <li>Seluruh data yang diimpor akan langsung berstatus <strong>MoU Aktif (Tahap 6: Selesai / Aktif)</strong> jika tanggal berakhir belum lewat.</li>
                    <li>Jika tanggal berakhir sudah lewat pada saat diimpor, sistem secara cerdas akan menetapkan status sebagai <strong>Kedaluwarsa</strong>.</li>
                    <li>Sistem akan meng-generate nomor referensi registrasi internal (contoh: <code>TALA/2026/0001</code>) untuk setiap baris data yang diimpor secara otomatis.</li>
                    <li>Setiap aktivitas impor tercatat permanen pada Log Audit Sistem.</li>
                </ul>
            </div>
        </div>
    </div>
</div>
@endsection
