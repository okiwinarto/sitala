<?php

namespace App\Console\Commands;

use App\Models\ActivityLog;
use App\Models\Agreement;
use App\Models\ReminderLog;
use App\Models\Setting;
use App\Models\User;
use App\Services\Notification\NotificationService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class CheckAgreementExpiryCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'tala:check-expiry';

    /**
     * The console command description.
     */
    protected $description = 'Periksa ambang masa berlaku MoU (H-180 s/d Hari-H), batas sanggah auto-renewal, eskalasi stalled, dan update otomatis status kedaluwarsa';

    /**
     * Cache daftar user per peran agar tidak terjadi query berulang di dalam loop.
     */
    protected ?array $roleUsersCache = null;

    /**
     * Execute the console command.
     */
    public function handle(NotificationService $notificationService): int
    {
        $this->info('Memulai pengecekan otomatis masa berlaku MoU dan deteksi proses tertahan...');

        $today = Carbon::today();
        $expiredCount = 0;
        $expiryNotifiedCount = 0;
        $noticeNotifiedCount = 0;
        $stalledNotifiedCount = 0;

        $thresholds = $this->parseThresholds(Setting::get('reminder_thresholds', '180, 90, 60, 30, 14, 7, 0'));
        $stalledWarningDays = max(1, (int) Setting::get('stalled_warning_threshold_days', 14));
        $stalledEscalationDays = max($stalledWarningDays + 1, (int) Setting::get('stalled_escalation_threshold_days', 21));

        // ---------------------------------------------------------------------
        // 1. UPDATE OTOMATIS STATUS KEDALUWARSA (End Date Terlewat)
        // ---------------------------------------------------------------------
        $overdueAgreements = Agreement::with('partner')
            ->where('status', 'aktif')
            ->whereNotNull('end_date')
            ->where('end_date', '<', $today)
            ->get();

        foreach ($overdueAgreements as $agr) {
            $agr->update([
                'status' => 'kedaluwarsa',
            ]);

            $cycleDate = $agr->end_date->toDateString();

            ActivityLog::log(
                $agr->is_auto_renewal ? 'agreement.auto_renewal_period_reached' : 'agreement.expired_automatically',
                $agr,
                [
                    'official_no' => $agr->official_no,
                    'end_date' => $cycleDate,
                    'is_auto_renewal' => (bool) $agr->is_auto_renewal,
                ]
            );

            $alreadyLogged = ReminderLog::where('agreement_id', $agr->id)
                ->where('reminder_type', 'expiry')
                ->where('threshold_days', 0)
                ->where('cycle_date', $cycleDate)
                ->exists();

            if (! $alreadyLogged) {
                ReminderLog::firstOrCreate(
                    [
                        'agreement_id' => $agr->id,
                        'reminder_type' => 'expiry',
                        'threshold_days' => 0,
                        'cycle_date' => $cycleDate,
                    ],
                    ['sent_at' => now()]
                );

                $subject = $agr->is_auto_renewal
                    ? "Konfirmasi Auto-Renewal Diperlukan: {$agr->official_no}"
                    : "MoU Kedaluwarsa: {$agr->official_no}";

                $message = $agr->is_auto_renewal
                    ? "Perjanjian kerja sama '{$agr->title}' bersama mitra {$agr->partner?->name} memiliki klausul Auto-Renewal dan telah melewati tanggal berakhir ({$agr->end_date->translatedFormat('d F Y')}). Harap konfirmasi perpanjangan atau arsipkan dokumen."
                    : "Perjanjian kerja sama '{$agr->title}' bersama mitra {$agr->partner?->name} telah melewati batas masa berlaku ({$agr->end_date->translatedFormat('d F Y')}) dan statusnya otomatis diperbarui menjadi Kedaluwarsa.";
                $message .= "\n\n".NotificationService::loginActionText();

                $recipients = $this->getRecipientsForAgreement($agr, true, true);
                foreach ($recipients as $user) {
                    $notificationService->send($user, $subject, $message, $agr);
                }
            }

            $expiredCount++;
        }

        // ---------------------------------------------------------------------
        // 2. PEMERIKSAAN AMBANG MASA BERLAKU (Sesuai Setting Admin, bawaan H-180 s/d H-0)
        // ---------------------------------------------------------------------
        $activeAgreements = Agreement::with('partner')
            ->where('status', 'aktif')
            ->whereNotNull('end_date')
            ->where('end_date', '>=', $today)
            ->get();

        foreach ($activeAgreements as $agr) {
            $daysLeft = $agr->remainingDays();
            if ($daysLeft === null) {
                continue;
            }

            $cycleDate = $agr->end_date->toDateString();

            foreach ($thresholds as $threshold) {
                if ($daysLeft <= $threshold) {
                    $alreadySent = ReminderLog::where('agreement_id', $agr->id)
                        ->where('reminder_type', 'expiry')
                        ->where('threshold_days', $threshold)
                        ->where('cycle_date', $cycleDate)
                        ->exists();

                    if (! $alreadySent) {
                        ReminderLog::firstOrCreate(
                            [
                                'agreement_id' => $agr->id,
                                'reminder_type' => 'expiry',
                                'threshold_days' => $threshold,
                                'cycle_date' => $cycleDate,
                            ],
                            ['sent_at' => now()]
                        );

                        $urgencyText = $daysLeft === 0 ? 'HARI INI adalah batas akhir' : "tersisa {$daysLeft} hari lagi";
                        $subject = "[PENGINGAT H-{$threshold}] MoU Segera Berakhir: {$agr->official_no}";
                        $message = "Perhatian: Naskah kerja sama '{$agr->title}' bersama mitra {$agr->partner?->name} akan segera berakhir pada {$agr->end_date->translatedFormat('d F Y')} ({$urgencyText}). Segera lakukan koordinasi dan evaluasi perpanjangan bila diperlukan.\n\n".NotificationService::loginActionText();

                        $includePimpinan = ($threshold <= 30);
                        $recipients = $this->getRecipientsForAgreement($agr, $includePimpinan, true);

                        foreach ($recipients as $user) {
                            $notificationService->send($user, $subject, $message, $agr);
                        }

                        $expiryNotifiedCount++;
                    }

                    break; // Hanya picu satu ambang terdekat per siklus harian
                }
            }
        }

        // ---------------------------------------------------------------------
        // 3. PEMERIKSAAN BATAS SANGGAH KLAUSUL AUTO-RENEWAL
        // ---------------------------------------------------------------------
        $autoRenewalAgreements = Agreement::with('partner')
            ->where('status', 'aktif')
            ->where('is_auto_renewal', true)
            ->whereNotNull('end_date')
            ->where('end_date', '>=', $today)
            ->get();

        $noticeThresholds = [0, 7, 14, 30];
        foreach ($autoRenewalAgreements as $agr) {
            $noticeDate = $agr->noticePeriodDate();
            if (! $noticeDate) {
                continue;
            }

            $daysUntilNotice = (int) $today->diffInDays($noticeDate->copy()->startOfDay(), false);
            $cycleDate = $noticeDate->toDateString();

            foreach ($noticeThresholds as $nThreshold) {
                if ($daysUntilNotice <= $nThreshold && $today->lte($agr->end_date)) {
                    $alreadySent = ReminderLog::where('agreement_id', $agr->id)
                        ->where('reminder_type', 'notice_period')
                        ->where('threshold_days', $nThreshold)
                        ->where('cycle_date', $cycleDate)
                        ->exists();

                    if (! $alreadySent) {
                        ReminderLog::firstOrCreate(
                            [
                                'agreement_id' => $agr->id,
                                'reminder_type' => 'notice_period',
                                'threshold_days' => $nThreshold,
                                'cycle_date' => $cycleDate,
                            ],
                            ['sent_at' => now()]
                        );

                        $daysInfo = $daysUntilNotice >= 0
                            ? "sisa {$daysUntilNotice} hari"
                            : 'terlewat '.abs($daysUntilNotice).' hari';

                        $subject = "[Batas Sanggah Auto-Renewal] MoU {$agr->official_no}";
                        $message = "Pemberitahuan Batas Waktu: Masa sanggah perpanjangan otomatis (notice period {$agr->notice_period_days} hari) untuk MoU '{$agr->title}' jatuh tempo pada {$noticeDate->translatedFormat('d F Y')} ({$daysInfo}). Bila RSD Sidawangi bermaksud tidak memperpanjang, surat keberatan resmi harus diajukan sebelum tanggal tersebut.\n\n".NotificationService::loginActionText();

                        $recipients = $this->getRecipientsForAgreement($agr, true, true);
                        foreach ($recipients as $user) {
                            $notificationService->send($user, $subject, $message, $agr);
                        }

                        $noticeNotifiedCount++;
                    }

                    break;
                }
            }
        }

        // ---------------------------------------------------------------------
        // 4. PEMERIKSAAN PROSES TERTAHAN (STALLED) & ESKALASI PIMPINAN
        // ---------------------------------------------------------------------
        $inProcessAgreements = Agreement::with('partner')
            ->where('status', 'proses')
            ->whereIn('stage', ['1', '2', '3', '4', '5'])
            ->get();

        foreach ($inProcessAgreements as $agr) {
            $daysInStage = $agr->daysInCurrentStage();
            $stageCycleDate = $agr->stage_entered_at
                ? $agr->stage_entered_at->toDateString()
                : $today->toDateString();

            // Peringatan Awal: Tertahan >= threshold warning (bawaan 14 hari)
            if ($daysInStage >= $stalledWarningDays && $daysInStage < $stalledEscalationDays) {
                $alreadySentWarning = ReminderLog::where('agreement_id', $agr->id)
                    ->where('reminder_type', 'stalled')
                    ->where('threshold_days', $stalledWarningDays)
                    ->where('cycle_date', $stageCycleDate)
                    ->exists();

                if (! $alreadySentWarning) {
                    ReminderLog::firstOrCreate(
                        [
                            'agreement_id' => $agr->id,
                            'reminder_type' => 'stalled',
                            'threshold_days' => $stalledWarningDays,
                            'cycle_date' => $stageCycleDate,
                        ],
                        ['sent_at' => now()]
                    );

                    $subject = "[Peringatan Proses Tertahan] MoU Macet {$stalledWarningDays} Hari di {$agr->stage_name}";
                    $message = "Usulan kerja sama '{$agr->title}' (No. Reg: {$agr->reference_no}) telah tertahan selama {$daysInStage} hari pada {$agr->stage_name} tanpa ada pergerakan tahapan. Harap segera diperiksa dan ditindaklanjuti.\n\n".NotificationService::loginActionText();

                    $recipients = $this->getRecipientsForAgreement($agr, false, in_array($agr->stage, ['3', '4'], true));
                    foreach ($recipients as $user) {
                        $notificationService->send($user, $subject, $message, $agr);
                    }

                    $stalledNotifiedCount++;
                }
            }

            // Eskalasi Pimpinan: Tertahan >= threshold escalation (bawaan 21 hari)
            if ($daysInStage >= $stalledEscalationDays) {
                $alreadySentEscalation = ReminderLog::where('agreement_id', $agr->id)
                    ->where('reminder_type', 'stalled')
                    ->where('threshold_days', $stalledEscalationDays)
                    ->where('cycle_date', $stageCycleDate)
                    ->exists();

                if (! $alreadySentEscalation) {
                    ReminderLog::firstOrCreate(
                        [
                            'agreement_id' => $agr->id,
                            'reminder_type' => 'stalled',
                            'threshold_days' => $stalledEscalationDays,
                            'cycle_date' => $stageCycleDate,
                        ],
                        ['sent_at' => now()]
                    );

                    $subject = "🚨 [ESKALASI PIMPINAN] MoU Tertahan Lebih Dari {$stalledEscalationDays} Hari ({$agr->reference_no})";
                    $message = "ESKALASI PIMPINAN: Usulan MoU '{$agr->title}' bersama mitra {$agr->partner?->name} telah tertahan selama {$daysInStage} hari pada {$agr->stage_name}. Proses ini membutuhkan atensi dan arahan dari Pimpinan RSD Sidawangi.\n\n".NotificationService::loginActionText();

                    $recipients = $this->getRecipientsForAgreement($agr, true, in_array($agr->stage, ['3', '4'], true));
                    foreach ($recipients as $user) {
                        $notificationService->send($user, $subject, $message, $agr);
                    }

                    $stalledNotifiedCount++;
                }
            }
        }

        $this->info('Pengecekan selesai:');
        $this->line("- MoU Kedaluwarsa otomatis: {$expiredCount}");
        $this->line("- Notifikasi pengingat masa berlaku: {$expiryNotifiedCount}");
        $this->line("- Notifikasi batas sanggah auto-renewal: {$noticeNotifiedCount}");
        $this->line("- Peringatan/Eskalasi proses tertahan: {$stalledNotifiedCount}");

        return Command::SUCCESS;
    }

    /**
     * Parse konfigurasi ambang batas pengingat (contoh: "180, 90, 60, 30, 14, 7, 0").
     *
     * @return array<int, int>
     */
    protected function parseThresholds(mixed $raw): array
    {
        $parts = array_filter(array_map('trim', explode(',', (string) $raw)), fn ($v) => $v !== '' && is_numeric($v));
        $values = array_values(array_unique(array_map('intval', $parts)));
        sort($values);

        return ! empty($values) ? $values : [0, 7, 14, 30, 60, 90, 180];
    }

    /**
     * Dapatkan daftar staf penerima notifikasi untuk MoU tertentu.
     */
    protected function getRecipientsForAgreement(Agreement $agreement, bool $includePimpinan = false, bool $includeLegal = true): array
    {
        if ($this->roleUsersCache === null) {
            $this->roleUsersCache = [
                'humas' => User::active()->where('role', 'humas')->get(),
                'legal' => User::active()->where('role', 'legal')->get(),
                'pimpinan' => User::active()->whereIn('role', ['pimpinan', 'direktur'])->get(),
                'unit_by_dept' => User::active()->whereIn('role', ['unit', 'pic'])->get()->groupBy('department_id'),
            ];
        }

        $users = [];

        foreach ($this->roleUsersCache['humas'] as $u) {
            $users[$u->id] = $u;
        }

        if ($includeLegal) {
            foreach ($this->roleUsersCache['legal'] as $u) {
                $users[$u->id] = $u;
            }
        }

        if ($agreement->department_id && isset($this->roleUsersCache['unit_by_dept'][$agreement->department_id])) {
            foreach ($this->roleUsersCache['unit_by_dept'][$agreement->department_id] as $u) {
                $users[$u->id] = $u;
            }
        }

        if ($includePimpinan) {
            foreach ($this->roleUsersCache['pimpinan'] as $u) {
                $users[$u->id] = $u;
            }
        }

        return array_values($users);
    }
}
