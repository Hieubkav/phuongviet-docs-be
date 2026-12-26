<?php

namespace App\Models;

use App\Support\TiptapContentSanitizer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Article extends Model
{
    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'company_id',
        'menu_id',
        'title',
        'slug',
        'description',
        'status',
        'sort_order',
        'content',
        'images',
        'attachments',
        'created_at',
        'updated_at',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'content' => 'array',
            'images' => 'array',
            'attachments' => 'array',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'company_id', 'id');
    }

    public function mediaFiles(): HasMany
    {
        return $this->hasMany(MediaFile::class, 'article_id', 'id');
    }

    public function toApiArray(): array
    {
        return [
            'id' => $this->id,
            'companyId' => $this->company_id,
            'menuId' => $this->menu_id ?? '',
            'title' => $this->title,
            'slug' => $this->slug,
            'description' => $this->description ?? '',
            'status' => $this->status,
            'order' => (int) $this->sort_order,
            'content' => TiptapContentSanitizer::sanitize($this->content),
            'images' => $this->images ?? [],
            'attachments' => $this->attachments ?? [],
            'createdAt' => $this->created_at?->toISOString() ?? now()->toISOString(),
            'updatedAt' => $this->updated_at?->toISOString() ?? now()->toISOString(),
        ];
    }
}
