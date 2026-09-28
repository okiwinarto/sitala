<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Partner extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'category',
        'address',
        'city',
        'pic_name',
        'pic_phone',
        'pic_email',
        'notes',
        'status',
    ];

    protected $casts = [
        'status' => 'string',
    ];

    public function agreements(): HasMany
    {
        return $this->hasMany(Agreement::class);
    }

    public function activeAgreements(): HasMany
    {
        return $this->hasMany(Agreement::class)->where('status', 'aktif');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'aktif');
    }

    public function scopeCategory($query, string $category)
    {
        return $query->where('category', $category);
    }
}
