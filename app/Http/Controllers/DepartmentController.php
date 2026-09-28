<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Department;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DepartmentController extends Controller
{
    /**
     * Tampilkan daftar unit pengusung / departemen RSUD Sidawangi.
     */
    public function index(): View
    {
        $departments = Department::withCount(['users', 'agreements'])->orderBy('name')->get();

        return view('departments.index', compact('departments'));
    }

    /**
     * Simpan unit kerja baru.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:50', 'unique:departments,code'],
            'head_name' => ['nullable', 'string', 'max:255'],
            'head_nip' => ['nullable', 'string', 'max:50'],
            'phone' => ['nullable', 'string', 'max:50'],
            'description' => ['nullable', 'string'],
        ], [
            'name.required' => 'Nama unit kerja wajib diisi.',
            'code.required' => 'Kode unit kerja wajib diisi.',
            'code.unique' => 'Kode unit kerja sudah digunakan.',
        ]);

        $department = Department::create($validated);

        ActivityLog::log('department.created', $department);

        return redirect()->route('departments.index')->with('success', "Unit kerja {$department->name} berhasil ditambahkan.");
    }

    /**
     * Perbarui data unit kerja.
     */
    public function update(Request $request, Department $department): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:50', 'unique:departments,code,' . $department->id],
            'head_name' => ['nullable', 'string', 'max:255'],
            'head_nip' => ['nullable', 'string', 'max:50'],
            'phone' => ['nullable', 'string', 'max:50'],
            'description' => ['nullable', 'string'],
            'is_active' => ['boolean'],
        ]);

        $department->update($validated);

        ActivityLog::log('department.updated', $department);

        return redirect()->route('departments.index')->with('success', "Unit kerja {$department->name} berhasil diperbarui.");
    }

    /**
     * Hapus unit kerja (soft delete).
     */
    public function destroy(Department $department): RedirectResponse
    {
        if ($department->agreements()->count() > 0) {
            return back()->with('error', "Gagal: Unit kerja {$department->name} tidak dapat dihapus karena memiliki riwayat MoU terkait.");
        }

        $department->delete();

        ActivityLog::log('department.deleted', $department);

        return redirect()->route('departments.index')->with('success', "Unit kerja {$department->name} berhasil dihapus.");
    }
}
