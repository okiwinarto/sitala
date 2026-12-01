<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portal Unggah Berkas Mitra | RSD Sidawangi</title>
    <!-- Favicon -->
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}?v=1">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}?v=1">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}?v=1">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}?v=1">
    <meta name="theme-color" content="#0f766e">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
    </style>
</head>
<body class="bg-slate-50 text-slate-800 antialiased min-h-screen flex flex-col justify-between">
    <!-- Top Bar Header -->
    <header class="bg-white border-b border-slate-200 sticky top-0 z-30 shadow-sm">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 h-20 flex items-center justify-between">
            <div class="flex items-center space-x-3.5">
                <div class="w-12 h-12 rounded-xl bg-gradient-to-tr from-teal-700 to-emerald-500 flex items-center justify-center text-white font-extrabold text-xl shadow-md">
                    SW
                </div>
                <div>
                    <h1 class="text-base sm:text-lg font-bold text-slate-900 leading-tight">RSD SIDAWANGI</h1>
                    <p class="text-xs text-slate-500 font-medium">Pemerintah Daerah Provinsi Jawa Barat · Portal Berkas Mitra</p>
                </div>
            </div>
            <div class="hidden sm:flex items-center text-xs font-semibold text-emerald-700 bg-emerald-50 border border-emerald-200 rounded-full px-3.5 py-1.5">
                <svg class="w-4 h-4 mr-1.5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path></svg>
                Tautan Unggah Resmi & Aman
            </div>
        </div>
    </header>

    <!-- Main Content Container -->
    <main class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8 w-full flex-1">
        <!-- Notification Alert -->
        @if (session('success'))
            <div class="mb-6 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 flex items-start space-x-3 shadow-sm">
                <svg class="w-5 h-5 text-emerald-600 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                <div>
                    <h4 class="font-semibold text-sm">Unggahan Berhasil!</h4>
                    <p class="text-sm mt-0.5">{{ session('success') }}</p>
                </div>
            </div>
        @endif

        @if (session('error'))
            <div class="mb-6 p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 flex items-start space-x-3 shadow-sm">
                <svg class="w-5 h-5 text-rose-600 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                <div>
                    <h4 class="font-semibold text-sm">Terjadi Kendala</h4>
                    <p class="text-sm mt-0.5">{{ session('error') }}</p>
                </div>
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-6 p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 shadow-sm">
                <h4 class="font-semibold text-sm mb-1.5 flex items-center">
                    <svg class="w-4 h-4 mr-1 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    Mohon periksa kembali isian formulir:
                </h4>
                <ul class="list-disc list-inside text-xs space-y-1">
                    @foreach ($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Card Identitas Perjanjian Kerja Sama -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8 mb-8 relative overflow-hidden">
            <div class="absolute -right-12 -top-12 w-48 h-48 bg-teal-50 rounded-full opacity-60 pointer-events-none"></div>
            
            <div class="relative z-10">
                <div class="flex flex-wrap items-center justify-between gap-2 pb-4 mb-4 border-b border-slate-100">
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-teal-100 text-teal-800">
                        {{ $agreement->category }}
                    </span>
                    <div class="flex items-center gap-2 flex-wrap text-xs font-mono">
                        <span class="text-slate-500 font-medium">
                            No. Registrasi: <strong class="text-slate-800">{{ $agreement->reference_no }}</strong>
                        </span>
                        @if($agreement->official_no)
                            <span class="text-teal-800 font-medium bg-teal-50 px-2 py-0.5 rounded border border-teal-200">
                                No. RSD: <strong>{{ $agreement->official_no }}</strong>
                            </span>
                        @endif
                        @if($agreement->partner_official_no)
                            <span class="text-indigo-800 font-medium bg-indigo-50 px-2 py-0.5 rounded border border-indigo-200">
                                No. Mitra: <strong>{{ $agreement->partner_official_no }}</strong>
                            </span>
                        @endif
                    </div>
                </div>

                <h2 class="text-xl sm:text-2xl font-extrabold text-slate-900 leading-snug mb-3">
                    {{ $agreement->title }}
                </h2>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-3 text-sm">
                    <div class="bg-slate-50 p-3.5 rounded-xl border border-slate-100">
                        <span class="text-xs text-slate-500 block mb-0.5">Pihak Kedua (Mitra):</span>
                        <strong class="text-slate-800 font-semibold text-sm">{{ $agreement->partner->name }}</strong>
                    </div>
                    <div class="bg-slate-50 p-3.5 rounded-xl border border-slate-100">
                        <span class="text-xs text-slate-500 block mb-0.5">Unit Pengusung RSD:</span>
                        <strong class="text-slate-800 font-semibold text-sm">{{ $agreement->department->name }}</strong>
                    </div>
                    <div class="bg-slate-50 p-3.5 rounded-xl border border-slate-100">
                        <span class="text-xs text-slate-500 block mb-0.5">Masa Berlaku Tautan:</span>
                        <strong class="text-emerald-700 font-semibold text-sm">
                            {{ $agreement->guest_upload_token_expires_at ? $agreement->guest_upload_token_expires_at->format('d M Y, H:i') . ' WIB' : 'Aktif' }}
                        </strong>
                    </div>
                </div>

                <div class="mt-4 p-4 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-xs sm:text-sm flex items-start space-x-2.5">
                    <svg class="w-5 h-5 text-amber-600 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    <div>
                        <strong>Petunjuk untuk Mitra:</strong> Silakan unggah dokumen persyaratan yang diminta di bawah ini dalam format <strong>PDF</strong> atau <strong>DOCX</strong> (maksimal 10 MB per berkas). Berkas yang Anda unggah akan otomatis diverifikasi oleh tim Humas & Hukum RSD Sidawangi.
                    </div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
            <!-- Kolom Kiri: Checklist Dokumen Persyaratan -->
            <div class="lg:col-span-5 space-y-6">
                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="font-bold text-slate-900 text-base flex items-center">
                            <svg class="w-5 h-5 mr-2 text-teal-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"></path></svg>
                            Daftar Persyaratan
                        </h3>
                        <span class="text-xs font-semibold px-2.5 py-1 rounded-full bg-slate-100 text-slate-700">
                            {{ $agreement->requirements->where('is_fulfilled', true)->count() }} / {{ $agreement->requirements->count() }} Terpenuhi
                        </span>
                    </div>

                    @if ($agreement->requirements->isEmpty())
                        <p class="text-sm text-slate-500 italic py-4 text-center">Belum ada daftar persyaratan khusus yang ditentukan.</p>
                    @else
                        <div class="space-y-3">
                            @foreach ($agreement->requirements as $req)
                                <div class="p-3.5 rounded-xl border {{ $req->is_fulfilled ? 'bg-emerald-50/50 border-emerald-200' : 'bg-slate-50 border-slate-200' }} transition">
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="flex items-start space-x-2.5">
                                            @if ($req->is_fulfilled)
                                                <div class="w-5 h-5 rounded-full bg-emerald-500 text-white flex items-center justify-center flex-shrink-0 mt-0.5">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                                </div>
                                            @else
                                                <div class="w-5 h-5 rounded-full border-2 border-slate-300 flex-shrink-0 mt-0.5"></div>
                                            @endif
                                            <div>
                                                <p class="text-sm font-semibold {{ $req->is_fulfilled ? 'text-emerald-900' : 'text-slate-800' }}">
                                                    {{ $req->title }}
                                                    @if ($req->is_mandatory)
                                                        <span class="text-rose-500 text-xs font-bold" title="Wajib">*Wajib</span>
                                                    @endif
                                                </p>
                                                @if ($req->is_fulfilled)
                                                    <span class="text-xs text-emerald-700 block mt-0.5 font-medium">
                                                        ✓ Terpenuhi {{ $req->fulfilled_at ? '(' . $req->fulfilled_at->format('d/m/Y H:i') . ')' : '' }}
                                                    </span>
                                                @else
                                                    <span class="text-xs text-amber-700 block mt-0.5">
                                                        Menunggu unggahan berkas
                                                    </span>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                <!-- Berkas yang Sudah Pernah Diunggah -->
                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
                    <h4 class="font-bold text-slate-900 text-sm mb-3 flex items-center">
                        <svg class="w-4 h-4 mr-2 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path></svg>
                        Berkas Persyaratan yang Tersimpan
                    </h4>
                    @if ($agreement->documents->isEmpty())
                        <p class="text-xs text-slate-400 italic py-2">Belum ada berkas yang diunggah.</p>
                    @else
                        <div class="space-y-2 max-h-60 overflow-y-auto pr-1">
                            @foreach ($agreement->documents as $doc)
                                <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-100 flex items-center justify-between text-xs">
                                    <div class="min-w-0 pr-2">
                                        <p class="font-semibold text-slate-800 truncate">{{ $doc->title }}</p>
                                        <p class="text-slate-400 truncate">{{ $doc->file_name }} ({{ $doc->formattedFileSize() }})</p>
                                    </div>
                                    <span class="px-2 py-0.5 text-[10px] font-semibold rounded bg-slate-200 text-slate-700 flex-shrink-0">
                                        v{{ $doc->version }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

            <!-- Kolom Kanan: Formulir Unggah Berkas -->
            <div class="lg:col-span-7">
                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8">
                    <h3 class="font-bold text-slate-900 text-lg mb-1 flex items-center">
                        <svg class="w-5 h-5 mr-2 text-teal-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path></svg>
                        Formulir Unggah Berkas Mitra
                    </h3>
                    <p class="text-xs text-slate-500 mb-6">Unggah dokumen persyaratan legalitas, profil, atau berkas kerja sama lainnya.</p>

                    <form action="{{ route('portal.mitra.upload', $agreement->guest_upload_token) }}" method="POST" enctype="multipart/form-data" class="space-y-5">
                        @csrf

                        <!-- Identitas Pengunggah -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="uploader_name" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                                    Nama Lengkap Perwakilan <span class="text-rose-500">*</span>
                                </label>
                                <input type="text" id="uploader_name" name="uploader_name" required value="{{ old('uploader_name') }}"
                                    class="w-full text-sm rounded-xl border border-slate-300 focus:border-teal-500 focus:ring-teal-500 px-3.5 py-2.5 shadow-sm"
                                    placeholder="Contoh: Budi Santoso, S.Kom">
                            </div>
                            <div>
                                <label for="uploader_contact" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                                    Nomor Telepon / WhatsApp
                                </label>
                                <input type="text" id="uploader_contact" name="uploader_contact" value="{{ old('uploader_contact') }}"
                                    class="w-full text-sm rounded-xl border border-slate-300 focus:border-teal-500 focus:ring-teal-500 px-3.5 py-2.5 shadow-sm"
                                    placeholder="Contoh: 081234567890">
                            </div>
                        </div>

                        <!-- Pilihan Butir Persyaratan -->
                        <div>
                            <label for="requirement_id" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                                Butir Persyaratan yang Diunggah
                            </label>
                            <select id="requirement_id" name="requirement_id"
                                class="w-full text-sm rounded-xl border border-slate-300 focus:border-teal-500 focus:ring-teal-500 px-3.5 py-2.5 shadow-sm bg-white"
                                onchange="toggleCustomTitle(this.value)">
                                <option value="">-- Pilih Butir Persyaratan (atau Dokumen Tambahan Lainnya) --</option>
                                @foreach ($agreement->requirements as $req)
                                    <option value="{{ $req->id }}" {{ old('requirement_id') == $req->id ? 'selected' : '' }}>
                                        {{ $req->title }} {{ $req->is_fulfilled ? '(Sudah Ada - Unggah Ulang / Revisi)' : '(Belum Terpenuhi)' }}
                                    </option>
                                @endforeach
                                <option value="custom" {{ old('requirement_id') === 'custom' ? 'selected' : '' }}>
                                    + Dokumen Tambahan Lainnya (Di Luar Checklist)
                                </option>
                            </select>
                        </div>

                        <!-- Custom Title (hanya jika memilih custom) -->
                        <div id="custom_title_container" class="{{ old('requirement_id') === 'custom' ? 'block' : 'hidden' }}">
                            <label for="custom_title" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                                Judul / Nama Dokumen Tambahan
                            </label>
                            <input type="text" id="custom_title" name="custom_title" value="{{ old('custom_title') }}"
                                class="w-full text-sm rounded-xl border border-slate-300 focus:border-teal-500 focus:ring-teal-500 px-3.5 py-2.5 shadow-sm"
                                placeholder="Contoh: Surat Kuasa Penandatanganan / Profil Rumah Sakit">
                        </div>

                        <!-- File Input -->
                        <div>
                            <label for="file" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                                Berkas Dokumen <span class="text-rose-500">*</span> <span class="text-[11px] font-normal text-slate-500 lowercase">(PDF atau DOCX, Maks. 10 MB)</span>
                            </label>
                            <div class="mt-1 flex justify-center px-6 pt-5 pb-6 border-2 border-slate-300 border-dashed rounded-xl hover:border-teal-500 transition bg-slate-50/50">
                                <div class="space-y-1 text-center">
                                    <svg class="mx-auto h-12 w-12 text-slate-400" stroke="currentColor" fill="none" viewBox="0 0 48 48">
                                        <path d="M28 8H12a4 4 0 00-4 4v20m32-12v8m0 0v8a4 4 0 01-4 4H12a4 4 0 01-4-4v-4m32-4l-3.172-3.172a4 4 0 00-5.656 0L28 28M8 32l9.172-9.172a4 4 0 015.656 0L28 28m0 0l4 4m4-24h8m-4-4v8m-12 4h.02" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                                    </svg>
                                    <div class="flex text-sm text-slate-600 justify-center">
                                        <label for="file" class="relative cursor-pointer bg-white rounded-md font-semibold text-teal-600 hover:text-teal-500 focus-within:outline-none">
                                            <span>Pilih berkas dari perangkat Anda</span>
                                            <input id="file" name="file" type="file" required accept=".pdf,.docx,.doc" class="sr-only" onchange="previewFileName(this)">
                                        </label>
                                    </div>
                                    <p id="file_name_display" class="text-xs text-slate-500 font-medium pt-1">
                                        Belum ada berkas yang dipilih
                                    </p>
                                </div>
                            </div>
                        </div>

                        <!-- Catatan / Keterangan -->
                        <div>
                            <label for="uploader_note" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                                Catatan / Keterangan Tambahan
                            </label>
                            <textarea id="uploader_note" name="uploader_note" rows="2"
                                class="w-full text-sm rounded-xl border border-slate-300 focus:border-teal-500 focus:ring-teal-500 px-3.5 py-2 shadow-sm"
                                placeholder="Tuliskan keterangan mengenai dokumen atau perihal terkait jika ada...">{{ old('uploader_note') }}</textarea>
                        </div>

                        <!-- Submit Button -->
                        <div class="pt-2">
                            <button type="submit"
                                class="w-full inline-flex justify-center items-center px-6 py-3.5 border border-transparent text-sm font-bold rounded-xl text-white bg-gradient-to-r from-teal-600 to-emerald-600 hover:from-teal-700 hover:to-emerald-700 shadow-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-teal-500 transition">
                                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"></path></svg>
                                Unggah Dokumen ke RSD Sidawangi
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <footer class="bg-white border-t border-slate-200 mt-12 py-6 text-center text-xs text-slate-500">
        <div class="max-w-5xl mx-auto px-4">
            <p class="font-semibold text-slate-700">Rumah Sakit Daerah (RSD) Sidawangi Provinsi Jawa Barat</p>
            <p class="mt-1">Jl. Raya Siliwangi No. 129, Sidawangi, Kec. Sumber, Kabupaten Cirebon, Jawa Barat 45611</p>
            <p class="mt-2 text-slate-400">Butuh bantuan teknis atau koordinasi kerja sama? Hubungi Bagian Humas / Kerja Sama RSD Sidawangi.</p>
        </div>
    </footer>

    <script>
        function toggleCustomTitle(val) {
            const container = document.getElementById('custom_title_container');
            if (val === 'custom') {
                container.classList.remove('hidden');
                document.getElementById('custom_title').focus();
            } else {
                container.classList.add('hidden');
            }
        }

        function previewFileName(input) {
            const display = document.getElementById('file_name_display');
            if (input.files && input.files[0]) {
                const f = input.files[0];
                const sizeKb = (f.size / 1024).toFixed(1);
                display.textContent = '';
                const strong = document.createElement('strong');
                strong.className = 'text-teal-700 font-semibold';
                strong.textContent = f.name;
                display.appendChild(strong);
                display.appendChild(document.createTextNode(` (${sizeKb} KB)`));
            } else {
                display.innerText = 'Belum ada berkas yang dipilih';
            }
        }
    </script>
</body>
</html>
