<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReminderLog extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'agreement_id',
        'reminder_type',
        'threshold_days',
        'cycle_date',
        'sent_at',
    ];

    protected $casts = [
        'threshold_days' => 'integer',
        'cycle_date' => 'date',
        'sent_at' => 'datetime',
    ];

    public function agreement(): BelongsTo
    {
        return $this->belongsTo(Agreement::class);
    }
}
