<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Agreement;
use App\Models\Department;
use App\Models\Pks;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PksController extends Controller
{
    use AuthorizesRequests;

    /**
     * Tampilkan daftar rekapitulasi seluruh PKS teknis di RSD Sidawangi.
     */
    public function index(Request $request): View
    {
        $user = auth()->user();
        $isUnitScoped = in_array($user->role, ['unit', 'pic'], true);
        $applyUnitScope = function ($q) use ($isUnitScoped, $user): void {
            if ($isUnitScoped) {
                if ($user->department_id !== null) {
                    $q->where('department_id', $user->department_id);
                } else {
                    $q->whereRaw('1 = 0');
                }
            }
        };

        $query = Pks::with(['agreement.partner', 'department', 'creator'])
            ->latest('start_date');
        $applyUnitScope($query);

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('department_id')) {
            $query->where('department_id', $request->input('department_id'));
        }

        if ($request->filled('search')) {
            $s = trim($request->input('search'));
            $query->where(function ($q) use ($s) {
                $q->where('pks_number', 'like', "%{$s}%")
                    ->orWhere('title', 'like', "%{$s}%")
                    ->orWhere('pic_name', 'like', "%{$s}%")
                    ->orWhereHas('agreement', function ($q2) use ($s) {
                        $q2->where('title', 'like', "%{$s}%")
                            ->orWhere('reference_no', 'like', "%{$s}%")
                            ->orWhereHas('partner', function ($q3) use ($s) {
                                $q3->where('name', 'like', "%{$s}%");
                            });
                    });
            });
        }

        $pksList = $query->paginate(15)->withQueryString();

        // Statistik Ringkas PKS
        $kpiTotal = Pks::query();
        $applyUnitScope($kpiTotal);
        $kpiAktif = Pks::where('status', 'aktif');
        $applyUnitScope($kpiAktif);
        $kpiSelesai = Pks::where('status', 'selesai');
        $applyUnitScope($kpiSelesai);
        $kpiNilai = Pks::where('status', 'aktif');
        $applyUnitScope($kpiNilai);

        $kpi = [
            'total' => $kpiTotal->count(),
            'aktif' => $kpiAktif->count(),
            'selesai' => $kpiSelesai->count(),
            'total_nilai' => $kpiNilai->sum('contract_value'),
        ];

        $departmentsQuery = Department::orderBy('name');
        if ($isUnitScoped) {
            $user->department_id !== null
                ? $departmentsQuery->where('id', $user->department_id)
                : $departmentsQuery->whereRaw('1 = 0');
        }
        $departments = $departmentsQuery->get();

        return view('pks.index', compact('pksList', 'kpi', 'departments'));
    }

    /**
     * Simpan PKS teknis turunan baru di bawah MoU tertentu.
     */
    public function store(Request $request, Agreement $agreement): RedirectResponse
    {
        $this->authorize('managePks', $agreement);
        $validated = $request->validate([
            'pks_number' => ['required', 'string', 'max:100', 'unique:pks,pks_number'],
            'title' => ['required', 'string', 'max:255'],
            'scope_of_work' => ['nullable', 'string'],
            'department_id' => ['nullable', 'exists:departments,id'],
            'pic_name' => ['nullable', 'string', 'max:150'],
            'pic_phone' => ['nullable', 'string', 'max:50'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'contract_value' => ['nullable', 'numeric', 'min:0'],
            'status' => ['required', 'in:draft,aktif,selesai,batal'],
            'file' => ['nullable', 'file', 'mimes:pdf,docx', 'max:10240'],
            'notes' => ['nullable', 'string'],
        ], [
            'pks_number.required' => 'Nomor resmi PKS wajib diisi.',
            'pks_number.unique' => 'Nomor PKS ini sudah terdaftar sebelumnya.',
            'title.required' => 'Judul PKS wajib diisi.',
            'start_date.required' => 'Tanggal mulai PKS wajib diisi.',
            'end_date.required' => 'Tanggal berakhir PKS wajib diisi.',
            'end_date.after_or_equal' => 'Tanggal berakhir harus sama atau setelah tanggal mulai.',
            'file.mimes' => 'Format berkas PKS harus berupa PDF atau DOCX.',
            'file.max' => 'Ukuran berkas maksimal 10 MB.',
        ]);

        $filePath = null;
        $fileName = null;

        if ($request->hasFile('file')) {
            $uploaded = $request->file('file');
            $filePath = $uploaded->store("agreements/{$agreement->id}/pks", 'local');
            $fileName = $uploaded->getClientOriginalName();
        }

        $pks = Pks::create([
            'agreement_id' => $agreement->id,
            'pks_number' => $validated['pks_number'],
            'title' => $validated['title'],
            'scope_of_work' => $validated['scope_of_work'] ?? null,
            'department_id' => $validated['department_id'] ?? $agreement->department_id,
            'pic_name' => $validated['pic_name'] ?? null,
            'pic_phone' => $validated['pic_phone'] ?? null,
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'contract_value' => $validated['contract_value'] ?? null,
            'status' => $validated['status'],
            'file_path' => $filePath,
            'file_name' => $fileName,
            'notes' => $validated['notes'] ?? null,
            'created_by_id' => auth()->id(),
        ]);

        ActivityLog::log('pks.created', $agreement, [
            'pks_id' => $pks->id,
            'pks_number' => $pks->pks_number,
            'title' => $pks->title,
        ]);

        return back()->with('success', "Perjanjian Kerja Sama (PKS) '{$pks->pks_number}' berhasil ditambahkan ke MoU ini.");
    }

    /**
     * Perbarui data PKS teknis.
     */
    public function update(Request $request, Pks $pk): RedirectResponse
    {
        $this->authorize('managePks', $pk->agreement);
        $validated = $request->validate([
            'pks_number' => ['required', 'string', 'max:100', 'unique:pks,pks_number,' . $pk->id],
            'title' => ['required', 'string', 'max:255'],
            'scope_of_work' => ['nullable', 'string'],
            'department_id' => ['nullable', 'exists:departments,id'],
            'pic_name' => ['nullable', 'string', 'max:150'],
            'pic_phone' => ['nullable', 'string', 'max:50'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'contract_value' => ['nullable', 'numeric', 'min:0'],
            'status' => ['required', 'in:draft,aktif,selesai,batal'],
            'file' => ['nullable', 'file', 'mimes:pdf,docx', 'max:10240'],
            'notes' => ['nullable', 'string'],
        ]);

        $oldFilePath = $pk->file_path;
        $newFilePath = null;
        $newFileName = $pk->file_name;

        if ($request->hasFile('file')) {
            $uploaded = $request->file('file');
            $newFilePath = $uploaded->store("agreements/{$pk->agreement_id}/pks", 'local');
            $newFileName = $uploaded->getClientOriginalName();
        }

        try {
            $pk->update([
                'pks_number' => $validated['pks_number'],
                'title' => $validated['title'],
                'scope_of_work' => $validated['scope_of_work'] ?? null,
                'department_id' => $validated['department_id'] ?? $pk->department_id,
                'pic_name' => $validated['pic_name'] ?? null,
                'pic_phone' => $validated['pic_phone'] ?? null,
                'start_date' => $validated['start_date'],
                'end_date' => $validated['end_date'],
                'contract_value' => $validated['contract_value'] ?? null,
                'status' => $validated['status'],
                'file_path' => $newFilePath ?? $pk->file_path,
                'file_name' => $newFileName,
                'notes' => $validated['notes'] ?? null,
            ]);
        } catch (\Throwable $e) {
            if ($newFilePath !== null && Storage::disk('local')->exists($newFilePath)) {
                Storage::disk('local')->delete($newFilePath);
            }
            throw $e;
        }

        if ($newFilePath !== null && $oldFilePath && Storage::disk('local')->exists($oldFilePath)) {
            Storage::disk('local')->delete($oldFilePath);
        }

        ActivityLog::log('pks.updated', $pk->agreement, [
            'pks_id' => $pk->id,
            'pks_number' => $pk->pks_number,
        ]);

        return back()->with('success', "Data PKS '{$pk->pks_number}' berhasil diperbarui.");
    }

    /**
     * Hapus PKS teknis (soft delete).
     */
    public function destroy(Pks $pk): RedirectResponse
    {
        $this->authorize('managePks', $pk->agreement);

        $agreement = $pk->agreement;
        $num = $pk->pks_number;
        $pk->delete();

        ActivityLog::log('pks.deleted', $agreement, [
            'pks_number' => $num,
        ]);

        return back()->with('success', "PKS '{$num}' berhasil dihapus.");
    }

    /**
     * Unduh berkas resmi dokumen PKS.
     */
    public function download(Pks $pk): BinaryFileResponse|RedirectResponse
    {
        $this->authorize('view', $pk->agreement);

        if (!$pk->hasFile()) {
            return back()->with('error', 'Berkas dokumen PKS tidak ditemukan pada server.');
        }

        ActivityLog::log('pks.downloaded', $pk->agreement, [
            'pks_id' => $pk->id,
            'pks_number' => $pk->pks_number,
        ]);

        $safeFileName = preg_replace('/[\\\\\\/\\x00-\\x1F]/', '_', (string) ($pk->file_name ?: "PKS_{$pk->pks_number}.pdf"));

        return response()->download(
            Storage::disk('local')->path($pk->file_path),
            $safeFileName
        );
    }
}
