<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Announcement extends Model
{
    use HasFactory;

    public const ALLOWED_CATEGORIES = [
        'Akademik',
        'Kemahasiswaan',
        'Beasiswa',
        'Umum',
    ];

    public const ALLOWED_STATUSES = [
        'published',
        'draft',
    ];

    protected $fillable = [
        'title',
        'content',
        'category',
        'status',
        'is_priority',
        'document_number',
        'publisher',
        'file_pdf',
        'file_hash',
        'reference_url',
    ];

    protected function casts(): array
    {
        return [
            'is_priority' => 'boolean',
        ];
    }
}
