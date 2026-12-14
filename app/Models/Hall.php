<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Hall extends Model
{
    protected $fillable = [
        'name',
        'description',
        'layout',
        'has_bar',
    ];

    public function billiardTables(): HasMany
    {
        return $this->hasMany(BilliardTable::class);
    }

    public function tariffs(): HasMany
    {
        return $this->hasMany(Tariff::class);
    }
    protected function casts(): array
    {
        return [
            'has_bar' => 'boolean',
            'layout' => 'array',
        ];
    }
}
