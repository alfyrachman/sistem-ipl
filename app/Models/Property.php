<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Property extends Model
{
    protected $fillable = [
        'user_id',
        'type',
        'block',
        'number',
        'ownership_status',
        'occupancy_status',
        'empty_rate',
        'status',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'empty_rate' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function sanctions(): HasMany
    {
        return $this->hasMany(Sanction::class);
    }

    public function hasBillingHistory(): bool
    {
        return $this->invoices()->exists();
    }

    public function scopeOccupied($query)
    {
        return $query->where('occupancy_status', 'occupied');
    }

    public function scopeEmpty($query)
    {
        return $query->where('occupancy_status', 'empty');
    }

    public function isOccupied(): bool
    {
        return $this->occupancy_status === 'occupied';
    }

    public function isEmpty(): bool
    {
        return $this->occupancy_status === 'empty';
    }
}
