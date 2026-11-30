<?php

namespace App\Http\Controllers;

use App\Models\Agreement;
use App\Models\Department;
use App\Models\Partner;
use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Dashboard Eksekutif & Ringkasan Kemitraan RSD Sidawangi.
     */
    public function index(Request $request): View
    {
        $user = auth()->user();
        $isUnitScoped = in_array($user->role, ['unit', 'pic'], true);
        $today = Carbon::today();
        $in90Days = Carbon::today()->addDays(90);

        $applyUnitScope = function ($q) use ($isUnitScoped, $user): void {
            if ($isUnitScoped) {
                if ($user->department_id !== null) {
                    $q->where('department_id', $user->department_id);
                } else {
                    $q->whereRaw('1 = 0');
                }
            }
        };

        // 1. KPI Metrik Utama
        $inProcessQuery = Agreement::where('status', 'proses')->whereIn('stage', ['1', '2', '3', '4', '5']);
        $applyUnitScope($inProcessQuery);
        $totalInProcess = $inProcessQuery->count();

        $activeQuery = Agreement::where('status', 'aktif');
        $applyUnitScope($activeQuery);
        $totalActive = $activeQuery->count();

        $expiringQuery = Agreement::where('status', 'aktif')
            ->whereNotNull('end_date')
            ->whereBetween('end_date', [$today, $in90Days]);
        $applyUnitScope($expiringQuery);
        $totalExpiringSoon = $expiringQuery->count();

        $expiredQuery = Agreement::where('status', 'kedaluwarsa');
        $applyUnitScope($expiredQuery);
        $totalExpired = $expiredQuery->count();

        // 2. Sebaran 6 Tahap Siklus MoU (Funnel Alur Kerja)
        $stageCountsQuery = Agreement::where('status', 'proses')
            ->whereIn('stage', ['1', '2', '3', '4', '5']);
        $applyUnitScope($stageCountsQuery);
        $stageCounts = $stageCountsQuery
            ->select('stage', DB::raw('count(*) as count'))
            ->groupBy('stage')
            ->pluck('count', 'stage')
            ->toArray();

        $stageNames = Agreement::stageNames();
        $stageBreakdown = [
            '1' => ['name' => 'Tahap 1: ' . ($stageNames['1'] ?? 'Penjajakan Awal'), 'count' => $stageCounts['1'] ?? 0],
            '2' => ['name' => 'Tahap 2: ' . ($stageNames['2'] ?? 'Pengumpulan Persyaratan'), 'count' => $stageCounts['2'] ?? 0],
            '3' => ['name' => 'Tahap 3: ' . ($stageNames['3'] ?? 'Drafting Awal'), 'count' => $stageCounts['3'] ?? 0],
            '4' => ['name' => 'Tahap 4: ' . ($stageNames['4'] ?? 'Drafting Akhir'), 'count' => $stageCounts['4'] ?? 0],
            '5' => ['name' => 'Tahap 5: ' . ($stageNames['5'] ?? 'Pengajuan Tanda Tangan'), 'count' => $stageCounts['5'] ?? 0],
            '6' => ['name' => 'Tahap 6: ' . ($stageNames['6'] ?? 'Selesai / Aktif'), 'count' => $totalActive],
        ];

        // 3. Widget "Menunggu Tindakan Anda" (Tergantung Peran Login sesuai PRD 6.1)
        $actionQuery = Agreement::with(['partner', 'department', 'renewals'])
            ->where('status', 'proses')
            ->whereIn('stage', ['1', '2', '3', '4', '5']);
        $applyUnitScope($actionQuery);

        $escalationDays = (int) Setting::get('stalled_escalation_threshold_days', 21);

        if ($user->role === 'legal') {
            // Tim Legal fokus ke Tahap 3 (Drafting Awal) & Tahap 4 (Drafting Akhir)
            $actionQuery->whereIn('stage', ['3', '4']);
        } elseif ($user->role === 'humas') {
            // Humas fokus ke Tahap 1, Tahap 2, dan pendampingan Tahap 5
            $actionQuery->whereIn('stage', ['1', '2', '5']);
        } elseif (in_array($user->role, ['pimpinan', 'direktur'], true)) {
            // Direktur/Pimpinan fokus ke Tahap 5 (TTD) atau berkas macet eskalasi
            $actionQuery->where(function ($q) use ($escalationDays) {
                $q->where('stage', '5')
                    ->orWhere('stage_entered_at', '<=', now()->subDays($escalationDays));
            });
        }
        // Admin dan unit (sudah di-scope per departemen) melihat semua berkas dalam kewenangannya

        $pendingActions = $actionQuery->orderBy('stage_entered_at', 'asc')
            ->take(5)
            ->get();

        // 4. Proyeksi MoU Berakhir 12 Bulan ke Depan (1 query agregasi di PHP)
        $currentMonth = Carbon::today()->startOfMonth();
        $projectionEnd = $currentMonth->copy()->addMonths(11)->endOfMonth();

        $projectionQuery = Agreement::where('status', 'aktif')
            ->whereNotNull('end_date')
            ->whereBetween('end_date', [$currentMonth, $projectionEnd]);
        $applyUnitScope($projectionQuery);

        $expiringDatesByMonth = $projectionQuery
            ->get(['end_date'])
            ->groupBy(fn ($item) => $item->end_date->format('Y-m'))
            ->map->count();

        $monthlyProjection = [];
        for ($i = 0; $i < 12; $i++) {
            $monthStart = $currentMonth->copy()->addMonths($i);
            $monthKey = $monthStart->format('Y-m');

            $monthlyProjection[] = [
                'label' => $monthStart->translatedFormat('M Y'),
                'count' => (int) ($expiringDatesByMonth[$monthKey] ?? 0),
                'month_key' => $monthKey,
            ];
        }

        // 5. Daftar 5 MoU Kritis Segera Berakhir
        $criticalQuery = Agreement::with(['partner', 'department', 'renewals'])
            ->where('status', 'aktif')
            ->whereNotNull('end_date')
            ->where('end_date', '>=', $today);
        $applyUnitScope($criticalQuery);

        $criticalExpiringAgreements = $criticalQuery
            ->orderBy('end_date', 'asc')
            ->take(5)
            ->get();

        // 6. Statistik Tambahan (Mitra, Unit, MoU Tertahan)
        $totalPartners = Partner::count();
        $totalDepartments = Department::count();

        $stalledThreshold = (int) Setting::get('stalled_warning_threshold_days', Setting::get('stalled_threshold_days', 14));
        $stalledQuery = Agreement::where('status', 'proses')
            ->whereIn('stage', ['1', '2', '3', '4', '5'])
            ->where('stage_entered_at', '<=', now()->subDays($stalledThreshold));
        $applyUnitScope($stalledQuery);
        $stalledCount = $stalledQuery->count();

        return view('dashboard', compact(
            'totalInProcess',
            'totalActive',
            'totalExpiringSoon',
            'totalExpired',
            'stageBreakdown',
            'pendingActions',
            'monthlyProjection',
            'criticalExpiringAgreements',
            'totalPartners',
            'totalDepartments',
            'stalledCount'
        ));
    }
}
