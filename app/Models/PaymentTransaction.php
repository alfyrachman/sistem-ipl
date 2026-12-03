<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class PaymentTransaction extends Model
{
    protected $fillable = [
        'invoice_id',
        'user_id',
        'order_id',
        'transaction_id',
        'payment_method',
        'gross_amount',
        'transaction_status',
        'transaction_time',
        'expiry_time',
        'paid_at',
        'raw_response',
    ];

    protected function casts(): array
    {
        return [
            'gross_amount' => 'decimal:2',
            'transaction_time' => 'datetime',
            'expiry_time' => 'datetime',
            'paid_at' => 'datetime',
            'raw_response' => 'array',
        ];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function invoices(): BelongsToMany
    {
        return $this->belongsToMany(Invoice::class, 'payment_transaction_invoice')
            ->withTimestamps();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * A bulk payment links one transaction to many invoices through the pivot
     * table and keeps invoice_id null. Individual transactions keep invoice_id.
     */
    public function isBulk(): bool
    {
        return $this->invoice_id === null;
    }

    /**
     * Restrict a query to transactions the given user is allowed to see:
     *  - individual: the linked invoice must belong to the user
     *  - bulk: every invoice behind the transaction must belong to the user
     */
    public function scopeOwnedBy($query, User $user)
    {
        return $query
            ->where('payment_transactions.user_id', $user->id)
            ->where(function ($scope) use ($user) {
                $scope->where(function ($individual) use ($user) {
                    $individual->whereNotNull('payment_transactions.invoice_id')
                        ->whereHas('invoice.property', fn ($property) => $property->where('user_id', $user->id));
                })->orWhere(function ($bulk) use ($user) {
                    $bulk->whereNull('payment_transactions.invoice_id')
                        ->whereDoesntHave('invoices', function ($invoice) use ($user) {
                            $invoice->whereHas('property', fn ($property) => $property->where('user_id', '!=', $user->id));
                        });
                });
            });
    }
}
