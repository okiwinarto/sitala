<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Agreement;
use App\Models\AgreementComment;
use App\Models\AgreementDocument;
use App\Models\AgreementRequirement;
use App\Models\Department;
use App\Models\Partner;
use App\Models\Setting;
use App\Services\AgreementStageService;
use Exception;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AgreementProcessController extends Controller
{
    use AuthorizesRequests;

    /**
     * Tampilkan daftar MoU yang sedang dalam proses (Tahap 1 - 5).
     * Mendukung tampilan tabel dan tampilan Kanban Board.
     */
    public function index(Request $request): View
    {
        $user = auth()->user();
        $isUnitScoped = in_array($user->role, ['unit', 'pic'], true);
        $viewMode = $request->input('view', 'kanban'); // bawaan kanban untuk kemudahan pemantauan
        $stalledThreshold = Setting::get('stalled_threshold_days', 14);

        $applyUnitScope = function ($q) use ($isUnitScoped, $user): void {
            if ($isUnitScoped) {
                if ($user->department_id !== null) {
                    $q->where('department_id', $user->department_id);
                } else {
                    $q->whereRaw('1 = 0');
                }
            }
        };

        $query = Agreement::with(['partner', 'department', 'pic', 'renewals'])
            ->whereIn('status', ['proses', 'batal'])
            ->whereIn('stage', ['1', '2', '3', '4', '5'])
            ->latest('stage_entered_at');

        $applyUnitScope($query);

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('reference_no', 'like', "%{$search}%")
                    ->orWhereHas('partner', fn ($p) => $p->where('name', 'like', "%{$search}%"));
            });
        }

        if ($request->filled('stage')) {
            $query->where('stage', $request->input('stage'));
        }

        if ($request->filled('department_id')) {
            $query->where('department_id', $request->input('department_id'));
        }

        if ($viewMode === 'kanban') {
            $allAgreements = $query->get();
            // Kelompokkan per tahapan 1..5
            $kanbanColumns = [
                '1' => $allAgreements->where('stage', '1')->where('status', 'proses'),
                '2' => $allAgreements->where('stage', '2')->where('status', 'proses'),
                '3' => $allAgreements->where('stage', '3')->where('status', 'proses'),
                '4' => $allAgreements->where('stage', '4')->where('status', 'proses'),
                '5' => $allAgreements->where('stage', '5')->where('status', 'proses'),
                'batal' => $allAgreements->where('status', 'batal'),
            ];
            $agreements = null;
        } else {
            $agreements = $query->paginate(15)->withQueryString();
            $kanbanColumns = null;
        }

        $departmentsQuery = Department::active()->orderBy('name');
        if ($isUnitScoped) {
            $user->department_id !== null
                ? $departmentsQuery->where('id', $user->department_id)
                : $departmentsQuery->whereRaw('1 = 0');
        }
        $departments = $departmentsQuery->get();

        $totalInProcessQuery = Agreement::where('status', 'proses')->whereIn('stage', ['1', '2', '3', '4', '5']);
        $applyUnitScope($totalInProcessQuery);
        $totalInProcess = $totalInProcessQuery->count();

        $stalledQuery = Agreement::where('status', 'proses')
            ->whereIn('stage', ['1', '2', '3', '4', '5'])
            ->where('stage_entered_at', '<=', now()->subDays((int) $stalledThreshold));
        $applyUnitScope($stalledQuery);
        $stalledCount = $stalledQuery->count();

        return view('agreements.process.index', compact(
            'viewMode',
            'agreements',
            'kanbanColumns',
            'departments',
            'totalInProcess',
            'stalledCount',
            'stalledThreshold'
        ));
    }

    /**
     * Formulir inisiasi usulan MoU baru (Tahap 1: Penjajakan Awal).
     */
    public function create(): View
    {
        $this->authorize('create', Agreement::class);

        $user = auth()->user();
        $partners = Partner::active()->orderBy('name')->get();
        $departmentsQuery = Department::active()->orderBy('name');
        if (in_array($user->role, ['unit', 'pic'], true)) {
            $user->department_id !== null
                ? $departmentsQuery->where('id', $user->department_id)
                : $departmentsQuery->whereRaw('1 = 0');
        }
        $departments = $departmentsQuery->get();
        $nextRefNo = AgreementStageService::generateReferenceNo();

        return view('agreements.process.create', compact('partners', 'departments', 'nextRefNo'));
    }

    /**
     * Endpoint API JSON untuk pengecekan anti-duplikasi kerja sama aktif.
     */
    public function checkDuplicate(Request $request): JsonResponse
    {
        $partnerId = (int) $request->input('partner_id');
        $title = $request->input('title');

        if (! $partnerId) {
            return response()->json(['has_duplicate' => false]);
        }

        $duplicate = AgreementStageService::detectDuplicate($partnerId, $title);

        if ($duplicate) {
            return response()->json([
                'has_duplicate' => true,
                'agreement' => [
                    'id' => $duplicate->id,
                    'reference_no' => $duplicate->reference_no,
                    'official_no' => $duplicate->official_no,
                    'partner_official_no' => $duplicate->partner_official_no,
                    'title' => $duplicate->title,
                    'status' => $duplicate->status,
                    'stage' => $duplicate->stage_name,
                    'end_date' => $duplicate->end_date ? $duplicate->end_date->translatedFormat('d M Y') : null,
                ],
            ]);
        }

        return response()->json(['has_duplicate' => false]);
    }

    /**
     * Simpan inisiasi MoU baru.
     */
    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Agreement::class);

        $user = auth()->user();
        if (in_array($user->role, ['unit', 'pic'], true)) {
            abort_if($user->department_id === null, 403, 'Akun unit kerja Anda belum terhubung dengan departemen.');
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'partner_id' => ['required', Rule::exists('partners', 'id')->whereNull('deleted_at')],
            'department_id' => ['required', Rule::exists('departments', 'id')->whereNull('deleted_at')],
            'category' => ['required', 'string', 'max:100'],
            'scope' => ['required', 'string'],
            'planned_duration_months' => ['required', 'integer', 'min:1', 'max:120'],
            'target_completion_date' => ['nullable', 'date'],
            'accreditation_tag' => ['nullable', 'string', 'max:50'],
        ], [
            'title.required' => 'Judul usulan kerja sama wajib diisi.',
            'partner_id.required' => 'Mitra kerja sama wajib dipilih.',
            'department_id.required' => 'Unit pengusung RSUD wajib ditentukan.',
            'scope.required' => 'Ruang lingkup awal kerja sama wajib diisi.',
        ]);

        if (in_array($user->role, ['unit', 'pic'], true)) {
            $validated['department_id'] = $user->department_id;
        }

        $agreement = AgreementStageService::createAgreement($validated, $user);

        return redirect()->route('agreements.show', $agreement)
            ->with('success', "Usulan MoU {$agreement->reference_no} berhasil diinisiasi. Checklist persyaratan telah disiapkan otomatis.");
    }

    /**
     * Tampilkan detail MoU lengkap: Stepper 6 tahap, tab informasi, dan panel aksi Gate.
     */
    public function show(Agreement $agreement): View
    {
        $this->authorize('view', $agreement);

        $agreement->load([
            'partner',
            'department',
            'pic',
            'requirements.fulfilledBy',
            'documents.uploader',
            'pks.department',
            'evaluations.evaluator',
            'stageLogs.actor',
            'comments.user',
            'renewalOf',
        ]);

        $gate = AgreementStageService::evaluateGate($agreement);
        $stalledThreshold = (int) Setting::get('stalled_threshold_days', 14);
        $departments = Department::orderBy('name')->get();

        return view('agreements.process.show', compact('agreement', 'gate', 'stalledThreshold', 'departments'));
    }

    /**
     * Memajukan tahap MoU ke tahap berikutnya (Advance Stage).
     */
    public function advance(Request $request, Agreement $agreement): RedirectResponse
    {
        $this->authorize('advance', $agreement);

        $notes = $request->input('notes');

        try {
            AgreementStageService::advanceStage($agreement, auth()->user(), $notes);

            return back()->with('success', "MoU berhasil dimajukan ke {$agreement->stage_name}.");
        } catch (Exception $e) {
            return back()->with('error', "Gagal memajukan tahap: {$e->getMessage()}");
        }
    }

    /**
     * Mengembalikan tahap MoU ke tahap sebelumnya (Rollback Stage).
     * Wajib menyertakan catatan alasan.
     */
    public function rollback(Request $request, Agreement $agreement): RedirectResponse
    {
        $this->authorize('rollback', $agreement);

        $request->validate([
            'reason' => ['required', 'string', 'min:5'],
        ], [
            'reason.required' => 'Alasan pengembalian tahap wajib diisi.',
            'reason.min' => 'Alasan pengembalian minimal 5 karakter.',
        ]);

        try {
            AgreementStageService::rollbackStage($agreement, auth()->user(), $request->input('reason'));

            return back()->with('success', "MoU berhasil dikembalikan ke {$agreement->stage_name}. Alasan telah dicatat di riwayat.");
        } catch (Exception $e) {
            return back()->with('error', "Gagal mengembalikan tahap: {$e->getMessage()}");
        }
    }

    /**
     * Menyelesaikan Tahap 5 (Pengajuan Tanda Tangan) menjadi Selesai / Aktif (Tahap 6).
     */
    public function complete(Request $request, Agreement $agreement): RedirectResponse
    {
        $this->authorize('complete', $agreement);

        $validated = $request->validate([
            'official_no' => ['required', 'string', 'max:100'],
            'partner_official_no' => ['nullable', 'string', 'max:100'],
            'signed_date' => ['required', 'date'],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'planned_duration_months' => ['nullable', 'integer', 'min:1', 'max:120'],
            'is_auto_renewal' => ['nullable', 'boolean'],
            'notice_period_days' => ['nullable', 'integer', 'min:7', 'max:180'],
            'signed_file' => ['nullable', 'file', 'mimes:pdf', 'max:10240'], // max 10MB PDF
        ], [
            'official_no.required' => 'Nomor resmi MoU RSD Sidawangi yang ditandatangani wajib diisi.',
            'signed_date.required' => 'Tanggal penandatanganan wajib diisi.',
            'start_date.required' => 'Tanggal mulai berlaku wajib diisi.',
            'signed_file.mimes' => 'Berkas pindaian tanda tangan wajib berformat PDF.',
        ]);

        try {
            AgreementStageService::completeAgreement(
                $agreement,
                $validated,
                $request->file('signed_file'),
                auth()->user()
            );

            return redirect()->route('agreements.show', $agreement)
                ->with('success', "Selamat! MoU resmi No. {$agreement->official_no} telah selesai dan kini berstatus AKTIF.");
        } catch (Exception $e) {
            return back()->with('error', "Gagal menyelesaikan tanda tangan: {$e->getMessage()}")->withInput();
        }
    }

    /**
     * Membatalkan MoU.
     */
    public function cancel(Request $request, Agreement $agreement): RedirectResponse
    {
        $this->authorize('cancel', $agreement);

        $request->validate([
            'cancel_reason' => ['required', 'string', 'min:5'],
        ], [
            'cancel_reason.required' => 'Alasan pembatalan kerja sama wajib diisi.',
        ]);

        try {
            AgreementStageService::cancelAgreement($agreement, $request->input('cancel_reason'), auth()->user());

            return back()->with('warning', 'MoU telah resmi dibatalkan.');
        } catch (Exception $e) {
            return back()->with('error', "Gagal membatalkan: {$e->getMessage()}");
        }
    }

    /**
     * Membuka kembali MoU yang dibatalkan.
     */
    public function reopen(Agreement $agreement): RedirectResponse
    {
        $this->authorize('reopen', $agreement);

        try {
            AgreementStageService::reopenAgreement($agreement, auth()->user());

            return back()->with('success', 'MoU berhasil dibuka kembali untuk melanjutkan proses kerja sama.');
        } catch (Exception $e) {
            return back()->with('error', "Gagal membuka kembali: {$e->getMessage()}");
        }
    }

    /**
     * Toggle checklist persyaratan (Centang terpenuhi / belum).
     */
    public function toggleRequirement(Request $request, Agreement $agreement, AgreementRequirement $requirement): RedirectResponse
    {
        $this->authorize('toggleRequirement', $agreement);

        if ($requirement->agreement_id !== $agreement->id) {
            abort(404);
        }

        $isFulfilled = ! $requirement->is_fulfilled;

        $requirement->update([
            'is_fulfilled' => $isFulfilled,
            'fulfilled_at' => $isFulfilled ? now() : null,
            'fulfilled_by_id' => $isFulfilled ? auth()->id() : null,
        ]);

        ActivityLog::log('requirement.toggled', $agreement, [
            'requirement' => $requirement->title,
            'fulfilled' => $isFulfilled,
        ]);

        return back()->with('success', 'Status checklist persyaratan berhasil diperbarui.');
    }

    /**
     * Tambah komentar diskusi internal pada MoU.
     */
    public function storeComment(Request $request, Agreement $agreement): RedirectResponse
    {
        $this->authorize('view', $agreement);

        $request->validate([
            'comment_text' => ['required', 'string', 'min:2'],
        ], [
            'comment_text.required' => 'Pesan komentar tidak boleh kosong.',
        ]);

        AgreementComment::create([
            'agreement_id' => $agreement->id,
            'user_id' => auth()->id(),
            'comment_text' => $request->input('comment_text'),
        ]);

        ActivityLog::log('comment.added', $agreement);

        return back()->with('success', 'Komentar diskusi berhasil ditambahkan.');
    }

    /**
     * Regenerasi tautan magic link upload berkas mandiri untuk pihak mitra eksternal.
     */
    public function regenerateMagicLink(Request $request, Agreement $agreement): RedirectResponse
    {
        $this->authorize('manageMagicLink', $agreement);

        $days = (int) $request->input('valid_days', 14);
        if ($days < 1 || $days > 90) {
            $days = 14;
        }

        $token = $agreement->generateGuestUploadToken($days);

        ActivityLog::log('magic_link.regenerated', $agreement, [
            'valid_days' => $days,
            'expires_at' => $agreement->guest_upload_token_expires_at,
        ]);

        return back()->with('success', "Tautan portal unggah mitra berhasil diperbarui (berlaku {$days} hari ke depan).");
    }
}
