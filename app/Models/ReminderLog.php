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
        'sent_at' => 'datetime',
    ];

    /**
     * Normalize cycle_date to a consistent Y-m-d string for SQLite/MySQL uniqueness checks.
     */
    public function setCycleDateAttribute($value): void
    {
        if ($value instanceof \DateTimeInterface) {
            $this->attributes['cycle_date'] = $value->format('Y-m-d');
        } elseif (is_string($value) && $value !== '') {
            $this->attributes['cycle_date'] = substr($value, 0, 10);
        } else {
            $this->attributes['cycle_date'] = $value;
        }
    }

    public function agreement(): BelongsTo
    {
        return $this->belongsTo(Agreement::class);
    }
}
