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
use Carbon\Carbon;
use Exception;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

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

        $countThisYear = Agreement::withTrashed()
            ->whereYear('created_at', $year)
            ->count();

        $seq = str_pad($countThisYear + 1, 4, '0', STR_PAD_LEFT);

        return str_replace(['{YEAR}', '{SEQ}'], [$year, $seq], $format);
    }

    /**
     * Deteksi apakah mitra memiliki MoU aktif atau sedang berproses serupa.
     */
    public static function detectDuplicate(int $partnerId, ?string $title = null): ?Agreement
    {
        $query = Agreement::where('partner_id', $partnerId)
            ->whereIn('status', ['proses', 'aktif']);

        if ($title) {
            $query->where(function ($q) use ($title) {
                $q->where('title', 'like', "%{$title}%");
            });
        }

        return $query->first();
    }

    /**
     * Inisiasi pembuatan MoU baru (Tahap 1: Penjajakan Awal)
     * dan otomatis mengisi checklist persyaratan sesuai kategori mitra.
     */
    public static function createAgreement(array $data, User $creator): Agreement
    {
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

            return $agreement;
        });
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
                if (empty(trim($agreement->scope ?? ''))) {
                    $canAdvance = false;
                    $blockers[] = 'Ruang lingkup kerja sama wajib diisi sebelum lanjut ke pengumpulan berkas.';
                }
                if (empty($agreement->department_id)) {
                    $canAdvance = false;
                    $blockers[] = 'Unit kerja pengusung RSUD Sidawangi wajib ditentukan.';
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
                // Form penyelesaian diisi saat menekan tombol penyelesaian tanda tangan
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
        $currentStage = (int) $agreement->stage;
        if ($currentStage >= 6) {
            throw new Exception('MoU sudah berada pada tahap selesai.');
        }

        $gate = self::evaluateGate($agreement);
        if (!$gate['can_advance']) {
            throw new Exception(implode(' ', $gate['blockers']));
        }

        return DB::transaction(function () use ($agreement, $currentStage, $actor, $notes) {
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
                'notes' => $notes ?: 'Melangkah ke ' . Agreement::stageNames()[$nextStage],
                'created_at' => now(),
            ]);

            ActivityLog::log('agreement.stage_advanced', $agreement, [
                'from' => $currentStage,
                'to' => $nextStage,
            ], $actor);

            return $agreement;
        });
    }

    /**
     * Mengembalikan tahapan MoU ke tahap sebelumnya (Rollback Stage)
     * Wajib disertai catatan alasan (PRD 6.3 & FR-23)
     */
    public static function rollbackStage(Agreement $agreement, User $actor, string $reason): Agreement
    {
        $currentStage = (int) $agreement->stage;
        if ($currentStage <= 1) {
            throw new Exception('MoU sudah berada pada tahap awal (Penjajakan Awal).');
        }

        if (empty(trim($reason))) {
            throw new Exception('Alasan pengembalian tahap wajib diisi.');
        }

        return DB::transaction(function () use ($agreement, $currentStage, $actor, $reason) {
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

            return $agreement;
        });
    }

    /**
     * Menyelesaikan Tahap 5 (Pengajuan Tanda Tangan) menjadi Selesai / Aktif (Tahap 6)
     * Wajib: nomor resmi MoU, tanggal TTD, tanggal mulai, tanggal berakhir, dan scan PDF TTD resmi.
     */
    public static function completeAgreement(Agreement $agreement, array $data, ?UploadedFile $signedFile, User $actor): Agreement
    {
        if ($agreement->stage !== '5') {
            throw new Exception('Penyelesaian tanda tangan hanya dapat diproses pada Tahap 5 (Pengajuan Tanda Tangan).');
        }

        if (!$signedFile && $agreement->documents()->where('category', 'signed_mou')->count() === 0) {
            throw new Exception('Berkas pindaian (scan) dokumen MoU asli bertanda tangan (PDF) wajib diunggah.');
        }

        return DB::transaction(function () use ($agreement, $data, $signedFile, $actor) {
            // Upload berkas scan TTD jika dilampirkan
            if ($signedFile) {
                $dir = "agreements/{$agreement->id}";
                $path = $signedFile->store($dir, 'local');

                AgreementDocument::create([
                    'agreement_id' => $agreement->id,
                    'category' => 'signed_mou',
                    'title' => 'Dokumen MoU Resmi Bertanda Tangan.pdf',
                    'file_path' => $path,
                    'file_name' => $signedFile->getClientOriginalName(),
                    'file_size' => $signedFile->getSize(),
                    'mime_type' => $signedFile->getMimeType(),
                    'version' => 1,
                    'uploaded_by_id' => $actor->id,
                ]);
            }

            // Hitung tanggal berakhir jika durasi dipilih otomatis
            $startDate = Carbon::parse($data['start_date']);
            $endDate = !empty($data['end_date'])
                ? Carbon::parse($data['end_date'])
                : $startDate->copy()->addMonths((int) ($data['planned_duration_months'] ?? 12))->subDay();

            $agreement->update([
                'official_no' => $data['official_no'],
                'partner_official_no' => $data['partner_official_no'] ?? null,
                'signed_date' => $data['signed_date'],
                'start_date' => $startDate,
                'end_date' => $endDate,
                'is_auto_renewal' => !empty($data['is_auto_renewal']),
                'notice_period_days' => $data['notice_period_days'] ?? 30,
                'stage' => '6',
                'status' => 'aktif',
                'stage_entered_at' => now(),
            ]);

            $noDescription = "No. RSUD: {$data['official_no']}" . (!empty($data['partner_official_no']) ? " / No. Mitra: {$data['partner_official_no']}" : "");

            AgreementStageLog::create([
                'agreement_id' => $agreement->id,
                'from_stage' => '5',
                'to_stage' => '6',
                'action' => 'selesai',
                'actor_id' => $actor->id,
                'notes' => "MoU resmi ditandatangani dengan {$noDescription}. Status aktif s/d " . $endDate->translatedFormat('d F Y'),
                'created_at' => now(),
            ]);

            ActivityLog::log('agreement.completed_and_active', $agreement, [
                'official_no' => $agreement->official_no,
                'partner_official_no' => $agreement->partner_official_no,
                'end_date' => $agreement->end_date->toDateString(),
            ], $actor);

            return $agreement;
        });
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

            return $agreement;
        });
    }

    /**
     * Membuka kembali MoU yang pernah dibatalkan.
     */
    public static function reopenAgreement(Agreement $agreement, User $actor): Agreement
    {
        if ($agreement->status !== 'batal') {
            throw new Exception('Hanya MoU yang berstatus batal yang dapat dibuka kembali.');
        }

        return DB::transaction(function () use ($agreement, $actor) {
            $agreement->update([
                'status' => 'proses',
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

            ActivityLog::log('agreement.reopened', $agreement, [], $actor);

            return $agreement;
        });
    }

    /**
     * Mengajukan Perpanjangan MoU (Renewal Link)
     * Mengaitkan renewal_of_id dan langsung memulai di Tahap 2 (Pengumpulan Persyaratan).
     */
    public static function createRenewalAgreement(Agreement $original, User $creator, array $customData = []): Agreement
    {
        return DB::transaction(function () use ($original, $creator, $customData) {
            $refNo = self::generateReferenceNo();
            $title = $customData['title'] ?? ('Perpanjangan: ' . $original->title);

            $renewal = Agreement::create([
                'reference_no' => $refNo,
                'title' => $title,
                'partner_id' => $original->partner_id,
                'department_id' => $original->department_id,
                'category' => $original->category,
                'scope' => $customData['scope'] ?? $original->scope,
                'planned_duration_months' => $customData['planned_duration_months'] ?? ($original->planned_duration_months ?: 24),
                'renewal_of_id' => $original->id,
                'stage' => '2', // Mulai langsung di Tahap 2 (Pengumpulan Persyaratan)
                'status' => 'proses',
                'stage_entered_at' => now(),
                'created_by_id' => $creator->id,
                'accreditation_tag' => $original->accreditation_tag,
            ]);

            AgreementStageLog::create([
                'agreement_id' => $renewal->id,
                'from_stage' => '0',
                'to_stage' => '2',
                'action' => 'lanjut',
                'actor_id' => $creator->id,
                'notes' => "Pengajuan perpanjangan resmi dari MoU sebelumnya: {$original->reference_no}" . ($original->official_no ? " (No. Resmi: {$original->official_no})" : ''),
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
    }
}
