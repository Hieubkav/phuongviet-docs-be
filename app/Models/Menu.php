<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Menu extends Model
{
    protected $primaryKey = 'company_id';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'company_id',
        'items',
    ];

    protected function casts(): array
    {
        return [
            'items' => 'array',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'company_id', 'id');
    }

    public function toApiArray(): array
    {
        return [
            'companyId' => $this->company_id,
            'items' => $this->items ?? [],
        ];
    }

    public static function defaultItems(string $companyId): array
    {
        return [
            [
                'id' => "{$companyId}-toc",
                'type' => 'toc',
                'title' => 'Mục lục',
                'slug' => 'muc-luc',
                'order' => 0,
            ],
        ];
    }
}
