@extends('layouts.app')

@section('title', 'Manajemen Pengguna')
@section('page-title', 'Manajemen Pengguna Sistem')
@section('page-subtitle', 'Kelola akun staf RSUD Sidawangi, penetapan peran (RBAC), dan unit penugasan')

@section('content')
<div class="space-y-6">
    <!-- Top Action & Filter Bar -->
    <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs flex flex-col md:flex-row items-center justify-between gap-4">
        <form method="GET" action="{{ route('users.index') }}" class="w-full md:w-auto flex-1 flex flex-col sm:flex-row items-center gap-3">
            <div class="relative w-full sm:w-72">
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                </div>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama, email, jabatan..." 
                       class="w-full pl-10 pr-4 py-2 rounded-xl border border-slate-200 text-xs text-slate-800 focus:outline-hidden focus:border-teal-600 focus:ring-3 focus:ring-teal-500/20">
            </div>

            <select name="role" onchange="this.form.submit()" class="w-full sm:w-44 px-3 py-2 rounded-xl border border-slate-200 text-xs text-slate-700 focus:outline-hidden focus:border-teal-600">
                <option value="">Semua Peran</option>
                <option value="admin" {{ request('role') === 'admin' ? 'selected' : '' }}>Admin TI</option>
                <option value="humas" {{ request('role') === 'humas' ? 'selected' : '' }}>Humas</option>
                <option value="legal" {{ request('role') === 'legal' ? 'selected' : '' }}>Bagian Hukum</option>
                <option value="pimpinan" {{ request('role') === 'pimpinan' ? 'selected' : '' }}>Pimpinan / Direktur</option>
                <option value="unit" {{ request('role') === 'unit' ? 'selected' : '' }}>Unit Pengusung</option>
            </select>

            <select name="department_id" onchange="this.form.submit()" class="w-full sm:w-48 px-3 py-2 rounded-xl border border-slate-200 text-xs text-slate-700 focus:outline-hidden focus:border-teal-600">
                <option value="">Semua Unit Kerja</option>
                @foreach($departments as $dept)
                    <option value="{{ $dept->id }}" {{ request('department_id') == $dept->id ? 'selected' : '' }}>{{ $dept->name }}</option>
                @endforeach
            </select>

            @if(request('search') || request('role') || request('department_id'))
                <a href="{{ route('users.index') }}" class="text-xs font-semibold text-rose-600 hover:text-rose-800">Reset</a>
            @endif
        </form>

        <a href="{{ route('users.create') }}" class="w-full sm:w-auto px-4 py-2.5 rounded-xl bg-teal-700 hover:bg-teal-800 text-white font-bold text-xs shadow-sm flex items-center justify-center gap-2 transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"></path></svg>
            <span>Tambah Pengguna Baru</span>
        </a>
    </div>

    <!-- Users Table -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-slate-700">
                <thead class="bg-slate-50/80 border-b border-slate-200/80 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-6 py-4">Nama & Email Pengguna</th>
                        <th class="px-6 py-4">Peran (Role)</th>
                        <th class="px-6 py-4">Unit Penugasan</th>
                        <th class="px-6 py-4">Kontak Notifikasi</th>
                        <th class="px-6 py-4 text-center">Status</th>
                        <th class="px-6 py-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($users as $u)
                    <tr class="hover:bg-slate-50/50 transition-colors">
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-3">
                                <div class="w-9 h-9 rounded-xl bg-teal-800 text-teal-100 font-bold text-xs flex items-center justify-center shrink-0">
                                    {{ strtoupper(substr($u->name, 0, 2)) }}
                                </div>
                                <div>
                                    <p class="font-bold text-slate-900">{{ $u->name }}</p>
                                    <p class="text-xs text-slate-400">{{ $u->email }}</p>
                                    @if($u->position)
                                        <p class="text-[11px] text-slate-500 mt-0.5">{{ $u->position }}</p>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4">
                            @php
                                $roleBadge = match($u->role) {
                                    'admin' => 'bg-cyan-100 text-cyan-800 border-cyan-200',
                                    'humas' => 'bg-amber-100 text-amber-800 border-amber-200',
                                    'legal' => 'bg-indigo-100 text-indigo-800 border-indigo-200',
                                    'pimpinan' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
                                    'unit' => 'bg-purple-100 text-purple-800 border-purple-200',
                                    default => 'bg-slate-100 text-slate-700 border-slate-200',
                                };
                            @endphp
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wider border {{ $roleBadge }}">
                                {{ $u->role }}
                            </span>
                        </td>
                        <td class="px-6 py-4 text-xs font-semibold text-slate-700">
                            {{ $u->department ? $u->department->name : 'Seluruh RSUD / Pimpinan' }}
                        </td>
                        <td class="px-6 py-4 text-xs">
                            <div class="space-y-0.5">
                                @if($u->phone_wa)
                                    <p class="text-slate-600 flex items-center gap-1">
                                        <span class="text-emerald-600 font-bold">WA:</span> {{ $u->phone_wa }}
                                    </p>
                                @endif
                                @if($u->telegram_chat_id)
                                    <p class="text-slate-600 flex items-center gap-1">
                                        <span class="text-sky-600 font-bold">TG:</span> {{ $u->telegram_chat_id }}
                                    </p>
                                @endif
                                @if(!$u->phone_wa && !$u->telegram_chat_id)
                                    <span class="text-slate-400 italic">Hanya Email</span>
                                @endif
                            </div>
                        </td>
                        <td class="px-6 py-4 text-center">
                            @if($u->is_active)
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">Aktif</span>
                            @else
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-rose-50 text-rose-700 border border-rose-200">Nonaktif</span>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-right">
                            <div class="flex items-center justify-end gap-2">
                                <a href="{{ route('users.edit', $u) }}" class="p-1.5 rounded-lg text-slate-500 hover:text-teal-700 hover:bg-teal-50 transition-colors" title="Ubah Akun">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                                </a>

                                @if($u->id !== auth()->id())
                                <form method="POST" action="{{ route('users.toggle-status', $u) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="p-1.5 rounded-lg text-slate-400 hover:text-amber-600 hover:bg-amber-50 transition-colors" title="{{ $u->is_active ? 'Nonaktifkan Akun' : 'Aktifkan Akun' }}">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"></path></svg>
                                    </button>
                                </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="px-6 py-8 text-center text-xs text-slate-400">Tidak ada pengguna ditemukan.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($users->hasPages())
            <div class="px-6 py-4 border-t border-slate-100">
                {{ $users->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
