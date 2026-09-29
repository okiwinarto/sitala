<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AgreementEvaluation extends Model
{
    use HasFactory;

    protected $fillable = [
        'agreement_id',
        'evaluator_id',
        'evaluation_date',
        'period',
        'score_rights_obligations',
        'score_timeliness',
        'score_communication',
        'score_compliance',
        'score_service_impact',
        'average_score',
        'recommendation',
        'notes',
        'action_plan',
    ];

    protected $casts = [
        'evaluation_date' => 'date',
        'score_rights_obligations' => 'integer',
        'score_timeliness' => 'integer',
        'score_communication' => 'integer',
        'score_compliance' => 'integer',
        'score_service_impact' => 'integer',
        'average_score' => 'decimal:2',
    ];

    public function agreement(): BelongsTo
    {
        return $this->belongsTo(Agreement::class);
    }

    public function evaluator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'evaluator_id');
    }

    public function getRecommendationLabelAttribute(): string
    {
        return match ($this->recommendation) {
            'perpanjang_tanpa_catatan' => 'Sangat Direkomendasikan Perpanjang',
            'perpanjang_dengan_addendum' => 'Direkomendasikan dengan Addendum / Perbaikan',
            'tinjau_ulang' => 'Perlu Tinjauan Ulang Direksi',
            'tidak_diperpanjang' => 'Tidak Direkomendasikan Perpanjang',
            default => ucfirst(str_replace('_', ' ', $this->recommendation)),
        };
    }

    public function getRecommendationBadgeClassAttribute(): string
    {
        return match ($this->recommendation) {
            'perpanjang_tanpa_catatan' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
            'perpanjang_dengan_addendum' => 'bg-amber-100 text-amber-800 border-amber-200',
            'tinjau_ulang' => 'bg-blue-100 text-blue-800 border-blue-200',
            'tidak_diperpanjang' => 'bg-rose-100 text-rose-800 border-rose-200',
            default => 'bg-slate-100 text-slate-800 border-slate-200',
        };
    }

    public static function calculateAverage(array $scores): float
    {
        $sum = array_sum($scores);
        $count = count($scores);
        return $count > 0 ? round($sum / $count, 2) : 0.0;
    }
}
