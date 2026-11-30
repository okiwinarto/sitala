<?php

namespace App\Http\Controllers;

use App\Models\Agreement;
use App\Models\Department;
use App\Services\AgreementImportService;
use App\Services\AgreementStageService;
use Carbon\Carbon;
use Exception;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AgreementActiveController extends Controller
{
    use AuthorizesRequests;

    /**
     * Halaman Pemantauan MoU Aktif dengan tabulasi cerdas dan kalkulator masa berlaku.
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

        $tab = $request->query('tab', 'all');
        $search = $request->query('search');
        $deptId = $request->query('department_id');
        $category = $request->query('category');
        $sort = $request->query('sort', 'end_date_asc');

        // Ringkasan Statistik Kartu Atas
        $today = Carbon::today();
        $target90 = Carbon::today()->addDays(90);

        $totalActiveQ = Agreement::active()
            ->where(function ($q) use ($today) {
                $q->whereNull('end_date')->orWhere('end_date', '>=', $today);
            });
        $applyUnitScope($totalActiveQ);
        $totalActive = $totalActiveQ->count();

        $totalExpiringQ = Agreement::active()
            ->whereNotNull('end_date')
            ->whereBetween('end_date', [$today, $target90]);
        $applyUnitScope($totalExpiringQ);
        $totalExpiring = $totalExpiringQ->count();

        $totalExpiredQ = Agreement::where(function ($q) use ($today) {
            $q->where('status', 'kedaluwarsa')
                ->orWhere(function ($sub) use ($today) {
                    $sub->where('status', 'aktif')->where('end_date', '<', $today);
                });
        });
        $applyUnitScope($totalExpiredQ);
        $totalExpired = $totalExpiredQ->count();

        $totalAutoRenewalQ = Agreement::active()
            ->where('is_auto_renewal', true)
            ->where(function ($q) use ($today) {
                $q->whereNull('end_date')->orWhere('end_date', '>=', $today);
            });
        $applyUnitScope($totalAutoRenewalQ);
        $totalAutoRenewal = $totalAutoRenewalQ->count();

        $totalRenewingQ = Agreement::where('status', 'proses')->where('stage', '6');
        $applyUnitScope($totalRenewingQ);
        $totalRenewing = $totalRenewingQ->count();

        // Query Utama
        $query = Agreement::with(['partner', 'department', 'creator', 'renewalOf', 'signedDocument', 'renewals']);
        $applyUnitScope($query);

        // Filter Sesuai Tab
        if ($tab === 'expiring' || $tab === 'expiring_soon') {
            $query->active()
                ->whereNotNull('end_date')
                ->whereBetween('end_date', [$today, $target90]);
        } elseif ($tab === 'expired') {
            $query->where(function ($q) use ($today) {
                $q->where('status', 'kedaluwarsa')
                    ->orWhere(function ($sub) use ($today) {
                        $sub->where('status', 'aktif')->where('end_date', '<', $today);
                    });
            });
        } elseif ($tab === 'renewing') {
            $query->where('status', 'proses')->where('stage', '6');
        } elseif ($tab === 'cancelled') {
            $query->where('status', 'batal');
        } else {
            // Tab 'all' -> Hanya MoU Aktif yang belum melewati end_date
            $query->active()->where(function ($q) use ($today) {
                $q->whereNull('end_date')->orWhere('end_date', '>=', $today);
            });
        }

        // Pencarian Teks
        if (! empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('official_no', 'like', "%{$search}%")
                    ->orWhere('partner_official_no', 'like', "%{$search}%")
                    ->orWhere('reference_no', 'like', "%{$search}%")
                    ->orWhereHas('partner', function ($pq) use ($search) {
                        $pq->where('name', 'like', "%{$search}%");
                    });
            });
        }

        // Filter Unit Kerja
        if (! empty($deptId)) {
            $query->where('department_id', $deptId);
        }

        // Filter Kategori
        if (! empty($category)) {
            $query->where('category', $category);
        }

        // Pengurutan
        if ($sort === 'end_date_desc') {
            $query->orderBy('end_date', 'desc');
        } elseif ($sort === 'start_date_desc') {
            $query->orderBy('start_date', 'desc');
        } elseif ($sort === 'title_asc') {
            $query->orderBy('title', 'asc');
        } else {
            // Default: Urutkan tanggal berakhir terdekat
            $query->orderBy('end_date', 'asc');
        }

        $agreements = $query->paginate(12)->withQueryString();
        $departmentsQuery = Department::active()->orderBy('name');
        if ($isUnitScoped) {
            $user->department_id !== null
                ? $departmentsQuery->where('id', $user->department_id)
                : $departmentsQuery->whereRaw('1 = 0');
        }
        $departments = $departmentsQuery->get();
        $categories = Agreement::whereNotNull('category')->distinct()->pluck('category');

        return view('agreements.active.index', compact(
            'agreements',
            'tab',
            'search',
            'deptId',
            'category',
            'sort',
            'totalActive',
            'totalExpiring',
            'totalExpired',
            'totalAutoRenewal',
            'totalRenewing',
            'departments',
            'categories'
        ));
    }

    /**
     * Mengajukan Perpanjangan Kerja Sama (Renewal Link).
     */
    public function renew(Request $request, Agreement $agreement): RedirectResponse
    {
        $this->authorize('renew', $agreement);

        // Validasi: Cegah perpanjangan ganda jika usulan perpanjangan sudah aktif berproses
        if ($agreement->hasActiveRenewal()) {
            $activeRenewal = $agreement->activeRenewal();

            return redirect()->route('agreements.show', $activeRenewal)
                ->with('error', "MoU ini sudah memiliki proses perpanjangan aktif yang sedang berjalan dengan nomor registrasi {$activeRenewal->reference_no} ({$activeRenewal->stage_name}). Tidak dapat mengajukan perpanjangan ganda.");
        }

        try {
            $renewal = AgreementStageService::createRenewalAgreement($agreement, auth()->user());

            return redirect()->route('agreements.show', $renewal)
                ->with('success', "Usulan perpanjangan berhasil diajukan dengan nomor registrasi {$renewal->reference_no}. Alur kerja langsung dimulai pada Tahap 2 (Pengumpulan Persyaratan) dan status MoU lama diperbarui menjadi Sedang Diproses.");
        } catch (Exception $e) {
            return back()->with('error', "Gagal mengajukan perpanjangan: {$e->getMessage()}");
        }
    }

    /**
     * Halaman Form & Petunjuk Impor Spreadsheet.
     */
    public function importForm(): View
    {
        $this->authorize('import', Agreement::class);

        return view('agreements.active.import');
    }

    /**
     * Unduh Template Resmi Excel (.xlsx) untuk Impor Data Lama.
     */
    public function downloadTemplate(): StreamedResponse
    {
        $this->authorize('import', Agreement::class);

        return AgreementImportService::downloadExcelTemplate();
    }

    /**
     * Memproses Berkas Impor Spreadsheet.
     */
    public function importProcess(Request $request): RedirectResponse|View
    {
        $this->authorize('import', Agreement::class);

        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv,txt', 'max:10240'],
        ], [
            'file.required' => 'Pilih berkas spreadsheet yang akan diimpor.',
            'file.mimes' => 'Format berkas hanya boleh .xlsx, .xls, atau .csv.',
            'file.max' => 'Ukuran berkas maksimal 10 MB.',
        ]);

        try {
            $parsed = AgreementImportService::parseAndValidate($request->file('file'));

            if ($parsed['valid_count'] === 0) {
                return back()->with('error', 'Tidak ada baris data valid yang dapat diimpor. Silakan periksa kembali format kolom berkas Anda.')
                    ->with('invalid_rows', $parsed['invalid_rows']);
            }

            // Langsung eksekusi batch import untuk baris yang valid
            $importedCount = AgreementImportService::executeBatchImport($parsed['valid_rows'], auth()->user());

            $message = "Berhasil mengimpor {$importedCount} data MoU eksisting ke basis data sebagai MoU Aktif/Tercatat.";
            if ($parsed['invalid_count'] > 0) {
                $message .= " Namun terdapat {$parsed['invalid_count']} baris yang dilewati karena data tidak lengkap.";
            }

            return redirect()->route('agreements.active')
                ->with('success', $message)
                ->with('invalid_rows', $parsed['invalid_rows']);
        } catch (Exception $e) {
            return back()->with('error', "Terjadi kesalahan saat memproses berkas: {$e->getMessage()}");
        }
    }
}
