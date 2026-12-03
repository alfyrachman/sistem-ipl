<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FeeComponent extends Model
{
    protected $fillable = [
        'name',
        'code',
        'description',
        'status',
    ];

    public function feeRates(): HasMany
    {
        return $this->hasMany(FeeRate::class);
    }

    public function invoiceItems(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }
}
