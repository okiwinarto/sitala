<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tautan Unggah Kedaluwarsa | RSD Sidawangi</title>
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
<body class="bg-slate-50 text-slate-800 antialiased min-h-screen flex flex-col justify-between items-center p-4">
    <div class="w-full max-w-md my-auto bg-white rounded-3xl border border-slate-200 shadow-xl p-8 text-center">
        <div class="w-16 h-16 rounded-2xl bg-amber-100 text-amber-700 flex items-center justify-center mx-auto mb-5 shadow-sm">
            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
        </div>
        
        <h2 class="text-xl font-extrabold text-slate-900 mb-2">Tautan Telah Kedaluwarsa</h2>
        <p class="text-sm text-slate-600 mb-6">
            Masa berlaku tautan portal unggah mandiri berkas kerja sama ini telah berakhir atau sudah tidak aktif demi alasan keamanan data.
        </p>

        <div class="text-xs text-slate-500">
            Silakan hubungi staf <strong>Bagian Humas / Kerja Sama RSD Sidawangi</strong> untuk meminta tautan (<em>magic link</em>) baru.
        </div>
    </div>

    <footer class="text-xs text-slate-400 py-4 text-center">
        &copy; {{ date('Y') }} RSD Sidawangi Provinsi Jawa Barat
    </footer>
</body>
</html>
