<?php

namespace App\Http\Controllers\Payment;

use App\Http\Controllers\Controller;
use App\Models\PaymentTransaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class MidtransWebhookController extends Controller
{
    /**
     * Handle a Midtrans HTTP notification.
     *
     * The endpoint is public (no auth middleware). Trust is established by:
     *  - Midtrans signature_key validation (SHA512 of order_id+status_code+gross_amount+ServerKey)
     *  - server-side gross_amount comparison against the stored payment snapshot
     *  - lookup by order_id only (never by user_id/invoice_id from the payload)
     */
    public function handle(Request $request): JsonResponse
    {
        $payload = $request->json()->all();

        $orderId = (string) ($payload['order_id'] ?? '');
        $statusCode = (string) ($payload['status_code'] ?? '');
        $grossAmount = (string) ($payload['gross_amount'] ?? '');
        $signature = (string) ($payload['signature_key'] ?? '');

        if ($orderId === '' || $statusCode === '' || $signature === '') {
            return $this->jsonResponse(false, 'Invalid notification payload.', 400);
        }

        if (! $this->signatureIsValid($orderId, $statusCode, $grossAmount, $signature)) {
            Log::warning('Midtrans webhook: invalid signature for order '.$orderId);

            return $this->jsonResponse(false, 'Invalid signature.', 403);
        }

        try {
            $result = DB::transaction(function () use ($orderId, $payload) {
                $transaction = PaymentTransaction::where('order_id', $orderId)
                    ->lockForUpdate()
                    ->first();

                if ($transaction === null) {
                    return 'not_found';
                }

                $newStatus = $this->resolvePaymentStatus($payload);

                if ($newStatus === null) {
                    Log::info('Midtrans webhook: unhandled status for order '.$orderId);

                    return 'ignored';
                }

                if ($transaction->transaction_status === $newStatus) {
                    return 'duplicate';
                }

                if ($transaction->transaction_status === 'paid') {
                    return 'already_paid';
                }

                if (! $this->amountMatches($transaction, $payload)) {
                    Log::warning('Midtrans webhook: amount mismatch for order '.$orderId);

                    return 'amount_mismatch';
                }

                $updates = [
                    'transaction_id' => (string) ($payload['transaction_id'] ?? $transaction->transaction_id),
                    'payment_method' => (string) ($payload['payment_type'] ?? $transaction->payment_method),
                    'transaction_status' => $newStatus,
                    'transaction_time' => $payload['transaction_time'] ?? $transaction->transaction_time,
                    'expiry_time' => $payload['expiry_time'] ?? $transaction->expiry_time,
                    'raw_response' => $this->withoutSignatureKey($payload),
                ];

                if ($newStatus === 'paid') {
                    $updates['paid_at'] = $payload['transaction_time'] ?? now();
                    $updates['transaction_time'] = $payload['transaction_time'] ?? now();
                }

                $transaction->update($updates);

                if ($newStatus === 'paid') {
                    $this->markInvoicesPaid($transaction);
                }

                return 'processed';
            });
        } catch (\Throwable $exception) {
            Log::error('Midtrans webhook: processing failed for order '.$orderId.' ('.$exception->getMessage().')');

            return $this->jsonResponse(false, 'Processing failed.', 500);
        }

        return match ($result) {
            'not_found' => $this->jsonResponse(false, 'Order not found.', 404),
            'amount_mismatch' => $this->jsonResponse(false, 'Amount mismatch.', 422),
            'duplicate', 'already_paid', 'ignored' => $this->jsonResponse(true, 'Acknowledged.'),
            default => $this->jsonResponse(true, 'Processed.'),
        };
    }

    private function signatureIsValid(string $orderId, string $statusCode, string $grossAmount, string $signature): bool
    {
        $serverKey = (string) config('services.midtrans.server_key');

        if ($serverKey === '') {
            return false;
        }

        $expected = hash('sha512', $orderId.$statusCode.$grossAmount.$serverKey);

        return hash_equals($expected, $signature);
    }

    /**
     * Map a Midtrans transaction_status to the payment_transactions enum.
     * Returns null when the status is not actionable for this application.
     */
    private function resolvePaymentStatus(array $payload): ?string
    {
        $status = (string) ($payload['transaction_status'] ?? '');

        return match ($status) {
            'settlement' => 'paid',
            'capture' => (($payload['fraud_status'] ?? '') === 'accept') ? 'paid' : 'failed',
            'pending' => 'pending',
            'expire' => 'expired',
            'cancel' => 'cancelled',
            'deny' => 'failed',
            'failure' => 'failed',
            default => null,
        };
    }

    /**
     * Mark the invoices of a settled transaction as paid.
     *
     * Individual transactions keep the existing single-invoice path. Bulk
     * transactions mark every invoice linked through the pivot, but only when
     * it is not already paid (a paid invoice is never downgraded).
     */
    private function markInvoicesPaid(PaymentTransaction $transaction): void
    {
        if (! $transaction->isBulk()) {
            $invoice = $transaction->invoice()->lockForUpdate()->first();

            if ($invoice !== null && $invoice->status !== 'paid') {
                $invoice->update(['status' => 'paid']);
            }

            return;
        }

        $invoices = $transaction->invoices()->lockForUpdate()->get();

        foreach ($invoices as $invoice) {
            if ($invoice->status !== 'paid') {
                $invoice->update(['status' => 'paid']);
            }
        }
    }

    private function amountMatches(PaymentTransaction $transaction, array $payload): bool
    {
        $expected = (float) $transaction->gross_amount;
        $notified = (float) ($payload['gross_amount'] ?? 0);

        return abs($notified - $expected) < 0.005;
    }

    private function withoutSignatureKey(array $payload): array
    {
        unset($payload['signature_key']);

        return $payload;
    }

    private function jsonResponse(bool $success, string $message, int $status = 200): JsonResponse
    {
        return response()->json(['success' => $success, 'message' => $message], $status);
    }
}
