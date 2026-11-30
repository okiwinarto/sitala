<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\View\View;

class SettingController extends Controller
{
    /**
     * Halaman Pengaturan Sistem RSD Sidawangi bagi Admin TI.
     */
    public function index(): View
    {
        abort_if(auth()->user()->role !== 'admin', 403, 'Akses dibatasi khusus Administrator TI.');

        $settings = [
            'institution_name' => Setting::get('institution_name', 'RSD Sidawangi Provinsi Jawa Barat'),
            'hospital_code' => Setting::get('hospital_code', '3209014'),
            'official_notification_email' => Setting::get('official_notification_email', 'kemitraan@rsudsidawangi.id'),
            'default_notice_period_days' => Setting::get('default_notice_period_days', 30),
            'stalled_warning_threshold_days' => Setting::get('stalled_warning_threshold_days', 14),
            'stalled_escalation_threshold_days' => Setting::get('stalled_escalation_threshold_days', 21),
            'reminder_thresholds' => Setting::get('reminder_thresholds', '180, 90, 60, 30, 14, 7, 0'),
            'telegram_bot_token' => '',
            'has_telegram_bot_token' => ! empty(Setting::get('telegram_bot_token')),
            'whatsapp_gateway_url' => Setting::get('whatsapp_gateway_url', ''),
            'whatsapp_api_token' => '',
            'has_whatsapp_api_token' => ! empty(Setting::get('whatsapp_api_token')),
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
            'whatsapp_gateway_url' => [
                'nullable',
                'url:https',
                'max:255',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (! self::isSafeExternalHttpsUrl((string) $value)) {
                        $fail('URL Gateway WhatsApp harus menggunakan HTTPS publik yang valid dan bukan alamat jaringan internal.');
                    }
                },
            ],
            'whatsapp_api_token' => 'nullable|string|max:255',
        ]);

        $secretKeys = ['telegram_bot_token', 'whatsapp_api_token'];
        $updatedKeys = [];

        foreach ($validated as $key => $val) {
            if (in_array($key, $secretKeys, true)) {
                if ($val === null || trim((string) $val) === '') {
                    continue;
                }
                Setting::set($key, Crypt::encryptString(trim((string) $val)), 'string', 'system', "Pengaturan {$key}");
                $updatedKeys[] = $key;
                continue;
            }

            $type = is_int($val) ? 'integer' : 'string';
            Setting::set($key, $val, $type, 'system', "Pengaturan {$key}");
            $updatedKeys[] = $key;
        }

        ActivityLog::log('settings.updated', null, ['keys' => $updatedKeys]);

        return back()->with('success', 'Konfigurasi sistem RSD Sidawangi berhasil diperbarui.');
    }

    /**
     * Validasi URL eksternal untuk mencegah SSRF ke jaringan lokal/internal.
     */
    public static function isSafeExternalHttpsUrl(string $url): bool
    {
        $parts = parse_url($url);
        if (! is_array($parts) || strtolower($parts['scheme'] ?? '') !== 'https') {
            return false;
        }

        $host = strtolower($parts['host'] ?? '');
        if ($host === '' || $host === 'localhost' || str_ends_with($host, '.local') || str_ends_with($host, '.internal')) {
            return false;
        }

        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return (bool) filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
        }

        $ips = @gethostbynamel($host);
        if (is_array($ips) && ! empty($ips)) {
            foreach ($ips as $ip) {
                if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                    return false;
                }
            }
        }

        return true;
    }
}
