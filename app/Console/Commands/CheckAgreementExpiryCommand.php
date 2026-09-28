<?php

namespace App\Console\Commands;

use App\Models\ActivityLog;
use App\Models\Agreement;
use App\Models\ReminderLog;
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

        // ---------------------------------------------------------------------
        // 1. UPDATE OTOMATIS STATUS KEDALUWARSA (End Date Terlewat)
        // ---------------------------------------------------------------------
        $overdueAgreements = Agreement::where('status', 'aktif')
            ->whereNotNull('end_date')
            ->where('end_date', '<', $today)
            ->get();

        foreach ($overdueAgreements as $agr) {
            $agr->update([
                'status' => 'kedaluwarsa',
            ]);

            ActivityLog::log('agreement.expired_automatically', $agr, [
                'official_no' => $agr->official_no,
                'end_date' => $agr->end_date->toDateString(),
            ]);

            // Kirim notifikasi kedaluwarsa
            $subject = "MoU Kedaluwarsa: {$agr->official_no}";
            $message = "Perjanjian kerja sama '{$agr->title}' bersama mitra {$agr->partner?->name} telah melewati batas masa berlaku ({$agr->end_date->translatedFormat('d F Y')}) dan statusnya otomatis diperbarui menjadi Kedaluwarsa.";

            // Beritahu Humas dan PIC Unit
            $recipients = $this->getRecipientsForAgreement($agr, true);
            foreach ($recipients as $user) {
                $notificationService->send($user, $subject, $message, $agr);
            }

            ReminderLog::create([
                'agreement_id' => $agr->id,
                'reminder_type' => 'expiry',
                'threshold_days' => 0,
                'cycle_date' => $today,
                'sent_at' => now(),
            ]);

            $expiredCount++;
        }

        // ---------------------------------------------------------------------
        // 2. PEMERIKSAAN AMBANG MASA BERLAKU (H-180, H-90, H-60, H-30, H-14, H-7)
        // ---------------------------------------------------------------------
        $thresholds = [0, 7, 14, 30, 60, 90, 180];
        $activeAgreements = Agreement::where('status', 'aktif')
            ->whereNotNull('end_date')
            ->where('end_date', '>=', $today)
            ->get();

        foreach ($activeAgreements as $agr) {
            $daysLeft = $agr->remainingDays();
            if ($daysLeft === null) {
                continue;
            }

            foreach ($thresholds as $threshold) {
                if ($daysLeft <= $threshold) {
                    // Cek apakah pengingat untuk ambang ini sudah pernah dikirim
                    $alreadySent = ReminderLog::where('agreement_id', $agr->id)
                        ->where('reminder_type', 'expiry')
                        ->where('threshold_days', $threshold)
                        ->exists();

                    if (!$alreadySent) {
                        // Catat log reminder
                        ReminderLog::create([
                            'agreement_id' => $agr->id,
                            'reminder_type' => 'expiry',
                            'threshold_days' => $threshold,
                            'cycle_date' => $today,
                            'sent_at' => now(),
                        ]);

                        $urgencyText = $daysLeft === 0 ? "HARI INI adalah batas akhir" : "tersisa {$daysLeft} hari lagi";
                        $subject = "[PENGINGAT H-{$threshold}] MoU Segera Berakhir: {$agr->official_no}";
                        $message = "Perhatian: Naskah kerja sama '{$agr->title}' bersama mitra {$agr->partner?->name} akan segera berakhir pada {$agr->end_date->translatedFormat('d F Y')} ({$urgencyText}). Segera lakukan koordinasi dan evaluasi perpanjangan bila diperlukan.";

                        // Jika sisa hari <= 30 hari, sertakan Pimpinan / Direktur
                        $includePimpinan = ($threshold <= 30);
                        $recipients = $this->getRecipientsForAgreement($agr, $includePimpinan);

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
        $autoRenewalAgreements = Agreement::where('status', 'aktif')
            ->where('is_auto_renewal', true)
            ->whereNotNull('end_date')
            ->get();

        $noticeThresholds = [0, 7, 14, 30];
        foreach ($autoRenewalAgreements as $agr) {
            $noticeDate = $agr->noticePeriodDate();
            if (!$noticeDate) {
                continue;
            }

            $daysUntilNotice = (int) $today->diffInDays($noticeDate, false);

            foreach ($noticeThresholds as $nThreshold) {
                if ($daysUntilNotice <= $nThreshold && $daysUntilNotice >= -1) {
                    $alreadySent = ReminderLog::where('agreement_id', $agr->id)
                        ->where('reminder_type', 'notice_period')
                        ->where('threshold_days', $nThreshold)
                        ->exists();

                    if (!$alreadySent) {
                        ReminderLog::create([
                            'agreement_id' => $agr->id,
                            'reminder_type' => 'notice_period',
                            'threshold_days' => $nThreshold,
                            'cycle_date' => $today,
                            'sent_at' => now(),
                        ]);

                        $subject = "[Batas Sanggah Auto-Renewal] MoU {$agr->official_no}";
                        $message = "Pemberitahuan Batas Waktu: Masa sanggah perpanjangan otomatis (*notice period* {$agr->notice_period_days} hari) untuk MoU '{$agr->title}' jatuh tempo pada {$noticeDate->translatedFormat('d F Y')} (sisa {$daysUntilNotice} hari). Bila RSUD bermaksud tidak memperpanjang, surat keberatan resmi harus diajukan sebelum tanggal tersebut.";

                        $recipients = $this->getRecipientsForAgreement($agr, true);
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
        $inProcessAgreements = Agreement::where('status', 'proses')
            ->where('stage', '<', '6')
            ->get();

        foreach ($inProcessAgreements as $agr) {
            $daysInStage = $agr->daysInCurrentStage();

            // Peringatan Awal: Tertahan >= 14 hari
            if ($daysInStage >= 14 && $daysInStage < 21) {
                $alreadySent14 = ReminderLog::where('agreement_id', $agr->id)
                    ->where('reminder_type', 'stalled')
                    ->where('threshold_days', 14)
                    ->exists();

                if (!$alreadySent14) {
                    ReminderLog::create([
                        'agreement_id' => $agr->id,
                        'reminder_type' => 'stalled',
                        'threshold_days' => 14,
                        'cycle_date' => $today,
                        'sent_at' => now(),
                    ]);

                    $subject = "[Peringatan Proses Tertahan] MoU Macet 14 Hari di {$agr->stage_name}";
                    $message = "Usulan kerja sama '{$agr->title}' (No. Reg: {$agr->reference_no}) telah tertahan selama {$daysInStage} hari pada {$agr->stage_name} tanpa ada pergerakan tahapan. Harap segera diperiksa dan ditindaklanjuti.";

                    $recipients = $this->getRecipientsForAgreement($agr, false);
                    foreach ($recipients as $user) {
                        $notificationService->send($user, $subject, $message, $agr);
                    }

                    $stalledNotifiedCount++;
                }
            }

            // Eskalasi Pimpinan: Tertahan >= 21 hari
            if ($daysInStage >= 21) {
                $alreadySent21 = ReminderLog::where('agreement_id', $agr->id)
                    ->where('reminder_type', 'stalled')
                    ->where('threshold_days', 21)
                    ->exists();

                if (!$alreadySent21) {
                    ReminderLog::create([
                        'agreement_id' => $agr->id,
                        'reminder_type' => 'stalled',
                        'threshold_days' => 21,
                        'cycle_date' => $today,
                        'sent_at' => now(),
                    ]);

                    $subject = "🚨 [ESKALASI PIMPINAN] MoU Tertahan Lebih Dari 21 Hari ({$agr->reference_no})";
                    $message = "ESKALASI PIMPINAN: Usulan MoU '{$agr->title}' bersama mitra {$agr->partner?->name} telah tertahan selama {$daysInStage} hari pada {$agr->stage_name}. Proses ini membutuhkan atensi dan arahan dari Pimpinan RSUD Sidawangi.";

                    // Eskalasi khusus menyertakan Pimpinan / Direktur
                    $recipients = $this->getRecipientsForAgreement($agr, true);
                    foreach ($recipients as $user) {
                        $notificationService->send($user, $subject, $message, $agr);
                    }

                    $stalledNotifiedCount++;
                }
            }
        }

        $this->info("Pengecekan selesai:");
        $this->line("- MoU Kedaluwarsa otomatis: {$expiredCount}");
        $this->line("- Notifikasi pengingat masa berlaku: {$expiryNotifiedCount}");
        $this->line("- Notifikasi batas sanggah auto-renewal: {$noticeNotifiedCount}");
        $this->line("- Peringatan/Eskalasi proses tertahan: {$stalledNotifiedCount}");

        return Command::SUCCESS;
    }

    /**
     * Dapatkan daftar staf penerima notifikasi untuk MoU tertentu.
     */
    protected function getRecipientsForAgreement(Agreement $agreement, bool $includePimpinan = false): array
    {
        $users = [];

        // 1. Seluruh staf Humas & Kemitraan
        $humasUsers = User::active()->where('role', 'humas')->get();
        foreach ($humasUsers as $u) {
            $users[$u->id] = $u;
        }

        // 2. PIC unit kerja pemilik MoU
        if ($agreement->department_id) {
            $picUsers = User::active()->whereIn('role', ['unit', 'pic'])
                ->where('department_id', $agreement->department_id)
                ->get();
            foreach ($picUsers as $u) {
                $users[$u->id] = $u;
            }
        }

        // 3. Pimpinan / Direktur jika diminta
        if ($includePimpinan) {
            $pimpinanUsers = User::active()->whereIn('role', ['pimpinan', 'direktur'])->get();
            foreach ($pimpinanUsers as $u) {
                $users[$u->id] = $u;
            }
        }

        return array_values($users);
    }
}
