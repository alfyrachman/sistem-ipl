<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\PaymentTransaction;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Midtrans\Config;
use Midtrans\Snap;
use RuntimeException;

class PaymentService
{
    /**
     * Create a Midtrans Snap transaction for the given invoice.
     *
     * The invoice must already belong to the authenticated user (ownership is
     * validated by the caller). All payment parameters are derived from the
     * invoice itself, never from client input.
     *
     * If a valid pending transaction already exists for the invoice, it is
     * reused to keep the flow idempotent across retries.
     */
    public function createTransaction(Invoice $invoice, User $user): PaymentTransaction
    {
        if (! in_array($invoice->status, ['unpaid', 'overdue'], true)) {
            throw new RuntimeException('Tagihan ini tidak dapat dibayar.');
        }

        $bulk = $this->findPendingBulkForInvoice($invoice);

        if ($bulk !== null) {
            return $bulk;
        }

        $existing = $this->findReusableTransaction($invoice);

        if ($existing !== null) {
            return $existing;
        }

        $orderId = $this->generateUniqueOrderId($invoice);

        $payload = $this->snapCreateTransaction($this->buildParams($invoice, $user, $orderId));

        return PaymentTransaction::create([
            'invoice_id' => $invoice->id,
            'user_id' => $user->id,
            'order_id' => $orderId,
            'transaction_id' => $payload['transaction_id'] ?? null,
            'payment_method' => $payload['payment_type'] ?? null,
            'gross_amount' => $invoice->total_amount,
            'transaction_status' => 'pending',
            'transaction_time' => isset($payload['transaction_time']) ? $payload['transaction_time'] : now(),
            'expiry_time' => $payload['expiry_time'] ?? null,
            'paid_at' => null,
            'raw_response' => $payload,
        ]);
    }

    /**
     * Return the snap token of a transaction, or null if unavailable.
     */
    public function snapTokenFor(PaymentTransaction $transaction): ?string
    {
        return $transaction->raw_response['token'] ?? null;
    }

    /**
     * Execute a Midtrans Snap create-transaction call and normalize its payload.
     *
     * Wrapped in its own method so automated tests can stub the external call
     * without touching any other service logic.
     */
    public function snapCreateTransaction(array $params): array
    {
        $this->configureMidtrans();

        return $this->normalizeResponse(Snap::createTransaction($params));
    }

    /**
     * Resolve every invoice the given user may currently settle in bulk.
     *
     * The list is always derived server-side from the database:
     *  - owned by the user (invoice.user_id and property.user_id must match)
     *  - status is still payable (unpaid or overdue)
     *  - the property must be occupied (empty/Kosong houses never join bulk)
     *
     * @return Collection<int, Invoice>
     */
    public function unpaidBulkInvoices(User $user): Collection
    {
        return Invoice::query()
            ->where('user_id', $user->id)
            ->whereIn('status', ['unpaid', 'overdue'])
            ->whereHas('property', function ($query) use ($user) {
                $query->where('user_id', $user->id)->occupied();
            })
            ->orderBy('billing_period')
            ->orderBy('id')
            ->get();
    }

    /**
     * Create a single Midtrans Snap transaction that covers all unpaid invoices
     * owned by the user. Returns null when there is nothing to pay.
     *
     * The gross amount is always the server-side sum of the resolved invoices;
     * client input is never used. Idempotency: an existing pending bulk
     * transaction for the same user is reused instead of creating a duplicate.
     */
    public function createBulkTransaction(User $user): ?PaymentTransaction
    {
        $invoices = $this->unpaidBulkInvoices($user);

        if ($invoices->isEmpty()) {
            return null;
        }

        $existing = $this->findReusableBulkTransaction($user);

        if ($existing !== null) {
            return $existing;
        }

        $orderId = $this->generateBulkOrderId();

        $payload = $this->snapCreateTransaction($this->buildBulkParams($invoices, $user, $orderId));

        $transaction = PaymentTransaction::create([
            'invoice_id' => null,
            'user_id' => $user->id,
            'order_id' => $orderId,
            'transaction_id' => $payload['transaction_id'] ?? null,
            'payment_method' => $payload['payment_type'] ?? null,
            'gross_amount' => $this->sumInvoiceAmounts($invoices),
            'transaction_status' => 'pending',
            'transaction_time' => isset($payload['transaction_time']) ? $payload['transaction_time'] : now(),
            'expiry_time' => $payload['expiry_time'] ?? null,
            'paid_at' => null,
            'raw_response' => $payload,
        ]);

        $transaction->invoices()->attach($invoices->pluck('id')->all());

        return $transaction;
    }

    /**
     * Reuse a transaction that is still pending and not yet expired.
     */
    private function findReusableTransaction(Invoice $invoice): ?PaymentTransaction
    {
        $latest = $invoice->paymentTransactions()
            ->where('transaction_status', 'pending')
            ->latest('id')
            ->first();

        if ($latest === null) {
            return null;
        }

        if ($latest->expiry_time !== null && $latest->expiry_time->isPast()) {
            return null;
        }

        if ($this->snapTokenFor($latest) === null) {
            return null;
        }

        return $latest;
    }

    private function generateUniqueOrderId(Invoice $invoice): string
    {
        do {
            $orderId = $invoice->invoice_number.'-'.Str::upper(Str::random(6));
        } while (PaymentTransaction::where('order_id', $orderId)->exists());

        return $orderId;
    }

    /**
     * Prevent an invoice from being paid twice: when the invoice is already
     * covered by a still-valid pending bulk transaction, the individual flow
     * reuses that bulk transaction instead of creating a second one.
     */
    private function findPendingBulkForInvoice(Invoice $invoice): ?PaymentTransaction
    {
        $latest = $invoice->bulkPaymentTransactions()
            ->where('transaction_status', 'pending')
            ->latest('payment_transactions.id')
            ->first();

        if ($latest === null) {
            return null;
        }

        if ($latest->expiry_time !== null && $latest->expiry_time->isPast()) {
            return null;
        }

        if ($this->snapTokenFor($latest) === null) {
            return null;
        }

        return $latest;
    }

    /**
     * Reuse the most recent valid pending bulk transaction of the user. Any
     * still-active bulk transaction is reused so that overlapping transactions
     * are never created for the same invoices.
     */
    private function findReusableBulkTransaction(User $user): ?PaymentTransaction
    {
        $latest = PaymentTransaction::query()
            ->where('user_id', $user->id)
            ->whereNull('invoice_id')
            ->where('transaction_status', 'pending')
            ->latest('id')
            ->first();

        if ($latest === null) {
            return null;
        }

        if ($latest->expiry_time !== null && $latest->expiry_time->isPast()) {
            return null;
        }

        if ($this->snapTokenFor($latest) === null) {
            return null;
        }

        return $latest;
    }

    private function generateBulkOrderId(): string
    {
        do {
            $orderId = 'IPL-BULK-'.now()->format('Ymd').'-'.Str::upper(Str::random(6));
        } while (PaymentTransaction::where('order_id', $orderId)->exists());

        return $orderId;
    }

    private function sumInvoiceAmounts(Collection $invoices): string
    {
        return (string) round($invoices->sum(fn (Invoice $invoice) => (float) $invoice->total_amount), 2);
    }

    /**
     * Build the Midtrans payload for a bulk payment. The gross_amount and item
     * details always come from the resolved invoices, never from the request.
     */
    private function buildBulkParams(Collection $invoices, User $user, string $orderId): array
    {
        $customerDetails = [
            'first_name' => $user->name,
        ];

        if (filled($user->email)) {
            $customerDetails['email'] = $user->email;
        }

        if (filled($user->phone)) {
            $customerDetails['phone'] = $user->phone;
        }

        $itemDetails = $invoices->map(fn (Invoice $invoice) => [
            'id' => (string) $invoice->id,
            'price' => (int) round((float) $invoice->total_amount),
            'quantity' => 1,
            'name' => 'IPL '.($invoice->billing_period?->format('M Y') ?? $invoice->invoice_number),
        ])->values()->all();

        return [
            'transaction_details' => [
                'order_id' => $orderId,
                'gross_amount' => (int) round((float) $this->sumInvoiceAmounts($invoices)),
            ],
            'customer_details' => $customerDetails,
            'item_details' => $itemDetails,
        ];
    }

    /**
     * Build the transaction payload. gross_amount always comes from the
     * invoice total_amount, never from the request.
     */
    private function buildParams(Invoice $invoice, User $user, string $orderId): array
    {
        $customerDetails = [
            'first_name' => $user->name,
        ];

        if (filled($user->email)) {
            $customerDetails['email'] = $user->email;
        }

        if (filled($user->phone)) {
            $customerDetails['phone'] = $user->phone;
        }

        return [
            'transaction_details' => [
                'order_id' => $orderId,
                'gross_amount' => (int) round((float) $invoice->total_amount),
            ],
            'customer_details' => $customerDetails,
            'item_details' => $invoice->invoiceItems->map(fn ($item) => [
                'id' => $item->fee_component_id ?? $item->component_name,
                'price' => (int) round((float) $item->amount),
                'quantity' => 1,
                'name' => $item->component_name,
            ])->values()->all(),
        ];
    }

    private function configureMidtrans(): void
    {
        $serverKey = (string) config('services.midtrans.server_key');

        if ($serverKey === '') {
            throw new RuntimeException('Midtrans server key belum dikonfigurasi.');
        }

        Config::$serverKey = $serverKey;
        Config::$clientKey = (string) config('services.midtrans.client_key');
        Config::$isProduction = (bool) config('services.midtrans.is_production', false);
        Config::$isSanitized = true;
        Config::$is3ds = true;
    }

    private function normalizeResponse(mixed $response): array
    {
        return json_decode(json_encode($response), true) ?: [];
    }
}
