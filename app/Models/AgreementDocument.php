<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class AgreementDocument extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'agreement_id',
        'category',
        'title',
        'file_path',
        'file_name',
        'file_size',
        'mime_type',
        'version',
        'uploaded_by_id',
        'is_external_upload',
        'uploader_note',
    ];

    protected $casts = [
        'file_size' => 'integer',
        'version' => 'integer',
        'is_external_upload' => 'boolean',
    ];

    public function agreement(): BelongsTo
    {
        return $this->belongsTo(Agreement::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by_id');
    }

    public function formattedFileSize(): string
    {
        $bytes = $this->file_size;
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2) . ' MB';
        }
        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 2) . ' KB';
        }
        return $bytes . ' B';
    }

    public static function categoryNames(): array
    {
        return [
            'persyaratan' => 'Dokumen Persyaratan',
            'draft_awal' => 'Draft Awal',
            'draft_akhir' => 'Draft Akhir',
            'signed_mou' => 'Dokumen TTD Resmi',
            'lainnya' => 'Dokumen Pendukung Lainnya',
        ];
    }

    public function getCategoryNameAttribute(): string
    {
        return self::categoryNames()[$this->category] ?? ucfirst($this->category);
    }

    public function isPdf(): bool
    {
        return str_contains(strtolower($this->mime_type ?? ''), 'pdf') 
            || str_ends_with(strtolower($this->file_name), '.pdf')
            || str_ends_with(strtolower($this->file_path), '.pdf');
    }

    public function isWord(): bool
    {
        return str_contains(strtolower($this->mime_type ?? ''), 'word')
            || str_contains(strtolower($this->mime_type ?? ''), 'officedocument')
            || str_ends_with(strtolower($this->file_name), '.docx')
            || str_ends_with(strtolower($this->file_name), '.doc');
    }

    public function existsOnDisk(): bool
    {
        return \Illuminate\Support\Facades\Storage::disk('local')->exists($this->file_path);
    }

    public function fullPath(): string
    {
        return \Illuminate\Support\Facades\Storage::disk('local')->path($this->file_path);
    }
}
