<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Company extends Model
{
    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'slug',
        'name',
        'description',
        'logo',
        'status',
        'sort_order',
        'created_at',
        'updated_at',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    public function menu(): HasOne
    {
        return $this->hasOne(Menu::class, 'company_id', 'id');
    }

    public function articles(): HasMany
    {
        return $this->hasMany(Article::class, 'company_id', 'id');
    }

    public function mediaFiles(): HasMany
    {
        return $this->hasMany(MediaFile::class, 'company_id', 'id');
    }

    public function toApiArray(): array
    {
        $data = [
            'id' => $this->id,
            'slug' => $this->slug,
            'name' => $this->name,
            'description' => $this->description ?? '',
            'status' => $this->status,
            'order' => (int) $this->sort_order,
            'createdAt' => $this->created_at?->toISOString() ?? now()->toISOString(),
            'updatedAt' => $this->updated_at?->toISOString() ?? now()->toISOString(),
        ];

        if ($this->logo) {
            $data['logo'] = $this->logo;
        }

        return $data;
    }
}
