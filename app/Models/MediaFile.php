<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MediaFile extends Model
{
    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'company_id',
        'article_id',
        'type',
        'name',
        'stored_name',
        'path',
        'path_hash',
        'disk_path',
        'mime',
        'size',
        'created_at',
        'updated_at',
    ];

    protected function casts(): array
    {
        return [
            'size' => 'integer',
        ];
    }

    public static function hashPath(string $path): string
    {
        return hash('sha256', $path);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'company_id', 'id');
    }

    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class, 'article_id', 'id');
    }

    public function toApiArray(): array
    {
        return [
            'id' => $this->id,
            'companyId' => $this->company_id,
            'articleId' => $this->article_id ?? '',
            'type' => $this->type,
            'name' => $this->name,
            'storedName' => $this->stored_name,
            'path' => $this->path,
            'url' => url($this->path),
            'mime' => $this->mime,
            'size' => $this->size,
            'updatedAt' => $this->updated_at?->toISOString() ?? now()->toISOString(),
        ];
    }
}
