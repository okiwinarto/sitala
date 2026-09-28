<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingController extends Controller
{
    /**
     * Halaman Pengaturan Sistem RSUD Sidawangi bagi Admin TI.
     */
    public function index(): View
    {
        abort_if(auth()->user()->role !== 'admin', 403, 'Akses dibatasi khusus Administrator TI.');

        $settings = [
            'institution_name' => Setting::get('institution_name', 'RSUD Sidawangi Provinsi Jawa Barat'),
            'hospital_code' => Setting::get('hospital_code', '3209014'),
            'official_notification_email' => Setting::get('official_notification_email', 'kemitraan@rsudsidawangi.id'),
            'default_notice_period_days' => Setting::get('default_notice_period_days', 30),
            'stalled_warning_threshold_days' => Setting::get('stalled_warning_threshold_days', 14),
            'stalled_escalation_threshold_days' => Setting::get('stalled_escalation_threshold_days', 21),
            'reminder_thresholds' => Setting::get('reminder_thresholds', '180, 90, 60, 30, 14, 7, 0'),
            'telegram_bot_token' => Setting::get('telegram_bot_token', ''),
            'whatsapp_gateway_url' => Setting::get('whatsapp_gateway_url', ''),
            'whatsapp_api_token' => Setting::get('whatsapp_api_token', ''),
        ];

        return view('settings.index', compact('settings'));
    }

    /**
     * Perbarui konfigurasi sistem.
     */
    public function update(Request $request): RedirectResponse
    {
        abort_if(auth()->user()->role !== 'admin', 403, 'Akses dibatasi khusus Administrator TI.');

        $validated = $request->validate([
            'institution_name' => 'required|string|max:255',
            'hospital_code' => 'nullable|string|max:50',
            'official_notification_email' => 'required|email|max:255',
            'default_notice_period_days' => 'required|integer|min:1|max:365',
            'stalled_warning_threshold_days' => 'required|integer|min:1|max:100',
            'stalled_escalation_threshold_days' => 'required|integer|min:1|max:100',
            'reminder_thresholds' => 'required|string|max:255',
            'telegram_bot_token' => 'nullable|string|max:255',
            'whatsapp_gateway_url' => 'nullable|string|max:255',
            'whatsapp_api_token' => 'nullable|string|max:255',
        ]);

        foreach ($validated as $key => $val) {
            $type = is_int($val) ? 'integer' : 'string';
            Setting::set($key, $val, $type, 'system', "Pengaturan {$key}");
        }

        ActivityLog::log('settings.updated', null, ['keys' => array_keys($validated)]);

        return back()->with('success', 'Konfigurasi sistem RSUD Sidawangi berhasil diperbarui.');
    }
}
