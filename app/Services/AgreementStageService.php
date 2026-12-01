<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Agreement;
use App\Models\AgreementDocument;
use App\Models\AgreementRequirement;
use App\Models\AgreementStageLog;
use App\Models\RequirementTemplate;
use App\Models\Setting;
use App\Models\User;
use App\Services\Notification\NotificationService;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class AgreementStageService
{
    /**
     * Generate nomor referensi registrasi internal otomatis: TALA/{YEAR}/{SEQ}
     * Contoh: TALA/2026/0001
     */
    public static function generateReferenceNo(): string
    {
        $year = date('Y');
        $format = Setting::get('reference_no_format', 'TALA/{YEAR}/{SEQ}');

        $patternWithYear = str_replace('{YEAR}', $year, $format);

        if (str_contains($patternWithYear, '{SEQ}')) {
            [$prefix, $suffix] = explode('{SEQ}', $patternWithYear, 2);
        } else {
            $prefix = $patternWithYear.'/';
            $suffix = '';
            $format = $format.'/{SEQ}';
        }

        $escapedPrefix = addcslashes($prefix, '%_\\');
        $escapedSuffix = addcslashes($suffix, '%_\\');

        $existingRefs = Agreement::withTrashed()
            ->where('reference_no', 'like', $escapedPrefix.'%'.($suffix !== '' ? $escapedSuffix : ''))
            ->pluck('reference_no');

        $maxSeq = 0;
        foreach ($existingRefs as $ref) {
            if (str_starts_with($ref, $prefix) && ($suffix === '' || str_ends_with($ref, $suffix))) {
                $seqPart = substr($ref, strlen($prefix));
                if ($suffix !== '') {
                    $seqPart = substr($seqPart, 0, -strlen($suffix));
                }
                if (ctype_digit($seqPart)) {
                    $num = (int) $seqPart;
                    if ($num > $maxSeq) {
                        $maxSeq = $num;
                    }
                }
            }
        }

        $nextSeq = max($maxSeq + 1, 1);

        // Pastikan tidak ada duplikasi walaupun ada celah urutan nomor atau data lama
        do {
            $seq = str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
            $candidate = str_replace(['{YEAR}', '{SEQ}'], [$year, $seq], $format);
            $nextSeq++;
        } while (Agreement::withTrashed()->where('reference_no', $candidate)->exists());

        return $candidate;
    }

    /**
     * Deteksi apakah mitra memiliki MoU aktif atau sedang berproses serupa.
     */
    public static function detectDuplicate(int $partnerId, ?string $title = null): ?Agreement
    {
        $agreements = Agreement::where('partner_id', $partnerId)
            ->whereIn('status', ['proses', 'aktif'])
            ->latest('id')
            ->get();

        if ($agreements->isEmpty()) {
            return null;
        }

        if ($title !== null && trim($title) !== '') {
            $needle = mb_strtolower(trim($title));
            $matched = $agreements->first(function (Agreement $item) use ($needle): bool {
                $haystack = mb_strtolower((string) $item->title);

                return str_contains($haystack, $needle) || str_contains($needle, $haystack);
            });

            if ($matched) {
                return $matched;
            }
        }

        return $agreements->first();
    }

    /**
     * Inisiasi pembuatan MoU baru (Tahap 1: Penjajakan Awal)
     * dan otomatis mengisi checklist persyaratan sesuai kategori mitra.
     */
    public static function createAgreement(array $data, User $creator, int $maxAttempts = 3): Agreement
    {
        $attempts = 0;
        while (true) {
            $attempts++;
            try {
                return DB::transaction(function () use ($data, $creator) {
                    $data['reference_no'] = self::generateReferenceNo();
                    $data['stage'] = '1';
                    $data['status'] = 'proses';
                    $data['stage_entered_at'] = now();
                    $data['created_by_id'] = $creator->id;

                    $agreement = Agreement::create($data);

                    // Log tahap awal
                    AgreementStageLog::create([
                        'agreement_id' => $agreement->id,
                        'from_stage' => '0',
                        'to_stage' => '1',
                        'action' => 'lanjut',
                        'actor_id' => $creator->id,
                        'notes' => 'Inisiasi usulan kerja sama baru (Tahap 1: Penjajakan Awal)',
                        'created_at' => now(),
                    ]);

                    // Generate checklist persyaratan otomatis dari master template
                    $partner = $agreement->partner;
                    if ($partner) {
                        $templates = RequirementTemplate::forCategory($partner->category)->get();
                        foreach ($templates as $tmpl) {
                            AgreementRequirement::create([
                                'agreement_id' => $agreement->id,
                                'title' => $tmpl->document_name,
                                'is_mandatory' => $tmpl->is_mandatory,
                                'is_fulfilled' => false,
                                'notes' => $tmpl->description,
                            ]);
                        }
                    }

                    ActivityLog::log('agreement.created', $agreement, [
                        'ref' => $agreement->reference_no,
                        'partner' => $partner?->name,
                    ], $creator);

                    self::dispatchStageNotification(
                        $agreement,
                        "[MoU Baru Ditugaskan] {$agreement->reference_no}",
                        "Usulan kerja sama baru '{$agreement->title}' telah diinisiasi oleh {$creator->name} pada Tahap 1 (Penjajakan Awal).",
                        ['humas'],
                        true,
                        $creator->id
                    );

                    return $agreement;
                });
            } catch (\Illuminate\Database\UniqueConstraintViolationException $e) {
                if ($attempts >= $maxAttempts) {
                    throw $e;
                }
                usleep(50000);
            }
        }
    }

    /**
     * Evaluasi Gate untuk tahap saat ini.
     * Mengembalikan status lolos (can_advance) dan daftar pesan hambatan jika belum memenuhi syarat.
     */
    public static function evaluateGate(Agreement $agreement): array
    {
        $stage = $agreement->stage;
        $canAdvance = true;
        $blockers = [];

        switch ($stage) {
            case '1': // Penjajakan Awal -> Pengumpulan Persyaratan
                if (empty($agreement->partner_id)) {
                    $canAdvance = false;
                    $blockers[] = 'Mitra kerja sama wajib ditentukan.';
                }
                if (empty(trim($agreement->scope ?? ''))) {
                    $canAdvance = false;
                    $blockers[] = 'Ruang lingkup kerja sama wajib diisi sebelum lanjut ke pengumpulan berkas.';
                }
                if (empty($agreement->department_id)) {
                    $canAdvance = false;
                    $blockers[] = 'Unit kerja pengusung RSD Sidawangi wajib ditentukan.';
                }
                break;

            case '2': // Pengumpulan Persyaratan -> Drafting Awal
                $unfulfilledMandatory = $agreement->requirements()
                    ->where('is_mandatory', true)
                    ->where('is_fulfilled', false)
                    ->count();

                if ($unfulfilledMandatory > 0) {
                    $canAdvance = false;
                    $blockers[] = "Terdapat {$unfulfilledMandatory} dokumen persyaratan wajib yang belum terpenuhi (dicentang).";
                }
                break;

            case '3': // Drafting Awal -> Drafting Akhir
                $draftAwalCount = $agreement->documents()
                    ->where('category', 'draft_awal')
                    ->count();

                if ($draftAwalCount === 0) {
                    $canAdvance = false;
                    $blockers[] = 'Berkas Dokumen Draf Awal (PDF/DOCX) wajib diunggah oleh Bagian Hukum.';
                }
                break;

            case '4': // Drafting Akhir -> Pengajuan Tanda Tangan
                $draftAkhirCount = $agreement->documents()
                    ->where('category', 'draft_akhir')
                    ->count();

                if ($draftAkhirCount === 0) {
                    $canAdvance = false;
                    $blockers[] = 'Berkas Dokumen Draf Akhir hasil finalisasi wajib diunggah oleh Bagian Hukum.';
                }
                break;

            case '5': // Pengajuan Tanda Tangan -> Selesai / Aktif
                $canAdvance = false;
                $blockers[] = 'Tahap 5 hanya dapat diselesaikan melalui formulir Penyelesaian Tanda Tangan Resmi (unggah scan PDF TTD dan nomor resmi MoU).';
                break;
        }

        return [
            'can_advance' => $canAdvance,
            'blockers' => $blockers,
        ];
    }

    /**
     * Memajukan tahapan MoU (Advance Stage)
     */
    public static function advanceStage(Agreement $agreement, User $actor, ?string $notes = null): Agreement
    {
        return DB::transaction(function () use ($agreement, $actor, $notes) {
            $agreement = Agreement::whereKey($agreement->id)->lockForUpdate()->firstOrFail();

            if ($agreement->status !== 'proses') {
                throw new Exception('Hanya MoU berstatus proses yang dapat dimajukan tahapnya.');
            }

            $currentStage = (int) $agreement->stage;
            if ($currentStage >= 6) {
                throw new Exception('MoU sudah berada pada tahap selesai.');
            }
            if ($currentStage >= 5) {
                throw new Exception('Tahap 5 hanya dapat diselesaikan melalui form Penyelesaian Tanda Tangan Resmi.');
            }

            $gate = self::evaluateGate($agreement);
            if (! $gate['can_advance']) {
                throw new Exception(implode(' ', $gate['blockers']));
            }

            $nextStage = (string) ($currentStage + 1);

            $agreement->update([
                'stage' => $nextStage,
                'stage_entered_at' => now(),
            ]);

            AgreementStageLog::create([
                'agreement_id' => $agreement->id,
                'from_stage' => (string) $currentStage,
                'to_stage' => $nextStage,
                'action' => 'lanjut',
                'actor_id' => $actor->id,
                'notes' => $notes ?: 'Melangkah ke '.Agreement::stageNames()[$nextStage],
                'created_at' => now(),
            ]);

            ActivityLog::log('agreement.stage_advanced', $agreement, [
                'from' => $currentStage,
                'to' => $nextStage,
            ], $actor);

            $targetRoles = match ($nextStage) {
                '2' => ['humas'],
                '3', '4' => ['legal'],
                '5' => ['pimpinan', 'direktur', 'humas'],
                default => ['humas'],
            };
            $nextStageName = Agreement::stageNames()[$nextStage] ?? "Tahap {$nextStage}";

            self::dispatchStageNotification(
                $agreement,
                "[Perpindahan Tahap] MoU {$agreement->reference_no} ke {$nextStageName}",
                "MoU '{$agreement->title}' telah dimajukan oleh {$actor->name} ke {$nextStageName} dan menunggu tindak lanjut Anda.",
                $targetRoles,
                true,
                $actor->id
            );

            return $agreement;
        });
    }

    /**
     * Mengembalikan tahapan MoU ke tahap sebelumnya (Rollback Stage)
     * Wajib disertai catatan alasan (PRD 6.3 & FR-23)
     */
    public static function rollbackStage(Agreement $agreement, User $actor, string $reason): Agreement
    {
        if (empty(trim($reason))) {
            throw new Exception('Alasan pengembalian tahap wajib diisi.');
        }

        return DB::transaction(function () use ($agreement, $actor, $reason) {
            $agreement = Agreement::whereKey($agreement->id)->lockForUpdate()->firstOrFail();

            if ($agreement->status !== 'proses') {
                throw new Exception('Hanya MoU berstatus proses yang dapat dikembalikan tahapnya.');
            }

            $currentStage = (int) $agreement->stage;
            if ($currentStage <= 1) {
                throw new Exception('MoU sudah berada pada tahap awal (Penjajakan Awal).');
            }
            if ($currentStage >= 6) {
                throw new Exception('MoU yang sudah berada di Tahap 6 tidak dapat dikembalikan ke tahap proses sebelumnya.');
            }

            $prevStage = (string) ($currentStage - 1);

            $agreement->update([
                'stage' => $prevStage,
                'stage_entered_at' => now(),
            ]);

            AgreementStageLog::create([
                'agreement_id' => $agreement->id,
                'from_stage' => (string) $currentStage,
                'to_stage' => $prevStage,
                'action' => 'kembali',
                'actor_id' => $actor->id,
                'notes' => $reason,
                'created_at' => now(),
            ]);

            ActivityLog::log('agreement.stage_rollbacked', $agreement, [
                'from' => $currentStage,
                'to' => $prevStage,
                'reason' => $reason,
            ], $actor);

            $targetRoles = match ($prevStage) {
                '1', '2' => ['humas'],
                '3', '4' => ['legal'],
                default => ['humas'],
            };
            $prevStageName = Agreement::stageNames()[$prevStage] ?? "Tahap {$prevStage}";

            self::dispatchStageNotification(
                $agreement,
                "[Tahap Dikembalikan] MoU {$agreement->reference_no} ke {$prevStageName}",
                "MoU '{$agreement->title}' dikembalikan oleh {$actor->name} ke {$prevStageName}. Alasan: {$reason}",
                $targetRoles,
                true,
                $actor->id
            );

            return $agreement;
        });
    }

    /**
     * Menyelesaikan Tahap 5 (Pengajuan Tanda Tangan) menjadi Selesai / Aktif (Tahap 6)
     * Wajib: nomor resmi MoU, tanggal TTD, tanggal mulai, tanggal berakhir, dan scan PDF TTD resmi.
     */
    public static function completeAgreement(Agreement $agreement, array $data, ?UploadedFile $signedFile, User $actor): Agreement
    {
        $storedPath = null;

        if ($signedFile) {
            $storedPath = $signedFile->store("agreements/{$agreement->id}", 'local');
        }

        try {
            return DB::transaction(function () use ($agreement, $data, $signedFile, $storedPath, $actor) {
                $agreement = Agreement::whereKey($agreement->id)->lockForUpdate()->firstOrFail();

                if ($agreement->status !== 'proses' || $agreement->stage !== '5') {
                    throw new Exception('Penyelesaian tanda tangan hanya dapat diproses pada MoU berstatus proses di Tahap 5 (Pengajuan Tanda Tangan).');
                }

                if (! $signedFile && ! $agreement->documents()->where('category', 'signed_mou')->exists()) {
                    throw new Exception('Berkas pindaian (scan) dokumen MoU asli bertanda tangan (PDF) wajib diunggah.');
                }

                if ($signedFile && $storedPath !== null) {
                    $maxVersion = $agreement->documents()
                        ->withTrashed()
                        ->where('category', 'signed_mou')
                        ->max('version') ?? 0;

                    AgreementDocument::create([
                        'agreement_id' => $agreement->id,
                        'category' => 'signed_mou',
                        'title' => 'Dokumen MoU Resmi Bertanda Tangan.pdf',
                        'file_path' => $storedPath,
                        'file_name' => $signedFile->getClientOriginalName(),
                        'file_size' => $signedFile->getSize(),
                        'mime_type' => $signedFile->getMimeType(),
                        'version' => $maxVersion + 1,
                        'uploaded_by_id' => $actor->id,
                    ]);
                }

                // Hitung tanggal berakhir jika durasi dipilih otomatis
                $startDate = Carbon::parse($data['start_date']);
                $durationMonths = (int) ($data['planned_duration_months'] ?? ($agreement->planned_duration_months ?: 12));
                $endDate = ! empty($data['end_date'])
                    ? Carbon::parse($data['end_date'])
                    : $startDate->copy()->addMonths($durationMonths)->subDay();

                $agreement->update([
                    'official_no' => $data['official_no'],
                    'partner_official_no' => $data['partner_official_no'] ?? null,
                    'signed_date' => $data['signed_date'],
                    'start_date' => $startDate,
                    'end_date' => $endDate,
                    'is_auto_renewal' => ! empty($data['is_auto_renewal']),
                    'notice_period_days' => $data['notice_period_days'] ?? 30,
                    'stage' => '6',
                    'status' => 'aktif',
                    'stage_entered_at' => now(),
                ]);

                $noDescription = "No. RSD Sidawangi: {$data['official_no']}".(! empty($data['partner_official_no']) ? " / No. Mitra: {$data['partner_official_no']}" : '');

                AgreementStageLog::create([
                    'agreement_id' => $agreement->id,
                    'from_stage' => '5',
                    'to_stage' => '6',
                    'action' => 'selesai',
                    'actor_id' => $actor->id,
                    'notes' => "MoU resmi ditandatangani dengan {$noDescription}. Status aktif s/d ".$endDate->translatedFormat('d F Y'),
                    'created_at' => now(),
                ]);

                ActivityLog::log('agreement.completed_and_active', $agreement, [
                    'official_no' => $agreement->official_no,
                    'partner_official_no' => $agreement->partner_official_no,
                    'end_date' => $agreement->end_date->toDateString(),
                ], $actor);

                self::dispatchStageNotification(
                    $agreement,
                    "[MoU Resmi Aktif] {$agreement->official_no}",
                    "MoU '{$agreement->title}' telah selesai ditandatangani (No. Resmi RSD Sidawangi: {$agreement->official_no}) dan resmi aktif hingga {$endDate->translatedFormat('d F Y')}.",
                    ['humas', 'legal'],
                    true,
                    $actor->id
                );

                // Jika dokumen ini adalah perpanjangan dari MoU sebelumnya, update MoU lama menjadi kedaluwarsa resmi (telah digantikan)
                if ($agreement->renewal_of_id) {
                    $original = Agreement::whereKey($agreement->renewal_of_id)->lockForUpdate()->first();
                    if ($original) {
                        $original->update([
                            'status' => 'kedaluwarsa',
                        ]);
                        AgreementStageLog::create([
                            'agreement_id' => $original->id,
                            'from_stage' => $original->stage,
                            'to_stage' => $original->stage,
                            'action' => 'selesai',
                            'actor_id' => $actor->id,
                            'notes' => "Perpanjangan berhasil diselesaikan dan efektif aktif (MoU Baru: {$agreement->official_no}). Status MoU lama ini resmi diarsipkan menjadi Kedaluwarsa.",
                            'created_at' => now(),
                        ]);
                    }
                }

                return $agreement;
            });
        } catch (\Throwable $e) {
            if ($storedPath !== null && Storage::disk('local')->exists($storedPath)) {
                Storage::disk('local')->delete($storedPath);
            }
            throw $e;
        }
    }

    /**
     * Membatalkan MoU resmi dengan alasan wajib.
     */
    public static function cancelAgreement(Agreement $agreement, string $reason, User $actor): Agreement
    {
        if (empty(trim($reason))) {
            throw new Exception('Alasan pembatalan kerja sama wajib diisi.');
        }

        return DB::transaction(function () use ($agreement, $reason, $actor) {
            $agreement = Agreement::whereKey($agreement->id)->lockForUpdate()->firstOrFail();

            if (in_array($agreement->status, ['batal', 'kedaluwarsa'], true)) {
                throw new Exception('MoU yang sudah dibatalkan atau kedaluwarsa tidak dapat dibatalkan lagi.');
            }

            $prevStage = $agreement->stage;

            $agreement->update([
                'status' => 'batal',
                'cancellation_reason' => $reason,
            ]);

            AgreementStageLog::create([
                'agreement_id' => $agreement->id,
                'from_stage' => $prevStage,
                'to_stage' => $prevStage,
                'action' => 'batal',
                'actor_id' => $actor->id,
                'notes' => "MoU Dibatalkan. Alasan: {$reason}",
                'created_at' => now(),
            ]);

            ActivityLog::log('agreement.cancelled', $agreement, ['reason' => $reason], $actor);

            // Jika MoU yang dibatalkan adalah usulan perpanjangan, kembalikan status MoU asal ke status semula
            if ($agreement->renewal_of_id) {
                $original = Agreement::whereKey($agreement->renewal_of_id)->lockForUpdate()->first();
                if ($original && $original->status === 'proses') {
                    $isExpired = $original->end_date && $original->end_date->lt(Carbon::today());
                    $revertedStatus = $isExpired ? 'kedaluwarsa' : 'aktif';
                    $original->update([
                        'status' => $revertedStatus,
                    ]);
                    AgreementStageLog::create([
                        'agreement_id' => $original->id,
                        'from_stage' => $original->stage,
                        'to_stage' => $original->stage,
                        'action' => 'batal',
                        'actor_id' => $actor->id,
                        'notes' => "Proses perpanjangan ({$agreement->reference_no}) dibatalkan. Status MoU dikembalikan menjadi ".($revertedStatus === 'kedaluwarsa' ? 'Kedaluwarsa' : 'Aktif').'.',
                        'created_at' => now(),
                    ]);
                }
            }

            return $agreement;
        });
    }

    /**
     * Membuka kembali MoU yang pernah dibatalkan.
     */
    public static function reopenAgreement(Agreement $agreement, User $actor): Agreement
    {
        return DB::transaction(function () use ($agreement, $actor) {
            $agreement = Agreement::whereKey($agreement->id)->lockForUpdate()->firstOrFail();

            if ($agreement->status !== 'batal') {
                throw new Exception('Hanya MoU yang berstatus batal yang dapat dibuka kembali.');
            }

            $targetStatus = 'proses';
            if ($agreement->stage === '6') {
                $targetStatus = ($agreement->end_date && $agreement->end_date->lt(Carbon::today()))
                    ? 'kedaluwarsa'
                    : 'aktif';
            }

            if ($agreement->renewal_of_id && $targetStatus === 'proses') {
                $parent = Agreement::whereKey($agreement->renewal_of_id)->lockForUpdate()->first();
                if ($parent) {
                    $hasOtherRenewal = $parent->renewals()
                        ->where('id', '!=', $agreement->id)
                        ->where('status', 'proses')
                        ->exists();

                    if ($hasOtherRenewal) {
                        throw new Exception('MoU induk sudah memiliki proses perpanjangan lain yang sedang aktif.');
                    }

                    $parent->update(['status' => 'proses']);
                }
            }

            $agreement->update([
                'status' => $targetStatus,
                'cancellation_reason' => null,
                'stage_entered_at' => now(),
            ]);

            AgreementStageLog::create([
                'agreement_id' => $agreement->id,
                'from_stage' => $agreement->stage,
                'to_stage' => $agreement->stage,
                'action' => 'buka_kembali',
                'actor_id' => $actor->id,
                'notes' => 'MoU dibuka kembali untuk melanjutkan proses kerja sama.',
                'created_at' => now(),
            ]);

            ActivityLog::log('agreement.reopened', $agreement, ['restored_status' => $targetStatus], $actor);

            return $agreement;
        });
    }

    /**
     * Mengajukan Perpanjangan MoU (Renewal Link)
     * Mengaitkan renewal_of_id dan langsung memulai di Tahap 2 (Pengumpulan Persyaratan).
     */
    public static function createRenewalAgreement(Agreement $original, User $creator, array $customData = []): Agreement
    {
        $attempts = 0;
        $maxAttempts = 3;
        while (true) {
            $attempts++;
            try {
                return DB::transaction(function () use ($original, $creator, $customData) {
                    $original = Agreement::whereKey($original->id)->lockForUpdate()->firstOrFail();

                    // 1. Validasi: Perpanjangan hanya bisa masuk ke proses dengan 1 proses unik (cegah perpanjangan ganda)
                    $existingRenewal = $original->renewals()->where('status', 'proses')->first();
                    if ($existingRenewal) {
                        throw new Exception("MoU ini sudah memiliki proses perpanjangan aktif yang sedang berjalan (No. Registrasi: {$existingRenewal->reference_no}, {$existingRenewal->stage_name}). Tidak diperbolehkan membuat proses perpanjangan ganda.");
                    }

                    if ($original->stage !== '6' || ! in_array($original->status, ['aktif', 'kedaluwarsa'], true)) {
                        throw new Exception('Perpanjangan hanya dapat diajukan dari MoU Tahap 6 yang berstatus Aktif atau Kedaluwarsa.');
                    }

                    $refNo = self::generateReferenceNo();
                    $title = $customData['title'] ?? ('Perpanjangan: '.$original->title);

                    $renewal = Agreement::create([
                        'reference_no' => $refNo,
                        'title' => $title,
                        'partner_id' => $original->partner_id,
                        'department_id' => $original->department_id,
                        'pic_user_id' => $original->pic_user_id,
                        'category' => $original->category,
                        'scope' => $customData['scope'] ?? $original->scope,
                        'planned_duration_months' => $customData['planned_duration_months'] ?? ($original->planned_duration_months ?: 24),
                        'renewal_of_id' => $original->id,
                        'stage' => '2', // Mulai langsung di Tahap 2 (Pengumpulan Persyaratan)
                        'status' => 'proses',
                        'stage_entered_at' => now(),
                        'created_by_id' => $creator->id,
                        'accreditation_tag' => $original->accreditation_tag,
                        'starkes_contract_type' => $original->starkes_contract_type,
                    ]);

                    AgreementStageLog::create([
                        'agreement_id' => $renewal->id,
                        'from_stage' => '0',
                        'to_stage' => '2',
                        'action' => 'lanjut',
                        'actor_id' => $creator->id,
                        'notes' => "Pengajuan perpanjangan resmi dari MoU sebelumnya: {$original->reference_no}".($original->official_no ? " (No. Resmi: {$original->official_no})" : ''),
                        'created_at' => now(),
                    ]);

                    // 2. Ubah status MoU lama menjadi 'proses' (bukan kadaluarsa/aktif lagi selama perpanjangan berproses)
                    $prevStatus = $original->status;
                    $original->update([
                        'status' => 'proses',
                    ]);

                    AgreementStageLog::create([
                        'agreement_id' => $original->id,
                        'from_stage' => $original->stage,
                        'to_stage' => $original->stage,
                        'action' => 'lanjut',
                        'actor_id' => $creator->id,
                        'notes' => "Pengajuan perpanjangan kerja sama resmi dimulai (No. Registrasi Baru: {$renewal->reference_no}). Status MoU lama diperbarui dari '{$prevStatus}' menjadi Sedang Diproses.",
                        'created_at' => now(),
                    ]);

                    // Generate checklist persyaratan dari template
                    $partner = $renewal->partner;
                    if ($partner) {
                        $templates = RequirementTemplate::forCategory($partner->category)->get();
                        foreach ($templates as $tmpl) {
                            AgreementRequirement::create([
                                'agreement_id' => $renewal->id,
                                'title' => $tmpl->document_name,
                                'is_mandatory' => $tmpl->is_mandatory,
                                'is_fulfilled' => false,
                                'notes' => $tmpl->description,
                            ]);
                        }
                    }

                    ActivityLog::log('agreement.renewal_initiated', $renewal, [
                        'original_id' => $original->id,
                        'original_ref' => $original->reference_no,
                        'new_ref' => $renewal->reference_no,
                    ], $creator);

                    return $renewal;
                });
            } catch (\Illuminate\Database\UniqueConstraintViolationException $e) {
                if ($attempts >= $maxAttempts) {
                    throw $e;
                }
                usleep(50000);
            }
        }
    }

    /**
     * Kirim notifikasi perpindahan tahap setelah transaksi DB berhasil commit (PRD FR-42).
     */
    protected static function dispatchStageNotification(
        Agreement $agreement,
        string $subject,
        string $message,
        array $roles,
        bool $includeUnitPic = true,
        ?int $excludeUserId = null
    ): void {
        $agreementId = $agreement->id;
        $departmentId = $agreement->department_id;

        DB::afterCommit(function () use ($agreementId, $departmentId, $subject, $message, $roles, $includeUnitPic, $excludeUserId) {
            $freshAgreement = Agreement::find($agreementId);
            if (! $freshAgreement) {
                return;
            }

            $recipients = User::active()->whereIn('role', $roles)->get()->keyBy('id');

            if ($includeUnitPic && $departmentId) {
                $unitUsers = User::active()
                    ->whereIn('role', ['unit', 'pic'])
                    ->where('department_id', $departmentId)
                    ->get();

                foreach ($unitUsers as $unitUser) {
                    $recipients->put($unitUser->id, $unitUser);
                }
            }

            $fullMessage = str_contains($message, 'Silakan login ke Aplikasi SITALA')
                ? $message
                : rtrim($message)."\n\n".NotificationService::loginActionText();

            $notificationService = app(NotificationService::class);
            foreach ($recipients as $user) {
                if ($excludeUserId !== null && (int) $user->id === (int) $excludeUserId) {
                    continue;
                }
                $notificationService->send($user, $subject, $fullMessage, $freshAgreement);
            }
        });
    }
}
