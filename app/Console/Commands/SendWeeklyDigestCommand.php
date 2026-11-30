<?php

namespace App\Console\Commands;

use App\Models\Agreement;
use App\Models\Setting;
use App\Models\User;
use App\Services\Notification\NotificationService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class SendWeeklyDigestCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'tala:send-weekly-digest';

    /**
     * The console command description.
     */
    protected $description = 'Kirim ringkasan eksekutif mingguan status MoU RSD Sidawangi kepada Direktur/Pimpinan dan Humas';

    /**
     * Execute the console command.
     */
    public function handle(NotificationService $notificationService): int
    {
        $this->info('Menyiapkan ringkasan mingguan eksekutif MoU RSD Sidawangi...');

        $today = Carbon::today();
        $target90 = Carbon::today()->addDays(90);
        $stalledDays = max(1, (int) Setting::get('stalled_warning_threshold_days', 14));

        $totalActive = Agreement::active()->count();
        $expiringCount = Agreement::expiringSoon(90)->count();
        $expiredCount = Agreement::expired()->count();
        $inProcessCount = Agreement::inProcess()->count();

        // Cari MoU yang tertahan (> threshold warning)
        $stalledList = Agreement::inProcess()
            ->get()
            ->filter(fn ($a) => $a->daysInCurrentStage() >= $stalledDays);

        // Cari 5 MoU terdekat yang akan berakhir
        $upcomingExpiring = Agreement::with('partner')
            ->active()
            ->whereNotNull('end_date')
            ->whereBetween('end_date', [$today, $target90])
            ->orderBy('end_date', 'asc')
            ->take(5)
            ->get();

        $digestSubject = "📊 [Ringkasan Mingguan SI TALA] Status Kerja Sama RSD Sidawangi (" . $today->translatedFormat('d F Y') . ")";

        $digestMessage = "Yth. Pimpinan & Tim Kemitraan RSD Sidawangi,\n\nBerikut ringkasan berkas kerja sama per {$today->translatedFormat('d F Y')}:\n";
        $digestMessage .= "• MoU Aktif Berjalan: {$totalActive} dokumen\n";
        $digestMessage .= "• Segera Berakhir (≤ 90 Hari): {$expiringCount} dokumen\n";
        $digestMessage .= "• Dalam Proses Usulan: {$inProcessCount} dokumen\n";
        $digestMessage .= "• Total Kedaluwarsa: {$expiredCount} dokumen\n\n";

        if ($upcomingExpiring->count() > 0) {
            $digestMessage .= "Daftar MoU yang Mendekati Masa Berakhir:\n";
            foreach ($upcomingExpiring as $u) {
                $days = $u->remainingDays();
                $digestMessage .= "- {$u->title} ({$u->partner?->name}) s/d {$u->end_date->translatedFormat('d M Y')} [Sisa {$days} hari]\n";
            }
            $digestMessage .= "\n";
        }

        if ($stalledList->count() > 0) {
            $digestMessage .= "⚠️ Perhatian: Terdapat {$stalledList->count()} usulan MoU yang tertahan > {$stalledDays} hari:\n";
            foreach ($stalledList->take(3) as $s) {
                $digestMessage .= "- {$s->title} (Tertahan {$s->daysInCurrentStage()} hari di {$s->stage_name})\n";
            }
            $digestMessage .= "\n";
        }

        $appUrl = rtrim((string) config('app.url', 'https://sitala.rsudsidawangi.id'), '/');
        $digestMessage .= "Silakan login ke {$appUrl} untuk tindakan selengkapnya.";

        // Kirimkan ke Pimpinan & Humas
        $recipients = User::active()->whereIn('role', ['pimpinan', 'direktur', 'humas'])->get();
        foreach ($recipients as $recipient) {
            $notificationService->send($recipient, $digestSubject, $digestMessage);
        }

        $this->info("Ringkasan mingguan berhasil dikirimkan ke {$recipients->count()} penerima.");

        return Command::SUCCESS;
    }
}
