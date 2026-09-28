<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    /**
     * Halaman Audit Trail Log Seluruh Aktivitas Sistem bagi Admin TI.
     */
    public function index(Request $request): View
    {
        abort_if(auth()->user()->role !== 'admin', 403, 'Akses dibatasi khusus Administrator TI.');

        $userId = $request->query('user_id');
        $action = $request->query('action');
        $startDate = $request->query('start_date');
        $endDate = $request->query('end_date');
        $search = $request->query('search');

        $query = ActivityLog::with('user')->latest();

        if (!empty($userId)) {
            $query->where('user_id', $userId);
        }

        if (!empty($action)) {
            $query->where('action', $action);
        }

        if (!empty($startDate)) {
            $query->whereDate('created_at', '>=', Carbon::parse($startDate));
        }

        if (!empty($endDate)) {
            $query->whereDate('created_at', '<=', Carbon::parse($endDate));
        }

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('ip_address', 'like', "%{$search}%")
                  ->orWhere('action', 'like', "%{$search}%")
                  ->orWhere('details', 'like', "%{$search}%");
            });
        }

        $logs = $query->paginate(25)->withQueryString();

        // Metrik Audit Trail
        $totalLogs = ActivityLog::count();
        $todayLogs = ActivityLog::whereDate('created_at', Carbon::today())->count();
        $uniqueUsersToday = ActivityLog::whereDate('created_at', Carbon::today())
            ->distinct('user_id')
            ->count('user_id');
        $sensitiveActionsCount = ActivityLog::whereIn('action', [
            'agreement.cancelled',
            'document.deleted',
            'partner.deleted',
            'user.status_toggled',
        ])->count();

        // Opsi Filter
        $users = User::orderBy('name')->get();
        $distinctActions = ActivityLog::select('action')
            ->distinct()
            ->orderBy('action')
            ->pluck('action');

        return view('logs.activity', compact(
            'logs',
            'userId',
            'action',
            'startDate',
            'endDate',
            'search',
            'totalLogs',
            'todayLogs',
            'uniqueUsersToday',
            'sensitiveActionsCount',
            'users',
            'distinctActions'
        ));
    }
}
