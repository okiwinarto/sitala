@extends('layouts.guest')

@section('title', 'Masuk ke Sistem')

@section('content')
<div class="bg-white rounded-3xl shadow-2xl border border-slate-100/80 overflow-hidden">
    <!-- Header Banner -->
    <div class="p-8 pb-6 text-center bg-gradient-to-b from-teal-50/70 to-white border-b border-slate-100">
        <div class="w-14 h-14 mx-auto rounded-2xl bg-gradient-to-tr from-teal-700 to-teal-500 text-white flex items-center justify-center shadow-lg shadow-teal-900/30 mb-4">
            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
            </svg>
        </div>
        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-teal-100/70 text-teal-800 text-[11px] font-bold uppercase tracking-wider mb-2">
            <span>RSD Sidawangi</span>
        </div>
        <h2 class="text-2xl font-extrabold text-slate-900 tracking-tight">SI TALA</h2>
        <p class="text-xs text-slate-500 mt-1">Sistem Informasi Tindak Lanjut Kerja Sama</p>
    </div>

    <!-- Login Form -->
    <div class="p-8 pt-6">
        @if(session('success'))
            <div class="mb-5 p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-medium flex items-center gap-2">
                <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if($errors->any())
            <div class="mb-5 p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-medium">
                <ul class="list-disc list-inside space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('login.post') }}" class="space-y-4">
            @csrf

            <div>
                <label for="email" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Alamat Email</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 12a4 4 0 10-8 0 4 4 0 008 0zm0 0v1.5a2.5 2.5 0 005 0V12a9 9 0 10-9 9m4.5-1.206a8.959 8.959 0 01-4.5 1.206"></path></svg>
                    </div>
                    <input type="email" 
                           id="email" 
                           name="email" 
                           value="{{ old('email') }}" 
                           required 
                           autofocus 
                           class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 text-sm text-slate-800 focus:outline-hidden focus:border-teal-600 focus:ring-3 focus:ring-teal-500/20 transition-all"
                           placeholder="nama@rsudsidawangi.id">
                </div>
            </div>

            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label for="password" class="block text-xs font-bold uppercase tracking-wider text-slate-700">Kata Sandi</label>
                </div>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
                    </div>
                    <input type="password" 
                           id="password" 
                           name="password" 
                           required 
                           class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 text-sm text-slate-800 focus:outline-hidden focus:border-teal-600 focus:ring-3 focus:ring-teal-500/20 transition-all"
                           placeholder="••••••••">
                </div>
            </div>

            <div class="flex items-center justify-between pt-1">
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="remember" class="w-4 h-4 rounded-sm text-teal-600 border-slate-300 focus:ring-teal-500">
                    <span class="text-xs text-slate-600 font-medium select-none">Ingat sesi saya</span>
                </label>
                @if(app()->isLocal())
                <span class="text-[11px] text-slate-400">Password default: <code class="font-mono text-teal-700">password</code></span>
                @endif
            </div>

            <button type="submit" 
                    class="w-full mt-2 py-3 px-4 rounded-xl bg-teal-700 hover:bg-teal-800 text-white font-bold text-sm tracking-wide shadow-md shadow-teal-900/30 transition-all transform active:scale-98 flex items-center justify-center gap-2">
                <span>Masuk ke Dashboard</span>
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
            </button>
        </form>

        @if(app()->isLocal())
        <!-- Quick Demo Switcher (Local Environment Only) -->
        <div class="mt-6 pt-5 border-t border-slate-100">
            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-2.5 text-center">Akun Uji Coba Cepat (Demo)</p>
            <div class="grid grid-cols-2 gap-2 text-xs" x-data>
                <button type="button" @click="document.getElementById('email').value = 'admin@rsudsidawangi.id'" class="px-2.5 py-1.5 rounded-lg border border-slate-200 text-slate-700 hover:bg-teal-50 hover:border-teal-300 transition-colors text-left flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-cyan-500 shrink-0"></span>
                    <span class="truncate">Admin TI</span>
                </button>
                <button type="button" @click="document.getElementById('email').value = 'humas@rsudsidawangi.id'" class="px-2.5 py-1.5 rounded-lg border border-slate-200 text-slate-700 hover:bg-teal-50 hover:border-teal-300 transition-colors text-left flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-amber-500 shrink-0"></span>
                    <span class="truncate">Humas</span>
                </button>
                <button type="button" @click="document.getElementById('email').value = 'legal@rsudsidawangi.id'" class="px-2.5 py-1.5 rounded-lg border border-slate-200 text-slate-700 hover:bg-teal-50 hover:border-teal-300 transition-colors text-left flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-indigo-500 shrink-0"></span>
                    <span class="truncate">Bagian Hukum</span>
                </button>
                <button type="button" @click="document.getElementById('email').value = 'direktur@rsudsidawangi.id'" class="px-2.5 py-1.5 rounded-lg border border-slate-200 text-slate-700 hover:bg-teal-50 hover:border-teal-300 transition-colors text-left flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 shrink-0"></span>
                    <span class="truncate">Direktur</span>
                </button>
            </div>
        </div>
        @endif
    </div>
</div>
@endsection
