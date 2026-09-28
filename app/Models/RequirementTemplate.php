<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RequirementTemplate extends Model
{
    use HasFactory;

    protected $fillable = [
        'partner_category',
        'document_name',
        'is_mandatory',
        'description',
        'order_index',
    ];

    protected $casts = [
        'is_mandatory' => 'boolean',
        'order_index' => 'integer',
    ];

    public function scopeForCategory($query, string $category)
    {
        return $query->where('partner_category', $category)->orderBy('order_index');
    }
}
