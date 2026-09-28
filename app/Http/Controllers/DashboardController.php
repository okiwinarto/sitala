<?php

namespace App\Http\Controllers;

use App\Models\Agreement;
use App\Models\Department;
use App\Models\Partner;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Dashboard Eksekutif & Ringkasan Kemitraan RSUD Sidawangi.
     */
    public function index(Request $request): View
    {
        $user = auth()->user();
        $today = Carbon::today();
        $in90Days = Carbon::today()->addDays(90);

        // 1. KPI Metrik Utama
        $totalInProcess = Agreement::where('status', 'proses')->count();
        $totalActive = Agreement::where('status', 'aktif')->count();
        $totalExpiringSoon = Agreement::where('status', 'aktif')
            ->whereNotNull('end_date')
            ->whereBetween('end_date', [$today, $in90Days])
            ->count();
        $totalExpired = Agreement::where('status', 'kedaluwarsa')->count();

        // 2. Sebaran 6 Tahap Siklus MoU (Funnel Alur Kerja)
        $stageCounts = Agreement::where('status', 'proses')
            ->select('stage', DB::raw('count(*) as count'))
            ->groupBy('stage')
            ->pluck('count', 'stage')
            ->toArray();

        $stageBreakdown = [
            '1' => ['name' => 'Tahap 1: Pengusulan & Penjajakan', 'count' => $stageCounts['1'] ?? 0],
            '2' => ['name' => 'Tahap 2: Telaah Hukum & Kelayakan', 'count' => $stageCounts['2'] ?? 0],
            '3' => ['name' => 'Tahap 3: Pembahasan Draf Bersama', 'count' => $stageCounts['3'] ?? 0],
            '4' => ['name' => 'Tahap 4: Finalisasi Draf Naskah', 'count' => $stageCounts['4'] ?? 0],
            '5' => ['name' => 'Tahap 5: Penandatanganan Resmi', 'count' => $stageCounts['5'] ?? 0],
            '6' => ['name' => 'Tahap 6: Pengarsipan & Efektif Aktif', 'count' => $totalActive],
        ];

        // 3. Widget "Menunggu Tindakan Anda" (Tergantung Peran Login)
        $actionQuery = Agreement::with(['partner', 'department'])
            ->where('status', 'proses');

        if ($user->role === 'legal') {
            // Tim Legal fokus ke Tahap 2 (Telaah Hukum)
            $actionQuery->where('stage', '2');
        } elseif ($user->role === 'humas') {
            // Humas & Kemitraan fokus ke Tahap 1, 3, 4
            $actionQuery->whereIn('stage', ['1', '3', '4']);
        } elseif (in_array($user->role, ['pimpinan', 'direktur'])) {
            // Direktur/Pimpinan fokus ke Tahap 5 (TTD) atau berkas macet
            $actionQuery->where(function ($q) {
                $q->where('stage', '5')
                  ->orWhere('stage_entered_at', '<=', now()->subDays(21));
            });
        } elseif (in_array($user->role, ['unit', 'pic'])) {
            // Unit kerja fokus pada berkas milik departemennya
            if ($user->department_id) {
                $actionQuery->where('department_id', $user->department_id);
            }
        }
        // Admin dapat melihat semua berkas yang membutuhkan atensi

        $pendingActions = $actionQuery->orderBy('stage_entered_at', 'asc')
            ->take(5)
            ->get();

        // 4. Proyeksi MoU Berakhir 12 Bulan ke Depan
        $monthlyProjection = [];
        $currentMonth = Carbon::today()->startOfMonth();

        for ($i = 0; $i < 12; $i++) {
            $monthStart = $currentMonth->copy()->addMonths($i);
            $monthEnd = $monthStart->copy()->endOfMonth();
            $monthLabel = $monthStart->translatedFormat('M Y');

            $countExpiring = Agreement::where('status', 'aktif')
                ->whereNotNull('end_date')
                ->whereBetween('end_date', [$monthStart, $monthEnd])
                ->count();

            $monthlyProjection[] = [
                'label' => $monthLabel,
                'count' => $countExpiring,
                'month_key' => $monthStart->format('Y-m'),
            ];
        }

        // 5. Daftar 5 MoU Kritis Segera Berakhir
        $criticalExpiringAgreements = Agreement::with(['partner', 'department'])
            ->where('status', 'aktif')
            ->whereNotNull('end_date')
            ->where('end_date', '>=', $today)
            ->orderBy('end_date', 'asc')
            ->take(5)
            ->get();

        // 6. Statistik Tambahan (Mitra, Unit, Rata-rata Durasi)
        $totalPartners = Partner::count();
        $totalDepartments = Department::count();
        $stalledCount = Agreement::where('status', 'proses')
            ->where('stage_entered_at', '<=', now()->subDays(14))
            ->count();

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
