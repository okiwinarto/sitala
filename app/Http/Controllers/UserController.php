<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Department;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class UserController extends Controller
{
    /**
     * Tampilkan daftar akun pengguna sistem SI TALA.
     */
    public function index(Request $request): View
    {
        $query = User::with('department')->latest();

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('position', 'like', "%{$search}%");
            });
        }

        if ($request->filled('role')) {
            $query->where('role', $request->input('role'));
        }

        if ($request->filled('department_id')) {
            $query->where('department_id', $request->input('department_id'));
        }

        $users = $query->paginate(15)->withQueryString();
        $departments = Department::active()->orderBy('name')->get();

        return view('users.index', compact('users', 'departments'));
    }

    /**
     * Formulir pendaftaran akun pengguna baru.
     */
    public function create(): View
    {
        $departments = Department::active()->orderBy('name')->get();

        return view('users.create', compact('departments'));
    }

    /**
     * Simpan akun pengguna baru.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['required', 'in:admin,humas,legal,pimpinan,unit'],
            'department_id' => ['nullable', 'exists:departments,id'],
            'position' => ['nullable', 'string', 'max:255'],
            'phone_wa' => ['nullable', 'string', 'max:50'],
            'telegram_chat_id' => ['nullable', 'string', 'max:50'],
            'is_active' => ['boolean'],
        ], [
            'name.required' => 'Nama pengguna wajib diisi.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.unique' => 'Email sudah terdaftar untuk akun lain.',
            'password.required' => 'Kata sandi awal wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'role.required' => 'Peran pengguna wajib ditentukan.',
        ]);

        $validated['password'] = Hash::make($validated['password']);
        $validated['is_active'] = $request->boolean('is_active', true);
        $validated['channels_config'] = [
            'internal' => true,
            'email' => true,
            'whatsapp' => !empty($validated['phone_wa']),
            'telegram' => !empty($validated['telegram_chat_id']),
        ];

        $user = User::create($validated);

        ActivityLog::log('user.created', $user);

        return redirect()->route('users.index')->with('success', "Akun pengguna {$user->name} berhasil dibuat.");
    }

    /**
     * Formulir ubah akun pengguna.
     */
    public function edit(User $user): View
    {
        $departments = Department::active()->orderBy('name')->get();

        return view('users.edit', compact('user', 'departments'));
    }

    /**
     * Perbarui data akun pengguna.
     */
    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email,' . $user->id],
            'password' => ['nullable', 'string', 'min:8'],
            'role' => ['required', 'in:admin,humas,legal,pimpinan,unit'],
            'department_id' => ['nullable', 'exists:departments,id'],
            'position' => ['nullable', 'string', 'max:255'],
            'phone_wa' => ['nullable', 'string', 'max:50'],
            'telegram_chat_id' => ['nullable', 'string', 'max:50'],
            'is_active' => ['boolean'],
        ]);

        if (!empty($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        } else {
            unset($validated['password']);
        }

        $validated['is_active'] = $request->boolean('is_active');

        $user->update($validated);

        if (! $user->is_active) {
            $this->terminateUserSessions($user);
        }

        ActivityLog::log('user.updated', $user);

        return redirect()->route('users.index')->with('success', "Data akun pengguna {$user->name} berhasil diperbarui.");
    }

    /**
     * Nonaktifkan / aktifkan akun pengguna.
     */
    public function toggleStatus(User $user): RedirectResponse
    {
        if ($user->id === auth()->id()) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun yang sedang digunakan saat ini.');
        }

        $user->update(['is_active' => !$user->is_active]);

        if (! $user->is_active) {
            $this->terminateUserSessions($user);
        }

        $statusText = $user->is_active ? 'diaktifkan' : 'dinonaktifkan';
        ActivityLog::log('user.status_toggled', $user, ['is_active' => $user->is_active]);

        return back()->with('success', "Akun {$user->name} berhasil {$statusText}.");
    }

    /**
     * Hapus sesi aktif dan remember token ketika pengguna dinonaktifkan.
     */
    protected function terminateUserSessions(User $user): void
    {
        $user->forceFill(['remember_token' => null])->save();

        if (Schema::hasTable('sessions')) {
            DB::table('sessions')->where('user_id', $user->id)->delete();
        }
    }
}
