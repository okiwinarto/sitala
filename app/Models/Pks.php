<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class Pks extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'pks';

    protected $fillable = [
        'agreement_id',
        'pks_number',
        'title',
        'scope_of_work',
        'department_id',
        'pic_name',
        'pic_phone',
        'start_date',
        'end_date',
        'contract_value',
        'status',
        'file_path',
        'file_name',
        'notes',
        'created_by_id',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'contract_value' => 'decimal:2',
    ];

    public function agreement(): BelongsTo
    {
        return $this->belongsTo(Agreement::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_id');
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'draft' => 'Draft',
            'aktif' => 'Aktif Berjalan',
            'selesai' => 'Selesai',
            'batal' => 'Dibatalkan',
            default => ucfirst($this->status),
        };
    }

    public function getStatusBadgeClassAttribute(): string
    {
        return match ($this->status) {
            'aktif' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
            'draft' => 'bg-slate-100 text-slate-800 border-slate-200',
            'selesai' => 'bg-blue-100 text-blue-800 border-blue-200',
            'batal' => 'bg-rose-100 text-rose-800 border-rose-200',
            default => 'bg-slate-100 text-slate-800 border-slate-200',
        };
    }

    public function formattedContractValue(): string
    {
        if ($this->contract_value === null) {
            return '-';
        }
        return 'Rp ' . number_format($this->contract_value, 0, ',', '.');
    }

    public function hasFile(): bool
    {
        return !empty($this->file_path) && Storage::disk('local')->exists($this->file_path);
    }
}
