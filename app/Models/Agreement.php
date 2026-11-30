<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Agreement extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'reference_no',
        'official_no',
        'partner_official_no',
        'title',
        'partner_id',
        'department_id',
        'category',
        'scope',
        'stage',
        'status',
        'pic_user_id',
        'target_completion_date',
        'planned_duration_months',
        'signed_date',
        'start_date',
        'end_date',
        'is_auto_renewal',
        'notice_period_days',
        'accreditation_tag',
        'stage_entered_at',
        'cancellation_reason',
        'renewal_of_id',
        'created_by_id',
        'guest_upload_token',
        'guest_upload_token_created_at',
        'guest_upload_token_expires_at',
        'starkes_contract_type',
        'starkes_compliance_notes',
    ];

    protected $casts = [
        'target_completion_date' => 'date',
        'signed_date' => 'date',
        'start_date' => 'date',
        'end_date' => 'date',
        'is_auto_renewal' => 'boolean',
        'notice_period_days' => 'integer',
        'planned_duration_months' => 'integer',
        'stage_entered_at' => 'datetime',
        'guest_upload_token_created_at' => 'datetime',
        'guest_upload_token_expires_at' => 'datetime',
    ];

    // Relations
    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class)->withTrashed();
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class)->withTrashed();
    }

    public function pic(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pic_user_id')->withTrashed();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_id')->withTrashed();
    }

    public function renewalOf(): BelongsTo
    {
        return $this->belongsTo(Agreement::class, 'renewal_of_id');
    }

    public function renewals(): HasMany
    {
        return $this->hasMany(Agreement::class, 'renewal_of_id');
    }

    /**
     * Mendapatkan berkas perpanjangan aktif yang sedang berproses.
     */
    public function activeRenewal(): ?Agreement
    {
        if (! $this->exists) {
            return null;
        }

        if ($this->relationLoaded('renewals')) {
            return $this->renewals->where('status', 'proses')->first();
        }

        return $this->renewals()->where('status', 'proses')->first();
    }

    /**
     * Cek apakah MoU memiliki usulan perpanjangan yang sedang berproses.
     */
    public function hasActiveRenewal(): bool
    {
        return $this->activeRenewal() !== null;
    }

    public function requirements(): HasMany
    {
        return $this->hasMany(AgreementRequirement::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(AgreementDocument::class);
    }

    public function signedDocument()
    {
        return $this->hasOne(AgreementDocument::class)->ofMany(
            ['version' => 'max', 'id' => 'max'],
            fn ($query) => $query->where('category', 'signed_mou')
        );
    }

    public function signedDocuments(): HasMany
    {
        return $this->hasMany(AgreementDocument::class)
            ->where('category', 'signed_mou')
            ->orderBy('version', 'desc');
    }

    public function hasSignedDocument(): bool
    {
        if ($this->relationLoaded('documents')) {
            return $this->documents->where('category', 'signed_mou')->isNotEmpty();
        }
        if ($this->relationLoaded('signedDocument')) {
            return $this->signedDocument !== null;
        }

        return $this->signedDocument()->exists();
    }

    public function getLatestSignedDocumentAttribute(): ?AgreementDocument
    {
        if ($this->relationLoaded('documents')) {
            return $this->documents->where('category', 'signed_mou')->sortByDesc('version')->first();
        }

        return $this->signedDocument;
    }

    public function pks(): HasMany
    {
        return $this->hasMany(Pks::class)->orderBy('created_at', 'desc');
    }

    public function evaluations(): HasMany
    {
        return $this->hasMany(AgreementEvaluation::class)->orderBy('evaluation_date', 'desc');
    }

    public function latestEvaluation()
    {
        return $this->hasOne(AgreementEvaluation::class)->latestOfMany('evaluation_date');
    }

    public function stageLogs(): HasMany
    {
        return $this->hasMany(AgreementStageLog::class)->orderBy('created_at', 'desc');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(AgreementComment::class)->orderBy('created_at', 'asc');
    }

    public function reminders(): HasMany
    {
        return $this->hasMany(ReminderLog::class);
    }

    /**
     * Generate or regenerate guest upload magic link token.
     */
    public function generateGuestUploadToken(int $validDays = 14): string
    {
        $token = bin2hex(random_bytes(24));
        $this->update([
            'guest_upload_token' => $token,
            'guest_upload_token_created_at' => now(),
            'guest_upload_token_expires_at' => now()->addDays($validDays),
        ]);

        return $token;
    }

    /**
     * Check if guest upload token exists and is not expired.
     */
    public function isGuestUploadTokenValid(): bool
    {
        if (empty($this->guest_upload_token)) {
            return false;
        }

        if ($this->guest_upload_token_expires_at && $this->guest_upload_token_expires_at->isPast()) {
            return false;
        }

        return true;
    }

    /**
     * Get or create guest upload token.
     */
    public function getOrCreateGuestUploadToken(): string
    {
        if ($this->isGuestUploadTokenValid()) {
            return $this->guest_upload_token;
        }

        return $this->generateGuestUploadToken();
    }

    public function getStarkesTypeLabelAttribute(): string
    {
        return match ($this->starkes_contract_type) {
            'klinis' => 'Kontrak Klinis (Pelayanan Medis/Pasien)',
            'manajemen' => 'Kontrak Manajemen (Operasional/Umum)',
            default => 'Lainnya / Non-Klasifikasi',
        };
    }

    // Helper methods
    public static function stageNames(): array
    {
        return [
            '1' => 'Penjajakan Awal',
            '2' => 'Pengumpulan Persyaratan',
            '3' => 'Drafting Awal',
            '4' => 'Drafting Akhir',
            '5' => 'Pengajuan Tanda Tangan',
            '6' => 'Selesai / Aktif',
        ];
    }

    public function getStageNameAttribute(): string
    {
        return self::stageNames()[$this->stage] ?? 'Tahap '.$this->stage;
    }

    public function daysInCurrentStage(): int
    {
        if (! $this->stage_entered_at) {
            return 0;
        }

        return (int) $this->stage_entered_at->copy()->startOfDay()->diffInDays(Carbon::today());
    }

    public function isStalled(int $thresholdDays = 14): bool
    {
        if ($this->status !== 'proses' || $this->stage === '6') {
            return false;
        }

        return $this->daysInCurrentStage() >= $thresholdDays;
    }

    public function remainingDays(): ?int
    {
        if (! $this->end_date) {
            return null;
        }

        return (int) Carbon::now()->startOfDay()->diffInDays($this->end_date->startOfDay(), false);
    }

    public function expiryStatus(): array
    {
        if ($this->status === 'batal') {
            return ['key' => 'batal', 'label' => 'Dibatalkan', 'class' => 'bg-slate-100 text-slate-700 border-slate-200'];
        }

        if ($this->status === 'proses') {
            if ($this->hasActiveRenewal() || $this->stage === '6') {
                return ['key' => 'proses', 'label' => 'Dalam Perpanjangan', 'class' => 'bg-amber-100 text-amber-800 border-amber-300 font-semibold'];
            }

            return ['key' => 'proses', 'label' => 'Sedang Diproses', 'class' => 'bg-amber-50 text-amber-700 border-amber-200'];
        }

        if ($this->status === 'kedaluwarsa') {
            $days = $this->remainingDays();
            $label = ($days !== null && $days < 0)
                ? 'Kedaluwarsa ('.abs($days).' hari lalu)'
                : 'Kedaluwarsa / Diarsipkan';

            return ['key' => 'kedaluwarsa', 'label' => $label, 'class' => 'bg-rose-100 text-rose-800 border-rose-200'];
        }

        $days = $this->remainingDays();

        if ($days === null) {
            return ['key' => 'unknown', 'label' => 'Masa Berlaku Belum Diatur', 'class' => 'bg-slate-100 text-slate-700 border-slate-200'];
        }

        if ($days < 0) {
            return ['key' => 'kedaluwarsa', 'label' => 'Kedaluwarsa ('.abs($days).' hari lalu)', 'class' => 'bg-rose-100 text-rose-800 border-rose-200'];
        }

        if ($days <= 7) {
            return ['key' => 'kritis', 'label' => 'Kritis ('.$days.' hari lagi)', 'class' => 'bg-rose-50 text-rose-700 border-rose-300 font-bold animate-pulse'];
        }

        if ($days <= 30) {
            return ['key' => 'segera', 'label' => 'Segera Berakhir ('.$days.' hari lagi)', 'class' => 'bg-amber-100 text-amber-800 border-amber-300 font-semibold'];
        }

        if ($days <= 90) {
            return ['key' => 'pantau', 'label' => 'Perhatian ('.$days.' hari lagi)', 'class' => 'bg-sky-50 text-sky-700 border-sky-200'];
        }

        return ['key' => 'aman', 'label' => 'Aktif ('.$days.' hari lagi)', 'class' => 'bg-emerald-50 text-emerald-700 border-emerald-200'];
    }

    public function validityProgressPercent(): float
    {
        if (! $this->start_date || ! $this->end_date) {
            return 0.0;
        }

        $start = $this->start_date->copy()->startOfDay();
        $end = $this->end_date->copy()->startOfDay();
        $today = Carbon::today();

        if ($today->lt($start)) {
            return 0.0;
        }

        if ($today->gte($end)) {
            return 100.0;
        }

        $totalDays = max(1, $start->diffInDays($end));
        $elapsedDays = $start->diffInDays($today);

        return round(min(100.0, ($elapsedDays / $totalDays) * 100), 1);
    }

    public function noticePeriodDate(): ?Carbon
    {
        if (! $this->is_auto_renewal || ! $this->end_date || ! $this->notice_period_days) {
            return null;
        }

        return $this->end_date->copy()->subDays((int) $this->notice_period_days);
    }

    // Scopes
    public function scopeInProcess($query)
    {
        return $query->where('status', 'proses');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'aktif');
    }

    public function scopeExpired($query)
    {
        return $query->where('status', 'kedaluwarsa');
    }

    public function scopeCancelled($query)
    {
        return $query->where('status', 'batal');
    }

    public function scopeExpiringSoon($query, int $days = 90)
    {
        $today = Carbon::today();
        $targetDate = Carbon::today()->addDays($days);

        return $query->where('status', 'aktif')
            ->whereNotNull('end_date')
            ->whereBetween('end_date', [$today, $targetDate]);
    }

    public function fullOfficialNumbers(): string
    {
        if ($this->official_no && $this->partner_official_no) {
            return "RSD: {$this->official_no} | Mitra: {$this->partner_official_no}";
        }

        return $this->official_no ?: ($this->partner_official_no ?: '-');
    }
}
