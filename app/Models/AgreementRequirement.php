<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AgreementRequirement extends Model
{
    use HasFactory;

    protected $fillable = [
        'agreement_id',
        'title',
        'is_mandatory',
        'is_fulfilled',
        'fulfilled_at',
        'fulfilled_by_id',
        'notes',
    ];

    protected $casts = [
        'is_mandatory' => 'boolean',
        'is_fulfilled' => 'boolean',
        'fulfilled_at' => 'datetime',
    ];

    public function agreement(): BelongsTo
    {
        return $this->belongsTo(Agreement::class);
    }

    public function fulfilledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'fulfilled_by_id');
    }
}
